<?php

namespace Modules\ShortLinks\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\ShortLinks\Models\Channel;
use Modules\ShortLinks\Models\Link;
use Modules\ShortLinks\Models\Qr;

class QrController extends Controller
{
    function __construct()
    {
        $this->middleware('permission:manage-shortlinks', ['only' => ['index', 'svg', 'print']]);
        $this->middleware('permission:create-shortlinks', ['only' => ['create', 'store', 'duplicate', 'preview']]);
        $this->middleware('permission:edit-shortlinks', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-shortlinks', ['only' => ['destroy']]);
    }

    public function index(Request $request)
    {
        $query = Qr::with('link', 'channel')->latest('id');
        if ($request->filled('q')) {
            $query->whereRaw('LOWER(name) LIKE ?', ['%' . mb_strtolower($request->q) . '%']);
        }
        if ($request->filled('channel')) {
            $query->where('channel_id', $request->integer('channel'));
        }

        $qrs = $query->paginate(24)->withQueryString();
        $channels = Channel::orderBy('name')->get();
        $scans = Link::has('qr')->sum('clicks');

        return view('shortlinks::qrs.index', compact('qrs', 'channels', 'scans'));
    }

    public function create(Request $request)
    {
        // "Crear QR" desde un enlace llega con ?url=.
        $qr = new Qr(['type' => 'link', 'data' => ['url' => $request->query('url')], 'design' => Qr::DESIGN]);

        return $this->form($qr);
    }

    public function store(Request $request)
    {
        $this->guardar($request, new Qr(['user_id' => $request->user()->id]));

        return redirect()->route('shortlinks.qrs.index')->with('success', __('Código QR creado con éxito.'));
    }

    public function edit(Qr $qr)
    {
        return $this->form($qr);
    }

    public function update(Request $request, Qr $qr)
    {
        $this->guardar($request, $qr);

        return redirect()->route('shortlinks.qrs.index')->with('success', __('Código QR actualizado con éxito.'));
    }

    public function destroy(Qr $qr)
    {
        $link = $qr->link;
        DB::transaction(function () use ($qr, $link) {
            $qr->delete();
            $link?->delete();
        });
        if ($qr->design['logo'] ?? null) {
            Storage::disk('local')->delete($qr->design['logo']);
        }

        return back()->with('success', __('Código QR eliminado con éxito.'));
    }

    public function duplicate(Request $request, Qr $qr)
    {
        DB::transaction(function () use ($request, $qr) {
            $copy = $qr->replicate();
            $copy->name = Str::limit($qr->name, 90, '') . ' (copia)';
            $copy->user_id = $request->user()->id;
            if ($qr->link) {
                $link = $qr->link->replicate(['clicks']);
                $link->alias = Link::newAlias();
                $link->save();
                $copy->link_id = $link->id;
            }
            if ($logo = $qr->design['logo'] ?? null) {
                $nuevo = 'shortlinks/logos/' . Str::random(40) . '.' . pathinfo($logo, PATHINFO_EXTENSION);
                Storage::disk('local')->copy($logo, $nuevo);
                $copy->design = ['logo' => $nuevo] + $qr->design;
            }
            $copy->save();
        });

        return back()->with('success', __('Código QR duplicado.'));
    }

    /** Vista previa en vivo del formulario (sin guardar). 204 si faltan datos. */
    public function preview(Request $request)
    {
        $qr = Qr::find($request->integer('qr_id')) ?? new Qr;
        if (!$request->filled('name')) {
            $request->merge(['name' => 'QR']); // el nombre no cambia el dibujo
        }
        try {
            $datos = $this->validar($request, $qr);
        } catch (ValidationException) {
            return response()->noContent();
        }
        $qr->fill(['type' => $datos['type'], 'data' => $datos['data'], 'design' => $datos['design']]);
        if ($qr->isDynamic() && !$qr->link) {
            $qr->setRelation('link', new Link(['alias' => 'xxxxxx']));
        }

        return response($qr->svg($request->file('logo')), 200, ['Content-Type' => 'image/svg+xml']);
    }

    /** SVG para mostrar (img) o descargar (?download=1). */
    public function svg(Request $request, Qr $qr)
    {
        $headers = ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, no-cache'];
        if ($request->boolean('download')) {
            $headers['Content-Disposition'] = 'attachment; filename="' . (Str::slug($qr->name) ?: 'qr') . '.svg"';
        }

        return response($qr->svg(), 200, $headers);
    }

    /** Página para imprimir o "Guardar como PDF" desde el navegador. */
    public function print(Qr $qr)
    {
        return view('shortlinks::qrs.print', compact('qr'));
    }

    private function form(Qr $qr)
    {
        $channels = Channel::orderBy('name')->get();

        return view('shortlinks::qrs.form', compact('qr', 'channels'));
    }

    private function validar(Request $request, Qr $qr): array
    {
        $request->validate(['type' => ['required', Rule::in(array_keys(Qr::TYPES))]]);
        $hex = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];

        $datos = $request->validate([
            'name'              => 'required|string|max:100',
            'channel_id'        => 'nullable|exists:shortlink_channels,id',
            'type'              => 'required',
            'design.fg'         => $hex,
            'design.bg'         => $hex,
            'design.fg2'        => $hex,
            'design.eye_outer'  => $hex,
            'design.eye_inner'  => $hex,
            'design.gradient'   => 'nullable|in:vertical,horizontal,diagonal,inverse_diagonal,radial',
            'design.style'      => 'required|in:square,dot,round',
            'design.eye'        => 'required|in:square,circle',
            'design.margin'     => 'required|integer|between:0,10',
            'design.ecc'        => 'required|in:L,M,Q,H',
            'design.logo_size'  => 'required|integer|between:10,30',
            'logo'              => 'nullable|image|mimes:png,jpg,jpeg|max:1024',
        ] + Qr::RULES[$request->type]);

        // El middleware xss convierte null en ''.
        $datos['channel_id'] = $datos['channel_id'] ?: null;
        $datos['design']['gradient'] = $datos['design']['gradient'] ?: null;
        $datos['design']['logo'] = $request->boolean('remove_logo') ? null : ($qr->design['logo'] ?? null);

        return $datos;
    }

    private function guardar(Request $request, Qr $qr): void
    {
        $datos = $this->validar($request, $qr);
        $logoAnterior = $qr->design['logo'] ?? null;
        if ($request->hasFile('logo')) {
            $datos['design']['logo'] = $request->file('logo')->store('shortlinks/logos', 'local');
        }

        $borrar = null;
        DB::transaction(function () use ($request, $qr, $datos, &$borrar) {
            $qr->fill(['name' => $datos['name'], 'channel_id' => $datos['channel_id'], 'type' => $datos['type'],
                'data' => $datos['data'], 'design' => $datos['design']]);

            if ($qr->isDynamic()) {
                $link = $qr->link ?? new Link(['alias' => Link::newAlias(), 'user_id' => $request->user()->id]);
                $link->fill(Qr::target($qr->type, $datos['data']))->save();
                $qr->link()->associate($link);
            } elseif ($qr->link) {
                // Pasó de dinámico a estático: el enlace corto ya no se usa.
                $borrar = $qr->link;
                $qr->link()->dissociate();
            }
            $qr->save();
            $borrar?->delete();
        });

        if ($logoAnterior && $logoAnterior !== $qr->design['logo']) {
            Storage::disk('local')->delete($logoAnterior);
        }
    }
}
