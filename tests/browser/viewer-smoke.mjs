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

try {
    browser = await puppeteer.launch({headless: true});

    const page = await browser.newPage();

    const external = [];
    const httpErrors = [];
    const requestErrors = [];
    const browserErrors = [];

    page.on("response", response => {
        if (response.status() >= 400) {
            httpErrors.push({
                status: response.status(),
                url: response.url()
            });
            console.error(
                "HTTP RESPONSE ERROR:",
                response.status(),
                response.url()
            );
        }
    });

    page.on("requestfailed", request => {
        requestErrors.push({
            url: request.url(),
            error: request.failure()?.errorText
        });
        console.error(
            "REQUEST FAILED:",
            request.url(),
            request.failure()?.errorText
        );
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

    page.on("pageerror", error => {
        browserErrors.push(error.message);
        console.error("BROWSER ERROR:", error.message);
    });

    page.on("console", message => {
        if (message.type() === "error") {
            browserErrors.push(message.text());
            console.error("BROWSER:", message.text());
        }
    });

    await page.setViewport({width: 1440, height: 1100});

    await page.goto(origin, {waitUntil: "load"});

    await page.waitForFunction(
        () => document.body.dataset.viewerState === "ready",
        {timeout: 60000}
    );

    assert.equal(
        await page.$eval("#page-count", e => e.textContent),
        "3"
    );

    assert.equal(
        await page.$eval("html", e => e.dir),
        "rtl"
    );

    assert.equal(
        await page.$eval("#pdf-canvas", canvas => {
            const pixels = canvas.getContext("2d")
                .getImageData(
                    0, 0, canvas.width, canvas.height
                ).data;

            for (let i = 0; i < pixels.length; i += 4) {
                if (pixels[i] < 150 && pixels[i + 3] > 0) {
                    return true;
                }
            }

            return false;
        }),
        true
    );

    console.log("PASS: Arabic RTL preview");
    console.log("PASS: Three actual PDF pages");
    console.log("PASS: Visible rendered canvas");

    await page.click("#next");

    await page.waitForFunction(() =>
        document.body.dataset.viewerState === "ready" &&
        document.querySelector("#pdf-canvas")
            .dataset.renderedPage === "2"
    );

    console.log("PASS: Next page");

    await page.click("#previous");

    await page.waitForFunction(() =>
        document.body.dataset.viewerState === "ready" &&
        document.querySelector("#pdf-canvas")
            .dataset.renderedPage === "1"
    );

    console.log("PASS: Previous page");

    const zoom = await page.$eval(
        "#zoom-value", e => e.textContent
    );

    await page.click("#zoom-in");

    await page.waitForFunction(
        previous =>
            document.body.dataset.viewerState === "ready" &&
            document.querySelector("#zoom-value")
                .textContent !== previous,
        {},
        zoom
    );

    console.log("PASS: Zoom controls");

    await page.click("#fit");

    await page.waitForFunction(() =>
        document.body.dataset.viewerState === "ready"
    );

    assert.match(
        await page.$eval("#download", e => e.href),
        /^blob:/
    );

    assert.equal(
        await page.$eval("#download", e => e.download),
        "عرض سعر.pdf"
    );

    assert.equal(
        await page.$eval("#print", e => e.href),
        await page.$eval("#download", e => e.href)
    );

    console.log("PASS: Original PDF download");
    console.log("PASS: Native print document link");

    assert.deepEqual(external, []);

    console.log("PASS: No external network requests");

    await page.screenshot({
        path: path.join(
            path.dirname(fixture),
            "viewer-preview.png"
        )
    });

    assert.deepEqual(httpErrors, []);
    assert.deepEqual(requestErrors, []);
    assert.deepEqual(browserErrors, []);

    console.log("PASS: Zero HTTP errors");
    console.log("PASS: Zero failed requests");
    console.log("PASS: Zero browser errors");

    console.log("SUCCESS: REAL BROWSER VIEWER TEST");

} finally {
    if (browser) await browser.close();

    server.closeAllConnections?.();
    await new Promise(resolve => server.close(resolve));
}
