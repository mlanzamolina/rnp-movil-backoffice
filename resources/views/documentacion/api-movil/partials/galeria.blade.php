{{--
|--------------------------------------------------------------------------
| Galería de capturas (2 por fila + visor a pantalla completa)
|--------------------------------------------------------------------------
| Idéntica en todos los módulos a propósito: es lo que hace que la
| documentación se sienta la misma en todo el panel. No la modifique.
|
| Las capturas van en la carpeta que indique $imgBase en la vista padre.
| Mientras el archivo no exista, `onerror` deja un marcador con el NOMBRE
| que hay que subir, así la documentación se publica hoy y las capturas se
| agregan después sin tocar código.
|
| Parámetros:
|   $imgs : lista. Cada item puede ser 'archivo.png' o
|           ['file' => 'archivo.png', 'caption' => 'Pie de foto'].
|   $base : carpeta base (se hereda de la vista padre como $imgBase).
--}}
@php
    $docBase = rtrim($base ?? ($imgBase ?? 'assets/admin/img/documentacion'), '/');
@endphp

<div class="doc-img-grid my-3">
    @foreach (($imgs ?? []) as $docImg)
        @php
            $docFile    = is_array($docImg) ? ($docImg['file'] ?? '') : $docImg;
            $docCaption = is_array($docImg) ? ($docImg['caption'] ?? '') : '';
            $docRuta    = $docBase . '/' . $docFile;

            // dynamicAsset existe en el panel 6amMart; fuera de él, asset() basta.
            $docSrc = function_exists('dynamicAsset') ? dynamicAsset($docRuta) : asset($docRuta);
        @endphp
        <figure class="doc-img-item mb-0">
            <a href="{{ $docSrc }}" class="doc-img-link" data-caption="{{ $docCaption }}">
                <img class="doc-img" src="{{ $docSrc }}" alt="{{ $docCaption ?: $docFile }}"
                     loading="lazy" data-file="{{ $docFile }}" onerror="docImgFallback(this)">
            </a>
            @if ($docCaption)
                <figcaption>{{ $docCaption }}</figcaption>
            @endif
        </figure>
    @endforeach
</div>
