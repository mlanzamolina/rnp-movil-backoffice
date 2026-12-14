<?php

namespace Modules\ShortLinks\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\ShortLinks\Models\Channel;
use Modules\ShortLinks\Models\Link;

class LinkController extends Controller
{
    function __construct()
    {
        $this->middleware('permission:manage-shortlinks', ['only' => ['index']]);
        $this->middleware('permission:create-shortlinks', ['only' => ['store']]);
        $this->middleware('permission:edit-shortlinks', ['only' => ['edit', 'update', 'archive']]);
        $this->middleware('permission:delete-shortlinks', ['only' => ['destroy']]);
    }

    public function index(Request $request)
    {
        $estado = in_array($request->estado, ['archivados', 'vencidos']) ? $request->estado : 'activos';
        $query = match ($estado) {
            'archivados' => Link::where('archived', true),
            'vencidos'   => Link::expired(),
            default      => Link::active(),
        };

        if ($request->filled('q')) {
            // LOWER explícito: en Oracle LIKE distingue mayúsculas.
            $q = '%' . mb_strtolower($request->q) . '%';
            $query->where(fn ($w) => $w->whereRaw('LOWER(title) LIKE ?', [$q])
                ->orWhereRaw('LOWER(url) LIKE ?', [$q])
                ->orWhereRaw('LOWER(alias) LIKE ?', [$q]));
        }
        if ($request->filled('channel')) {
            $query->where('channel_id', $request->integer('channel'));
        }

        // Los enlaces de QR dinámicos se gestionan desde Códigos QR.
        $links = $query->doesntHave('qr')->withUnicos()->with('channel')->latest('id')->paginate(20)->withQueryString();
        $channels = Channel::orderBy('name')->get();

        return view('shortlinks::links.index', compact('links', 'channels', 'estado'));
    }

    public function store(Request $request)
    {
        $base = ['user_id' => $request->user()->id];

        if ($request->boolean('multiple')) {
            $urls = collect(preg_split('/\R/', (string) $request->urls))->map(fn ($u) => trim($u))->filter()->unique()->values();
            Validator::make(['urls' => $urls->all()], [
                'urls'   => 'required|array|max:50',
                'urls.*' => 'url:http,https|max:2000',
            ], ['urls.*.url' => __('URL no válida: :input')])->validate();

            // Las opciones se aplican a todos; alias y título son por enlace, no aplican.
            $datos = Arr::except($this->datos($request, null, false), ['url', 'alias', 'title']);
            foreach ($urls as $url) {
                Link::create($base + $datos + ['url' => $url, 'alias' => Link::newAlias()]);
            }

            // back(): se acorta desde Enlaces y desde el Panel.
            return back()->with('success', __(':n enlaces creados.', ['n' => $urls->count()]));
        }

        $datos = $this->datos($request);
        $datos['alias'] ??= Link::newAlias();
        $link = Link::create($base + $datos);

        return back()->with('success', __('Enlace creado: :url', ['url' => $link->short_url]));
    }

    public function edit(Link $link)
    {
        $channels = Channel::orderBy('name')->get();

        return view('shortlinks::links.edit', compact('link', 'channels'));
    }

    public function update(Request $request, Link $link)
    {
        $link->update($this->datos($request, $link));

        return redirect()->route('shortlinks.links.index')->with('success', __('Enlace actualizado con éxito.'));
    }

    public function archive(Link $link)
    {
        $link->update(['archived' => !$link->archived]);

        return back()->with('success', $link->archived ? __('Enlace archivado.') : __('Enlace restaurado.'));
    }

    public function destroy(Link $link)
    {
        $link->delete();

        return back()->with('success', __('Enlace eliminado con éxito.'));
    }

    private function datos(Request $request, ?Link $link = null, bool $conUrl = true): array
    {
        $request->merge(['alias' => $request->filled('alias') ? Str::lower($request->alias) : null]);

        $datos = $request->validate([
            'url'            => $conUrl ? 'required|url:http,https|max:2000' : 'nullable',
            'url_ios'        => 'nullable|url:http,https|max:2000',
            'url_android'    => 'nullable|url:http,https|max:2000',
            'alias'          => ['nullable', 'alpha_dash:ascii', 'min:3', 'max:50', Rule::unique('shortlink_links', 'alias')->ignore($link)],
            'channel_id'     => 'nullable|exists:shortlink_channels,id',
            'title'          => 'nullable|string|max:150',
            'description'    => 'nullable|string|max:255',
            'access_password' => 'nullable|string|max:100',
            'expires_at'     => 'nullable|date',
            'click_limit'    => 'nullable|integer|min:1',
            'expiration_url' => 'nullable|url:http,https|max:2000',
        ]);
        // El middleware xss pasa todo por strip_tags y convierte null en ''; se devuelven a null.
        $datos = array_map(fn ($v) => $v === '' ? null : $v, $datos);

        // Contraseña vacía = conservar la actual; la casilla la quita.
        if (!filled($datos['access_password'] ?? null)) {
            unset($datos['access_password']);
        }
        if ($request->boolean('remove_password')) {
            $datos['access_password'] = null;
        }

        return $datos;
    }
}
