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


import {createHash} from "node:crypto";

const filename = process.argv[3];
const destination = path.resolve(process.argv[4]);

const sha256 = bytes =>
    createHash("sha256").update(bytes).digest("hex");

const match = html.toString("utf8").match(
    /id="pdf-data" hidden>([^<]+)</
);

assert.ok(match, "Missing original PDF");

const original = Buffer.from(
    match[1].trim(), "base64"
);

assert.equal(
    original.subarray(0, 5).toString(),
    "%PDF-"
);

await fs.mkdir(destination, {recursive: true});

let browser;
const errors = [];

try {
    browser = await puppeteer.launch({
        headless: true
    });

    const page = await browser.newPage();

    page.on("pageerror", e => errors.push(e.message));

    page.on("console", m => {
        if (m.type() === "error") {
            errors.push(m.text());
        }
    });

    page.on("response", r => {
        if (r.status() >= 400) {
            errors.push(`${r.status()} ${r.url()}`);
        }
    });

    page.on("requestfailed", r => {
        errors.push(`FAILED ${r.url()}`);
    });

    page.on("request", r => {
        const url = r.url();

        if (
            url.startsWith("http") &&
            !url.startsWith(origin + "/")
        ) {
            errors.push(`EXTERNAL ${url}`);
        }
    });

    const client = await page.createCDPSession();

    await client.send("Browser.setDownloadBehavior", {
        behavior: "allow",
        downloadPath: destination
    });

    await page.setViewport({
        width: 1440,
        height: 1000
    });

    await page.goto(origin, {
        waitUntil: "load"
    });

    await page.waitForFunction(
        () => document.body.dataset.viewerState === "ready",
        {timeout: 120000}
    );

    assert.equal(
        await page.$eval("#download", e => e.download),
        filename
    );

    console.log("PASS: Correct filename");

    const blob = await page.$eval(
        "#download",
        async e => Array.from(
            new Uint8Array(
                await (await fetch(e.href)).arrayBuffer()
            )
        )
    );

    assert.deepEqual(Buffer.from(blob), original);

    console.log("PASS: Original Blob integrity");

    await page.click("#download");

    const file = path.join(destination, filename);

    let downloaded;

    for (let i = 0; i < 300; i++) {
        try {
            const data = await fs.readFile(file);

            if (data.length === original.length) {
                downloaded = data;
                break;
            }
        } catch (e) {
            if (e.code !== "ENOENT") throw e;
        }

        await new Promise(r => setTimeout(r, 100));
    }

    assert.ok(downloaded, "Download incomplete");

    console.log("PASS: Actual browser download");

    assert.equal(downloaded.length, original.length);

    console.log("PASS: Exact file size");

    assert.equal(
        sha256(downloaded),
        sha256(original)
    );

    console.log("PASS: SHA-256 integrity");

    assert.deepEqual(downloaded, original);

    console.log("PASS: Byte-for-byte equality");

    assert.ok(
        downloaded.toString("latin1")
            .trimEnd().endsWith("%%EOF")
    );

    console.log("PASS: PDF EOF");

    assert.equal(
        await page.$eval("#print", e => e.href),
        await page.$eval("#download", e => e.href)
    );

    console.log("PASS: Original print document link");

    assert.deepEqual(errors, []);

    console.log("PASS: Zero browser/network errors");
    console.log("FILENAME:", filename);
    console.log("BYTES:", downloaded.length);
    console.log("ORIGINAL SHA256:", sha256(original));
    console.log("DOWNLOAD SHA256:", sha256(downloaded));
    console.log("SUCCESS: DOWNLOAD INTEGRITY");

} finally {
    if (browser) await browser.close();

    server.closeAllConnections?.();

    await new Promise(
        resolve => server.close(resolve)
    );
}
