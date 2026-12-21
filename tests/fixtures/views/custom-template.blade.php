<!DOCTYPE html>
<html lang="{{ $language ?? 'en' }}"
      dir="{{ $direction ?? 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'Custom Document' }}</title>
</head>
<body>
    <h1>{{ $title ?? 'Custom Document' }}</h1>
    <p>{{ $content ?? '' }}</p>
</body>
</html>
