<!DOCTYPE html>
<html lang="{{ $language ?? 'en' }}"
      dir="{{ $direction ?? 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 14px;
            line-height: 1.7;
            color: #172033;
        }
    </style>
</head>
<body>
    <h1>{{ $title ?? 'MidadPDF' }}</h1>
    <p>{{ $content ?? '' }}</p>
</body>
</html>
