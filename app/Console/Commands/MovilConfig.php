<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/** Muestra la configuración efectiva de config/movil.php y si los archivos existen. */
class MovilConfig extends Command
{
    protected $signature = 'movil:config';
    protected $description = 'Muestra qué valor tomó cada parámetro de RNP MÓVIL y verifica los archivos de secretos';

    public function handle(): int
    {
        $this->table(['Parámetro', 'Valor', 'Estado'], array_map(
            fn ($f) => [$f[0], $f[1], ['ok' => 'OK', 'aviso' => 'REVISAR', 'error' => 'FALTA'][$f[2]] ?? ''],
            \App\Services\Movil\AjustesMovil::estado(),
        ));

        return self::SUCCESS;
    }
}
