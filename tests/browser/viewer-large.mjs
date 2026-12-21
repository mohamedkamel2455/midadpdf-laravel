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


let browser;

const errors = [];
const external = [];

try {
    browser = await puppeteer.launch({
        headless: true
    });

    const page = await browser.newPage();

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
            external.push(url);
        }
    });

    await page.setViewport({
        width: 1440,
        height: 1000,
        deviceScaleFactor: 2
    });

    const start = performance.now();

    await page.goto(origin, {
        waitUntil: "load"
    });

    await page.waitForFunction(
        () => document.body.dataset.viewerState
            === "ready",
        {timeout: 120000}
    );

    console.log(
        "VIEWER LOAD MS:",
        Math.round(performance.now() - start)
    );

    assert.equal(
        await page.$eval(
            "#page-count", e => e.textContent
        ),
        "100"
    );

    console.log("PASS: 100 actual PDF pages");

    async function verifyCanvas() {
        const result = await page.$eval(
            "#pdf-canvas",
            canvas => ({
                visible: !canvas.hidden,
                pixels: canvas.width * canvas.height,
                width: canvas.width,
                height: canvas.height
            })
        );

        assert.equal(result.visible, true);
        assert.ok(result.width > 0);
        assert.ok(result.height > 0);
        assert.ok(result.pixels <= 16000000);

        return result;
    }

    async function goTo(number) {
        const start = performance.now();

        await page.$eval(
            "#page-number",
            (input, value) => {
                input.value = value;

                input.dispatchEvent(
                    new Event("change", {
                        bubbles: true
                    })
                );
            },
            number
        );

        await page.waitForFunction(
            expected =>
                document.body.dataset.viewerState
                    === "ready" &&
                document.querySelector("#pdf-canvas")
                    .dataset.renderedPage
                    === String(expected),
            {timeout: 60000},
            number
        );

        const canvas = await verifyCanvas();

        console.log(
            `PASS: Page ${number}`,
            `(${Math.round(performance.now() - start)} ms)`,
            `Canvas: ${canvas.width}x${canvas.height}`
        );
    }

    for (const number of [
        1, 10, 25, 50, 75, 99, 100, 1
    ]) {
        await goTo(number);
    }

    await goTo(100);

    assert.equal(
        await page.$eval(
            "#next", e => e.disabled
        ),
        true
    );

    console.log("PASS: Last page boundary");

    await goTo(1);

    assert.equal(
        await page.$eval(
            "#previous", e => e.disabled
        ),
        true
    );

    console.log("PASS: First page boundary");

    await page.click("#fit");

    await page.waitForFunction(
        () => document.body.dataset.viewerState
            === "ready"
    );

    await verifyCanvas();

    console.log("PASS: Fit width");

    for (let i = 0; i < 10; i++) {
        const disabled = await page.$eval(
            "#zoom-in", e => e.disabled
        );

        if (disabled) break;

        await page.click("#zoom-in");

        await page.waitForFunction(
            () => document.body.dataset.viewerState
                === "ready"
        );

        await verifyCanvas();
    }

    assert.equal(
        await page.$eval(
            "#zoom-value", e => e.textContent
        ),
        "250%"
    );

    console.log("PASS: Maximum zoom");
    console.log("PASS: Canvas pixel safety limit");

    assert.equal(
        await page.$eval(
            "#download", e => e.download
        ),
        "large-document.pdf"
    );

    console.log("PASS: Large document download link");

    await goTo(50);

    await page.screenshot({
        path: path.join(
            path.dirname(fixture),
            "large-document-page-50.png"
        )
    });

    assert.deepEqual(external, []);
    assert.deepEqual(errors, []);

    console.log("PASS: Zero external requests");
    console.log("PASS: Zero browser errors");
    console.log("SUCCESS: LARGE DOCUMENT VALIDATION");

} finally {
    if (browser) await browser.close();

    server.closeAllConnections?.();

    await new Promise(
        resolve => server.close(resolve)
    );
}
