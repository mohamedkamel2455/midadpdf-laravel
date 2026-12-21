<!DOCTYPE html>
<html lang="{{ $language ?? 'en' }}"
      dir="{{ $direction ?? 'ltr' }}">
<head>
    <meta charset="UTF-8">

    <title>{{ $title ?? 'MidadPDF' }}</title>

    @include('midadpdf::styles.document')

    @stack('styles')
</head>
<body>

    <main class="md-document">

        @yield('document')

    </main>

</body>
</html>
