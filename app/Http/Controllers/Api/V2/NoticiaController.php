<?php

namespace App\Http\Controllers\Api\V2;

use App\Facades\UtilityFacades;
use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Models\Blog;
use App\Models\BlogCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\App;

/** Noticias institucionales publicadas en la app (nivel C). */
class NoticiaController extends Controller
{
    /** Las 10 noticias más recientes. */
    public function index(): JsonResponse
    {
        App::setLocale(UtilityFacades::getActiveLanguage());

        return ApiHelpers::exito(['news' => Blog::latest()->take(10)->get()], __('Noticias'));
    }

    public function categorias(): JsonResponse
    {
        return ApiHelpers::exito(['categorias' => BlogCategory::all()], __('Categorías'));
    }

    public function show(int $id): JsonResponse
    {
        App::setLocale(UtilityFacades::getActiveLanguage());

        $noticia = Blog::find($id);
        if (!$noticia) {
            abort(404, 'Noticia no encontrada.');
        }

        return ApiHelpers::exito(['news' => $noticia], __('Detalle Noticia'));
    }
}
