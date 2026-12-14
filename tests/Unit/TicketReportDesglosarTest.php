<?php

namespace Tests\Unit;

use App\Http\Controllers\TicketReportController;
use PHPUnit\Framework\TestCase;

/**
 * conversions.description guarda el movimiento como un solo texto.
 * Estas son las cinco formas que escribe TicketConversionController.
 */
class TicketReportDesglosarTest extends TestCase
{
    public function test_separa_area_anterior_y_nueva(): void
    {
        $r = TicketReportController::desglosar('Area anterior: CALIDAD Y GESTION - Nueva area: TECNOLOGIA');

        $this->assertSame('CALIDAD Y GESTION', $r['area_anterior']);
        $this->assertSame('TECNOLOGIA', $r['area_nueva']);
        $this->assertSame('', $r['mensaje']);
    }

    public function test_separa_estado_anterior_y_nuevo(): void
    {
        $r = TicketReportController::desglosar('Estado anterior: INGRESADO - Nuevo estado: ASIGNADO A UNIDAD');

        $this->assertSame('INGRESADO', $r['estado_anterior']);
        $this->assertSame('ASIGNADO A UNIDAD', $r['estado_nuevo']);
    }

    public function test_extrae_categoria_asignada_con_tilde(): void
    {
        $r = TicketReportController::desglosar('Categoría asignada: VALIDACION PADRES E HIJOS');

        $this->assertSame('VALIDACION PADRES E HIJOS', $r['categoria_asignada']);
        $this->assertSame('Asignacion de categoria', $r['tipo']);
    }

    public function test_separa_categoria_anterior_y_nueva(): void
    {
        $r = TicketReportController::desglosar('Categoría anterior: OTROS - Nueva categoría: VALIDACION DNI');

        $this->assertSame('OTROS', $r['categoria_anterior']);
        $this->assertSame('VALIDACION DNI', $r['categoria_asignada']);
        $this->assertSame('Cambio de categoria', $r['tipo']);
        $this->assertSame('', $r['mensaje']);
    }

    public function test_texto_libre_va_a_mensaje_sin_html(): void
    {
        $r = TicketReportController::desglosar('Respuesta por correo: <br> buenas tardes,&nbsp;su DNI esta listo.');

        $this->assertSame('Respuesta por correo: buenas tardes, su DNI esta listo.', $r['mensaje']);
        $this->assertSame('', $r['area_anterior']);
        $this->assertSame('', $r['estado_nuevo']);
    }

    public function test_descripcion_vacia_no_rompe(): void
    {
        $r = TicketReportController::desglosar(null);

        // Sin texto puede ser una respuesta que solo trae adjuntos.
        $this->assertSame('Mensaje', $r['tipo']);
        unset($r['tipo']);
        $this->assertSame(['', '', '', '', '', '', ''], array_values($r));
    }
}
