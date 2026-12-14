<?php

namespace Tests\Unit\Movil;

use App\Services\Movil\AjustesMovil;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/** Los valores recomendados de Ajustes > Seguridad API Móvil son válidos y se comparan bien con lo que está en uso. */
class AjustesRecomendadosTest extends TestCase
{
    public function test_cada_recomendado_corresponde_a_un_campo_y_pasa_su_validacion(): void
    {
        $valores = [];
        foreach (array_keys(AjustesMovil::RECOMENDADOS) as $clave) {
            $this->assertArrayHasKey($clave, AjustesMovil::CAMPOS, "Recomendado sin campo: {$clave}");
            $valores[$clave] = AjustesMovil::recomendado($clave);
            $this->assertNotSame('', $valores[$clave], "Recomendado vacío: {$clave}");
        }

        $this->assertTrue(Validator::make($valores, AjustesMovil::reglas())->passes());
        $this->assertSame(parse_url((string) config('app.url'), PHP_URL_HOST), AjustesMovil::recomendado('movil_jwt_iss'));
        $this->assertNull(AjustesMovil::recomendado('movil_alertas_correo'));
    }

    public function test_detecta_que_ajustes_en_uso_difieren_de_lo_recomendado(): void
    {
        foreach (array_keys(AjustesMovil::RECOMENDADOS) as $clave) {
            [$ruta, $tipo] = AjustesMovil::CAMPOS[$clave];
            config(["movil.$ruta" => AjustesMovil::convertir((string) AjustesMovil::recomendado($clave), $tipo)]);
        }
        $this->assertSame([], AjustesMovil::difierenDeRecomendado());

        config(['movil.estricto.A' => false, 'movil.limites.nivel-c' => [60, 500], 'movil.campos_v2.arbol.quitar' => []]);

        $this->assertSame(
            ['Modo estricto nivel A', 'Nivel C: por IP / min', 'Árbol v2: campos a quitar'],
            AjustesMovil::difierenDeRecomendado(),
        );
    }
}
