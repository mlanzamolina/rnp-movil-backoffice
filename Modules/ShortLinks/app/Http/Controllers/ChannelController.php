<?php

namespace Modules\ShortLinks\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\ShortLinks\Models\Channel;

class ChannelController extends Controller
{
    function __construct()
    {
        $this->middleware('permission:manage-shortlinks', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-shortlinks', ['only' => ['store']]);
        $this->middleware('permission:edit-shortlinks', ['only' => ['update']]);
        $this->middleware('permission:delete-shortlinks', ['only' => ['destroy']]);
    }

    public function index()
    {
        $channels = Channel::withCount(['links' => fn ($q) => $q->doesntHave('qr'), 'qrs'])
            ->orderByDesc('starred')->orderBy('name')->get();

        return view('shortlinks::channels.index', compact('channels'));
    }

    public function show(Channel $channel)
    {
        // Una sola lista (QR y enlaces) por fecha, como ceyss.link.
        // ponytail: sin paginar; si un canal llega a cientos de elementos, paginar cada tipo.
        $items = $channel->qrs()->with('link')->get()
            ->concat($channel->links()->doesntHave('qr')->withUnicos()->get())
            ->sortByDesc('created_at')->values();

        return view('shortlinks::channels.show', compact('channel', 'items'));
    }

    public function store(Request $request)
    {
        Channel::create($this->datos($request) + ['user_id' => $request->user()->id]);

        return redirect()->route('shortlinks.channels.index')->with('success', __('Canal creado con éxito.'));
    }

    public function update(Request $request, Channel $channel)
    {
        $channel->update($this->datos($request));

        return redirect()->route('shortlinks.channels.index')->with('success', __('Canal actualizado con éxito.'));
    }

    public function destroy(Channel $channel)
    {
        $channel->delete();

        return redirect()->route('shortlinks.channels.index')->with('success', __('Canal eliminado con éxito.'));
    }

    private function datos(Request $request): array
    {
        $datos = $request->validate([
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'color'       => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        $datos['starred'] = $request->boolean('starred');

        return $datos;
    }
}
