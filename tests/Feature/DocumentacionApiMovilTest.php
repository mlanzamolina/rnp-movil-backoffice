<?php

namespace Tests\Feature;

use App\Http\Controllers\DocumentacionApiMovilController;
use Tests\TestCase;

/**
 * La documentación de la API Móvil (pantalla del panel): el índice no tiene
 * enlaces rotos, cada captura declarada existe y la redacción es de usted.
 */
class DocumentacionApiMovilTest extends TestCase
{
    private const VISTA = 'resources/views/documentacion/api-movil/index.blade.php';
    private const IMAGENES = 'images/documentacion/api-movil';

    public function test_el_indice_no_tiene_enlaces_rotos(): void
    {
        $html = file_get_contents(base_path(self::VISTA));

        foreach (DocumentacionApiMovilController::SECCIONES as [$ancla, $titulo]) {
            $this->assertStringContainsString('id="sec-' . $ancla . '"', $html, "La sección «{$titulo}» no tiene su tarjeta.");
        }

        preg_match_all('/id="sec-([a-z0-9-]+)"/', $html, $m);
        $this->assertSame(array_column(DocumentacionApiMovilController::SECCIONES, 0), $m[1], 'Las tarjetas deben ir en el orden del índice.');
    }

    public function test_cada_captura_existe_en_disco(): void
    {
        preg_match_all("/'file' => '([^']+)'/", file_get_contents(base_path(self::VISTA)), $m);

        $this->assertNotEmpty($m[1], 'La documentación dejó de declarar capturas.');
        foreach ($m[1] as $archivo) {
            $this->assertFileExists(public_path(self::IMAGENES . '/' . $archivo), "Falta la captura {$archivo}.");
        }
    }

    public function test_la_redaccion_es_de_usted(): void
    {
        $texto = file_get_contents(base_path(self::VISTA));

        $this->assertDoesNotMatchRegularExpression(
            '/(*UCP)\b(podés|hacé|mirá|poné|usá|tenés|querés|sabés|abrí|marcá|guardá|elegí)\b/iu',
            $texto,
            'La documentación debe tratar de usted.',
        );
    }
}
