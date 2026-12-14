{{-- Impresión / "Guardar como PDF" del navegador (mPDF no dibuja bien estos SVG). --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $qr->name }}</title>
    <style>
        @page { margin: 1.5cm; }
        body { font-family: Arial, sans-serif; text-align: center; margin: 0; padding-top: 1cm; }
        img { width: 10cm; height: 10cm; }
        h1 { font-size: 18pt; margin: .5cm 0 .2cm; }
        p { font-size: 11pt; color: #555; margin: 0; }
    </style>
</head>
<body>
    <img src="{{ route('shortlinks.qrs.svg', $qr) }}" alt="{{ $qr->name }}">
    <h1>{{ $qr->name }}</h1>
    @if ($qr->isDynamic())
        <p>{{ $qr->link->short_url }}</p>
    @endif
    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
