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


const csp = await fs.readFile(
    path.join(path.dirname(fixture), "csp.txt"),
    "utf8"
);

const server = http.createServer(async (req, res) => {
    if (req.url === "/") {
        res.writeHead(200, {
            "Content-Type": "text/html; charset=UTF-8",
            "Content-Security-Policy": csp,
            "Cache-Control": "private, no-store",
            "X-Content-Type-Options": "nosniff",
            "Referrer-Policy": "no-referrer",
            "X-Frame-Options": "SAMEORIGIN"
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

const mode = process.argv[3];
const errors = [];
const dialogs = [];
const external = [];

try {
    browser = await puppeteer.launch({
        headless: true
    });

    const page = await browser.newPage();

    page.on("dialog", async dialog => {
        dialogs.push(dialog.message());
        await dialog.dismiss();
    });

    page.on("pageerror", error => {
        errors.push(error.message);
    });

    await page.setRequestInterception(true);

    page.on("request", request => {
        const url = request.url();

        if (
            url.startsWith("http") &&
            !url.startsWith(origin + "/")
        ) {
            external.push(url);
            request.abort();
            return;
        }

        request.continue();
    });

    await page.evaluateOnNewDocument(() => {
        window.__securityViolations = [];

        document.addEventListener(
            "securitypolicyviolation",
            event => {
                window.__securityViolations.push({
                    directive: event.effectiveDirective,
                    blocked: event.blockedURI
                });
            }
        );
    });

    const response = await page.goto(origin, {
        waitUntil: "load"
    });

    assert.equal(
        response.headers()["content-security-policy"],
        csp.trim()
    );

    console.log("PASS: Full production CSP");

    assert.equal(
        response.headers()["x-frame-options"],
        "SAMEORIGIN"
    );

    assert.equal(
        response.headers()["x-content-type-options"],
        "nosniff"
    );

    assert.equal(
        response.headers()["referrer-policy"],
        "no-referrer"
    );

    assert.ok(
        response.headers()["cache-control"]
            .includes("no-store")
    );

    console.log("PASS: Security response headers");

    if (mode === "valid") {

        await page.waitForFunction(
            () => document.body.dataset.viewerState
                === "ready",
            {timeout: 60000}
        );

        console.log("PASS: PDF rendered under full CSP");

        assert.equal(
            await page.$$eval(
                "img[onerror], [onerror]",
                elements => elements.length
            ),
            0
        );

        assert.deepEqual(dialogs, []);

        console.log("PASS: Filename injection escaped");

        await page.evaluate(() => {
            window.__inlineExecuted = false;

            const script =
                document.createElement("script");

            script.textContent =
                "window.__inlineExecuted = true";

            document.body.appendChild(script);
        });

        await page.waitForFunction(
            () => window.__securityViolations.some(
                item =>
                    item.directive.startsWith("script-src")
                    && item.blocked === "inline"
            )
        );

        assert.equal(
            await page.evaluate(
                () => window.__inlineExecuted
            ),
            false
        );

        console.log("PASS: Inline JavaScript blocked");

        const client = await page.createCDPSession();

        const evaluation = await client.send(
            "Runtime.evaluate",
            {
                expression: `(() => {
                    try {
                        window.eval("1 + 1");

                        return {
                            blocked: false
                        };
                    } catch (error) {
                        return {
                            blocked: error.name === "EvalError",
                            name: error.name,
                            message: error.message
                        };
                    }
                })()`,
                returnByValue: true,
                allowUnsafeEvalBlockedByCSP: false
            }
        );

        assert.ok(
            !evaluation.exceptionDetails,
            "Unexpected evaluation failure"
        );

        console.log(
            "EVAL SECURITY RESULT:",
            evaluation.result.value
        );

        assert.equal(
            evaluation.result.value.blocked,
            true
        );

        await client.detach();

        console.log("PASS: JavaScript eval blocked");

        const connectionBlocked = await page.evaluate(
            async () => {
                try {
                    await fetch(
                        "https://example.invalid/security-test"
                    );
                    return false;
                } catch {
                    return true;
                }
            }
        );

        assert.equal(connectionBlocked, true);

        await page.waitForFunction(
            () => window.__securityViolations.some(
                item => item.directive === "connect-src"
            )
        );

        console.log("PASS: External connection blocked by CSP");

        const base = await page.evaluate(() => {
            const element =
                document.createElement("base");

            element.href = "https://example.invalid/";

            document.head.appendChild(element);

            return document.baseURI;
        });

        assert.ok(base.startsWith(origin));

        await page.waitForFunction(
            () => window.__securityViolations.some(
                item => item.directive === "base-uri"
            )
        );

        console.log("PASS: External base URI blocked");

        assert.equal(
            await page.evaluate(
                () => document.body.dataset.viewerState
            ),
            "ready"
        );

        console.log("PASS: Viewer remains operational");

    } else {

        await page.waitForFunction(
            () => document.body.dataset.viewerState
                === "error",
            {timeout: 60000}
        );

        console.log("PASS: Corrupted PDF handled safely");

        const status = await page.$eval(
            "#status",
            element => element.textContent.trim()
        );

        assert.ok(status.length > 0);

        console.log("PASS: Error message available");

        const download = await page.$eval(
            "#download",
            element => element.href
        );

        assert.ok(download.startsWith("blob:"));

        console.log("PASS: Original download remains available");

        const original = await page.$eval(
            "#download",
            async element => {
                const response = await fetch(element.href);
                return response.text();
            }
        );

        assert.equal(original, "INVALID PDF CONTENT");

        console.log("PASS: Original bytes preserved");
    }

    assert.deepEqual(dialogs, []);
    assert.deepEqual(errors, []);
    assert.deepEqual(external, []);

    console.log("PASS: Zero unexpected dialogs");
    console.log("PASS: Zero uncaught JavaScript errors");
    console.log("PASS: Zero external network requests");

    console.log("SUCCESS: BROWSER SECURITY", mode);

} finally {
    if (browser) await browser.close();

    server.closeAllConnections?.();

    await new Promise(
        resolve => server.close(resolve)
    );
}
