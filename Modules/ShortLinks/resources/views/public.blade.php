{{-- Página pública: contraseña ($link) o aviso ($mensaje). Sin layout del panel ni datos de usuario. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ isset($link) ? __('Enlace protegido') : __('Enlace no disponible') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/css/bootstrap.min.css') }}">
</head>
<body class="bg-light">
    <main class="container py-5" style="max-width:420px">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                @isset($link)
                    <h1 class="h5 mb-3">{{ __('Este enlace está protegido') }}</h1>
                    <form method="POST" action="{{ route('shortlinks.unlock', $link->alias) }}">
                        @csrf
                        <label class="form-label" for="password">{{ __('Contraseña') }}</label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required autofocus>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <button type="submit" class="btn btn-primary w-100 mt-3">{{ __('Continuar') }}</button>
                    </form>
                @else
                    <h1 class="h5 mb-0">{{ $mensaje }}</h1>
                @endisset
            </div>
        </div>
    </main>
</body>
</html>
