import * as pdfjs from "./pdf.min.mjs";

pdfjs.GlobalWorkerOptions.workerSrc =
    new URL("./pdf.worker.min.mjs", import.meta.url).href;

const el = id => document.getElementById(id);
const asset = path => new URL(path, import.meta.url).href;

const canvas = el("pdf-canvas");
const status = el("status");
const input = el("page-number");

const controls = [
    el("previous"),
    el("next"),
    el("zoom-in"),
    el("zoom-out"),
    el("fit"),
    input
];

let pdf = null;
let pageNumber = 1;
let scale = 1;
let busy = false;

function state(value) {
    document.body.dataset.viewerState = value;

    status.hidden = value === "ready";

    status.textContent = value === "error"
        ? document.body.dataset.error
        : document.body.dataset.loading;
}

function updateControls() {
    const enabled = Boolean(pdf) && !busy;

    for (const control of controls) {
        control.disabled = !enabled;
    }

    el("previous").disabled = !enabled || pageNumber <= 1;

    el("next").disabled =
        !enabled || pageNumber >= pdf.numPages;

    el("zoom-out").disabled = !enabled || scale <= 0.25;
    el("zoom-in").disabled = !enabled || scale >= 2.5;

    input.value = pageNumber;

    el("zoom-value").textContent =
        Math.round(scale * 100) + "%";
}

function fitScale(page) {
    const width = page.getViewport({scale: 1}).width;

    return Math.min(
        2.5,
        Math.max(
            0.25,
            (el("viewer").clientWidth - 60) / width
        )
    );
}

async function render(fit = false) {
    if (!pdf || busy) return;

    busy = true;
    state("loading");
    updateControls();

    try {
        const page = await pdf.getPage(pageNumber);

        if (fit) {
            scale = fitScale(page);
        }

        const viewport = page.getViewport({scale});

        const density = Math.min(
            window.devicePixelRatio || 1,
            2,
            Math.sqrt(
                16000000 / (viewport.width * viewport.height)
            )
        );

        canvas.width = Math.max(
            1,
            Math.floor(viewport.width * density)
        );

        canvas.height = Math.max(
            1,
            Math.floor(viewport.height * density)
        );

        canvas.style.width = viewport.width + "px";
        canvas.style.height = viewport.height + "px";

        await page.render({
            canvas,
            canvasContext: canvas.getContext("2d"),
            viewport,
            transform: [density, 0, 0, density, 0, 0]
        }).promise;

        canvas.hidden = false;
        canvas.dataset.renderedPage = String(pageNumber);

        state("ready");

    } catch (error) {
        console.error("MidadPDF rendering failed:", error);
        canvas.hidden = true;
        state("error");

    } finally {
        busy = false;
        updateControls();
    }
}

function goTo(number) {
    if (!pdf || busy || !Number.isInteger(number)) return;

    pageNumber = Math.max(
        1,
        Math.min(number, pdf.numPages)
    );

    render();
}

el("previous").addEventListener(
    "click", () => goTo(pageNumber - 1)
);

el("next").addEventListener(
    "click", () => goTo(pageNumber + 1)
);

input.addEventListener(
    "change", () => goTo(Number(input.value))
);

el("zoom-in").addEventListener("click", () => {
    if (!pdf || busy) return;
    scale = Math.min(2.5, scale + 0.25);
    render();
});

el("zoom-out").addEventListener("click", () => {
    if (!pdf || busy) return;
    scale = Math.max(0.25, scale - 0.25);
    render();
});

el("fit").addEventListener("click", () => render(true));

async function initialize() {
    try {
        const container = el("pdf-data");
        const binary = atob(container.textContent.trim());

        const bytes = Uint8Array.from(
            binary, character => character.charCodeAt(0)
        );

        container.remove();

        // Create the original PDF Blob before PDF.js
        // transfers the Uint8Array to its worker.
        const blob = new Blob(
            [bytes], {type: "application/pdf"}
        );

        const url = URL.createObjectURL(blob);

        el("download").href = url;
        el("print").href = url;

        pdf = await pdfjs.getDocument({
            data: bytes,
            cMapUrl: asset("./cmaps/"),
            cMapPacked: true,
            standardFontDataUrl: asset("./standard_fonts/"),
            wasmUrl: asset("./wasm/"),
            iccUrl: asset("./iccs/"),
            isEvalSupported: false,
            enableXfa: false
        }).promise;

        el("page-count").textContent = pdf.numPages;
        input.max = pdf.numPages;

        await render();

    } catch (error) {
        console.error("MidadPDF initialization failed:", error);
        state("error");
    }
}

initialize();
