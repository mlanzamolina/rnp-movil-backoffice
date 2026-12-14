<?php

namespace Modules\ShortLinks\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\ShortLinks\Models\Click;
use Modules\ShortLinks\Models\Link;

/** Rutas públicas /s/{alias}: sin sesión del panel. */
class RedirectController extends Controller
{
    public function show(Request $request, string $alias)
    {
        $link = Link::where('alias', Str::lower($alias))->firstOrFail();

        if ($link->isExpired()) {
            return $link->expiration_url
                ? redirect()->away($link->expiration_url)
                : response()->view('shortlinks::public', ['mensaje' => __('Este enlace ya no está disponible.')], 410);
        }

        if ($link->access_password && !$request->session()->get("shortlinks.unlocked.{$link->id}")) {
            return response()->view('shortlinks::public', ['link' => $link]);
        }

        // Sin tocar updated_at. 302 (no 301) para que el navegador no la guarde y cada visita cuente.
        if (Click::registrar($link, $request)) {
            Link::whereKey($link->id)->increment('clicks');
        }

        return redirect()->away($link->targetUrl($request->userAgent()));
    }

    public function unlock(Request $request, string $alias)
    {
        $link = Link::where('alias', Str::lower($alias))->firstOrFail();

        if (!Hash::check((string) $request->password, (string) $link->access_password)) {
            return back()->withErrors(['password' => __('Contraseña incorrecta.')]);
        }

        $request->session()->put("shortlinks.unlocked.{$link->id}", true);

        return redirect()->route('shortlinks.go', $link->alias);
    }
}
