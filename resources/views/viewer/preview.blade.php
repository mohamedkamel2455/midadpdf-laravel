<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $direction }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title>{{ $filename }} | MidadPDF</title>
    <link rel="icon" type="image/svg+xml"
          href="{{ $assetBase }}/favicon.svg">
    <link rel="stylesheet"
          href="{{ $assetBase }}/viewer.css">
    <script type="module"
            src="{{ $assetBase }}/viewer.mjs"></script>
</head>
<body data-viewer-state="loading"
      data-loading="{{ $labels['loading'] }}"
      data-error="{{ $labels['error'] }}">

<header class="toolbar">
    <div class="identity">
        <strong class="brand">MidadPDF</strong>
        <span class="filename">{{ $filename }}</span>
    </div>

    <div class="controls">
        <button id="previous" type="button" disabled
                title="{{ $labels['previous'] }}"
                aria-label="{{ $labels['previous'] }}">‹</button>

        <div class="page-counter" dir="ltr">
            <input id="page-number"
                   type="number"
                   min="1"
                   value="1"
                   disabled
                   aria-label="{{ $labels['page'] }}">
            <span>/</span>
            <span id="page-count">—</span>
        </div>

        <button id="next" type="button" disabled
                title="{{ $labels['next'] }}"
                aria-label="{{ $labels['next'] }}">›</button>

        <span class="separator"></span>

        <button id="zoom-out" type="button" disabled
                aria-label="{{ $labels['zoom_out'] }}">−</button>

        <span id="zoom-value" dir="ltr">100%</span>

        <button id="zoom-in" type="button" disabled
                aria-label="{{ $labels['zoom_in'] }}">+</button>

        <button id="fit" type="button" disabled>
            {{ $labels['fit'] }}
        </button>
    </div>

    <nav class="actions">
        <a id="print"
           target="_blank"
           rel="noopener noreferrer">
            {{ $labels['print'] }}
        </a>

        <a id="download"
           download="{{ $filename }}">
            {{ $labels['download'] }}
        </a>
    </nav>
</header>

<main id="viewer">
    <div id="status" role="status" aria-live="polite">
        {{ $labels['loading'] }}
    </div>

    <canvas id="pdf-canvas" hidden></canvas>
</main>

<div id="pdf-data" hidden>{{ $encoded }}</div>

</body>
</html>
