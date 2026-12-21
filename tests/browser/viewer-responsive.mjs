import http from "node:http";
import fs from "node:fs/promises";
import path from "node:path";
import { fileURLToPath } from "node:url";
import assert from "node:assert/strict";
import puppeteer from "puppeteer";

const directory = fileURLToPath(
    new URL("../../resources/viewer/", import.meta.url)
);

const fixture = process.argv[2];

const html = await fs.readFile(fixture);

const csp =
    "default-src 'none'; " +
    "script-src 'self' 'wasm-unsafe-eval'; " +
    "style-src 'self'; worker-src 'self' blob:; " +
    "connect-src 'self' blob:; " +
    "font-src 'self' data: blob:; " +
    "img-src 'self' data: blob:; object-src 'none';";

const server = http.createServer(async (req, res) => {
    if (req.url === "/") {
        res.writeHead(200, {
            "Content-Type": "text/html; charset=UTF-8",
            "Content-Security-Policy": csp
        });

        res.end(html);
        return;
    }

    const prefix = "/vendor/midadpdf/viewer/";

    try {
        const url = new URL(req.url, "http://localhost");

        if (!url.pathname.startsWith(prefix)) {
            throw new Error("Invalid request");
        }

        const target = path.resolve(
            directory,
            decodeURIComponent(url.pathname.slice(prefix.length))
        );

        if (!target.startsWith(path.resolve(directory) + path.sep)) {
            throw new Error("Invalid path");
        }

        const mime = {
            ".mjs": "text/javascript",
            ".css": "text/css",
            ".svg": "image/svg+xml",
            ".wasm": "application/wasm",
            ".ttf": "font/ttf",
            ".otf": "font/otf"
        };

        const data = await fs.readFile(target);

        res.writeHead(200, {
            "Content-Type": mime[path.extname(target)]
                || "application/octet-stream"
        });

        res.end(data);

    } catch {
        res.writeHead(404);
        res.end();
    }
});

await new Promise(resolve => {
    server.listen(0, "127.0.0.1", resolve);
});

const origin = `http://127.0.0.1:${server.address().port}`;


const expectedDirection = process.argv[3];

assert.ok(
    ["rtl", "ltr"].includes(expectedDirection),
    "Expected rtl or ltr"
);

const sizes = [
    ["Desktop", 1440, 1100],
    ["Laptop", 1280, 800],
    ["Tablet", 768, 1024],
    ["Mobile", 390, 844],
    ["Small Mobile", 320, 568]
];

let browser;
let passed = 0;
const failures = [];

try {
    browser = await puppeteer.launch({
        headless: true
    });

    for (const [name, width, height] of sizes) {

        const page = await browser.newPage();
        const errors = [];

        console.log(
            `\n===== ${expectedDirection.toUpperCase()}`
            + ` ${name} ${width}x${height} =====`
        );

        function check(condition, label) {
            if (condition) {
                passed++;
                console.log("PASS:", label);
            } else {
                failures.push(
                    `${expectedDirection} ${name}: ${label}`
                );
                console.error("FAIL:", label);
            }
        }

        page.on("response", response => {
            if (response.status() >= 400) {
                errors.push(
                    `${response.status()} ${response.url()}`
                );
            }
        });

        page.on("requestfailed", request => {
            errors.push(
                `FAILED ${request.url()}`
            );
        });

        page.on("pageerror", error => {
            errors.push(error.message);
        });

        page.on("console", message => {
            if (message.type() === "error") {
                errors.push(message.text());
            }
        });

        page.on("request", request => {
            const url = request.url();

            if (
                url.startsWith("http") &&
                !url.startsWith(origin + "/")
            ) {
                errors.push(`EXTERNAL ${url}`);
            }
        });

        try {
            await page.setViewport({
                width,
                height,
                deviceScaleFactor: 1
            });

            await page.goto(origin, {
                waitUntil: "load"
            });

            const ready = () =>
                page.waitForFunction(
                    () => document.body.dataset.viewerState
                        === "ready",
                    {timeout: 60000}
                );

            await ready();

            check(
                await page.$eval(
                    "html", e => e.dir
                ) === expectedDirection,
                "Correct document direction"
            );

            check(
                await page.$eval(
                    "#page-count", e => e.textContent
                ) === "3",
                "Three PDF pages"
            );

            check(
                await page.$eval(
                    "#pdf-canvas",
                    e => !e.hidden && e.width > 0
                        && e.height > 0
                ),
                "Canvas rendered"
            );

            const layout = await page.evaluate(() => {
                const selectors = [
                    "#previous",
                    "#next",
                    "#page-number",
                    "#zoom-in",
                    "#zoom-out",
                    "#fit",
                    "#download",
                    "#print"
                ];

                return {
                    overflow:
                        document.documentElement.scrollWidth
                        > window.innerWidth + 1,

                    outside: selectors.filter(selector => {
                        const e =
                            document.querySelector(selector);

                        if (!e) return true;

                        const r =
                            e.getBoundingClientRect();

                        return r.left < -1
                            || r.right > innerWidth + 1
                            || r.width <= 0
                            || r.height <= 0;
                    })
                };
            });

            check(
                !layout.overflow,
                "No horizontal document overflow"
            );

            check(
                layout.outside.length === 0,
                "All toolbar controls inside viewport"
            );

            if (layout.outside.length) {
                console.log(
                    "OUTSIDE:", layout.outside
                );
            }

            await page.click("#next");

            await page.waitForFunction(() =>
                document.body.dataset.viewerState
                    === "ready" &&
                document.querySelector("#pdf-canvas")
                    .dataset.renderedPage === "2"
            );

            check(true, "Next page");

            await page.click("#previous");

            await page.waitForFunction(() =>
                document.body.dataset.viewerState
                    === "ready" &&
                document.querySelector("#pdf-canvas")
                    .dataset.renderedPage === "1"
            );

            check(true, "Previous page");

            const zoom = await page.$eval(
                "#zoom-value", e => e.textContent
            );

            await page.click("#zoom-in");

            await page.waitForFunction(
                old => document.body.dataset.viewerState
                    === "ready" &&
                    document.querySelector("#zoom-value")
                        .textContent !== old,
                {timeout: 60000},
                zoom
            );

            check(true, "Zoom in");

            await page.click("#zoom-out");

            await page.waitForFunction(
                old => document.body.dataset.viewerState
                    === "ready" &&
                    document.querySelector("#zoom-value")
                        .textContent === old,
                {timeout: 60000},
                zoom
            );

            check(true, "Zoom out");

            await page.click("#fit");
            await ready();

            const fit = await page.evaluate(() => {
                const canvas =
                    document.querySelector("#pdf-canvas");

                const viewer =
                    document.querySelector("#viewer");

                const style = getComputedStyle(viewer);

                const available = viewer.clientWidth
                    - parseFloat(style.paddingLeft)
                    - parseFloat(style.paddingRight);

                return {
                    canvas:
                        canvas.getBoundingClientRect().width,
                    available
                };
            });

            check(
                fit.canvas <= fit.available + 2,
                "Fit width stays inside viewer"
            );

            console.log(
                "FIT:",
                JSON.stringify(fit)
            );

            check(
                await page.$eval(
                    "#download",
                    e => e.href.startsWith("blob:")
                ),
                "Download link available"
            );

            check(
                await page.$eval(
                    "#print",
                    e => e.href.startsWith("blob:")
                ),
                "Print link available"
            );

            await page.screenshot({
                path: path.join(
                    path.dirname(fixture),
                    `${expectedDirection}-${width}x${height}.png`
                )
            });

            check(
                errors.length === 0,
                "Zero browser and network errors"
            );

            if (errors.length) {
                console.log(
                    "ERROR DETAILS:",
                    JSON.stringify(errors)
                );
            }

        } catch (error) {
            failures.push(
                `${expectedDirection} ${name}: ${error.message}`
            );

            console.error(
                "FAIL:", error.message
            );

        } finally {
            await page.close();
        }
    }

    console.log("\n" + "=".repeat(60));
    console.log("DIRECTION:", expectedDirection);
    console.log("PASSED:", passed);
    console.log("FAILURES:", failures.length);

    for (const failure of failures) {
        console.log("FAILURE:", failure);
    }

    if (failures.length) {
        process.exitCode = 1;
    } else {
        console.log(
            "SUCCESS: RESPONSIVE VIEWER VALIDATION"
        );
    }

} finally {
    if (browser) await browser.close();

    server.closeAllConnections?.();

    await new Promise(
        resolve => server.close(resolve)
    );
}
