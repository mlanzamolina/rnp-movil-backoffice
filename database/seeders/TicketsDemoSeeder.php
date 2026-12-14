<?php

namespace Database\Seeders;

use App\Models\AreasTicket;
use App\Models\Category;
use App\Models\Conversion;
use App\Models\StatusTicket;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Tickets de prueba con su bitacora (conversions), usando los mismos formatos
 * de descripcion que escribe TicketConversionController, para poder probar el
 * Reporte de Tickets. NO se llama desde DatabaseSeeder: ejecutar a mano con
 *   php artisan db:seed --class=TicketsDemoSeeder
 */
class TicketsDemoSeeder extends Seeder
{
    public function run()
    {
        $admin = User::where('type', 'Admin')->first();
        if (!$admin) {
            $this->command->error('No existe usuario Admin. Corra UserSeeder primero.');
            return;
        }

        $areas   = AreasTicket::pluck('id', 'name');
        $estados = StatusTicket::pluck('id', 'name');

        $categorias = collect([
            'VALIDACION PADRES E HIJOS',
            'CERTIFICACIONES DE NACIMIENTO',
            'STATUS DE SOLICITUD DNI Y DINNA',
            'VALIDACION DNI',
            'OTROS',
        ])->mapWithKeys(fn($nombre) => [
            $nombre => Category::firstOrCreate(
                ['name' => $nombre],
                ['color' => '#0d6efd', 'created_by' => $admin->id]
            )->id,
        ]);

        $demo = [
            [
                'dni' => '0801199012345', 'name' => 'MARIA FERNANDA LOPEZ',
                'email' => 'maria.lopez@example.hn', 'mobile_no' => '99887766',
                'subject' => 'No aparece mi DNI en el sistema',
                'categoria' => 'VALIDACION DNI', 'dias' => 40,
                'movimientos' => [
                    ['categoria', 'VALIDACION DNI'],
                    ['area', 'CALIDAD Y GESTION', 'TECNOLOGIA'],
                    ['mensaje', 'Respuesta por correo: <br>Buenas tardes, su DNI esta en proceso de impresion en aproximadamente de 3 a 5 dias habiles.&nbsp;Gracias.'],
                    ['estado', 'SEGUIMIENTO', 'ATENDIDO'],
                ],
            ],
            [
                'dni' => '0501198567890', 'name' => 'JOSE ANTONIO MALDONADO',
                'email' => 'jose.maldonado@example.hn', 'mobile_no' => '33221100',
                'subject' => 'Solicitud de certificacion de nacimiento',
                'categoria' => 'CERTIFICACIONES DE NACIMIENTO', 'dias' => 32,
                'movimientos' => [
                    ['categoria', 'CERTIFICACIONES DE NACIMIENTO'],
                    ['area', 'CALIDAD Y GESTION', 'REGISTRO CIVIL'],
                    ['estado', 'INGRESADO', 'ASIGNADO A UNIDAD'],
                ],
            ],
            [
                'dni' => '0703200198765', 'name' => 'ANA LUCIA RODRIGUEZ',
                'email' => 'ana.rodriguez@example.hn', 'mobile_no' => '88776655',
                'subject' => 'Correccion de datos de mis hijos',
                'categoria' => 'VALIDACION PADRES E HIJOS', 'dias' => 21,
                'movimientos' => [
                    ['categoria', 'VALIDACION PADRES E HIJOS'],
                    ['area', 'CALIDAD Y GESTION', 'OFICIALIA'],
                    ['mensaje', 'Se solicita al ciudadano presentar partida de nacimiento original.'],
                    ['area', 'OFICIALIA', 'REGISTRO CIVIL'],
                    ['estado', 'ASIGNADO A UNIDAD', 'SEGUIMIENTO'],
                ],
            ],
            [
                'dni' => '0801197711223', 'name' => 'CARLOS ROBERTO MEJIA',
                'email' => 'carlos.mejia@example.hn', 'mobile_no' => '97531246',
                'subject' => 'Consulta de estado de solicitud',
                'categoria' => 'STATUS DE SOLICITUD DNI Y DINNA', 'dias' => 12,
                'movimientos' => [
                    ['categoria', 'STATUS DE SOLICITUD DNI Y DINNA'],
                    ['area', 'CALIDAD Y GESTION', 'TECNOLOGIA'],
                    ['estado', 'INGRESADO', 'ATENDIDO'],
                ],
            ],
            [
                'dni' => '0601199433445', 'name' => 'SANDRA PATRICIA CRUZ',
                'email' => 'sandra.cruz@example.hn', 'mobile_no' => '31415926',
                'subject' => 'Problema con la aplicacion movil',
                'categoria' => 'OTROS', 'dias' => 5,
                'movimientos' => [
                    ['categoria', 'OTROS'],
                    ['area', 'CALIDAD Y GESTION', 'TECNOLOGIA'],
                    ['mensaje', 'Respuesta por correo: <br>Se escalo el caso al area de sistemas para su revision.'],
                ],
            ],
            [
                'dni' => '0401198899001', 'name' => 'LUIS ALBERTO ZELAYA',
                'email' => 'luis.zelaya@example.hn', 'mobile_no' => '22446688',
                'subject' => 'Duplicado de tarjeta de identidad',
                'categoria' => 'VALIDACION DNI', 'dias' => 1,
                'movimientos' => [
                    ['categoria', 'VALIDACION DNI'],
                    ['area', 'CALIDAD Y GESTION', 'ASESORIA LEGAL'],
                    ['estado', 'PRE-REGISTRO', 'INGRESADO'],
                ],
            ],
            [
                // Caso de prueba con respuesta larga: verifica el alto de la celda
                // combinada de Mensaje en el Excel.
                'dni' => '0801200055667', 'name' => 'GREYSI YANETH GUEVARA HERNANDEZ',
                'email' => 'greysiguevara54@example.hn', 'mobile_no' => '17038616215',
                'subject' => 'Como solicito un certificado de nacimiento',
                'categoria' => 'CERTIFICACIONES DE NACIMIENTO', 'dias' => 3,
                'movimientos' => [
                    ['categoria', 'CERTIFICACIONES DE NACIMIENTO'],
                    ['mensaje', 'Respuesta por correo: <br>Buen Día Con gusto, para poder solicitar un Certificado de nacimiento, lo puede realizar desde la misma App RNP Móvil, realizando los siguientes pasos: Paso 1: Ingrese a la App RNP Móvil Paso 2: Presione Certificaciones Paso 3: Presione Certificación de Nacimiento Paso 4: Presione Generar Documento Paso 5: Se le abrirá el lector de código QR el cuál deberá de escanear el código QR pequeño que aparece en la parte de atrás de su DNI. Paso 6: Le saldrá dos opciones: Principal: Si es Certificado de Nacimiento personal Descendientes: Si es Certificado de Nacimiento de sus hijosPaso 7: Seleccione el nombre que aparece en azul, le saldrá dos opciones: Usar Guardada o Generar nueva. Paso 8: Si le da generar nueva: Le generará su certificación y le saldrá dos opciones compartir o listo. Paso 9: Si le da compartir se le abrirá a donde la quiere compartir ya sea sus documentos, wasap o imprimir desde su celular.'],
                    ['estado', 'INGRESADO', 'ATENDIDO'],
                ],
            ],
        ];

        foreach ($demo as $d) {
            // Idempotente: permite volver a correr el seeder para agregar casos nuevos.
            if (Ticket::where('email', $d['email'])->where('subject', $d['subject'])->exists()) {
                continue;
            }

            $creado = Carbon::now()->subDays($d['dias'])->setTime(8, 30);

            // forceFill: created_at/updated_at no estan en $fillable y se perderian con create().
            $ticket = (new Ticket)->forceFill([
                'ticket_id'   => '0',
                'dni'         => $d['dni'],
                'name'        => $d['name'],
                'email'       => $d['email'],
                'mobile_no'   => $d['mobile_no'],
                'category_id' => $categorias[$d['categoria']],
                'priority'    => 2,
                'subject'     => $d['subject'],
                'status'      => $estados['INGRESADO'] ?? 2,
                'type'        => 'Web',
                'description' => $d['subject'],
                'created_by'  => $admin->id,
                'attachments' => '',
                'area_id'     => $areas['CALIDAD Y GESTION'] ?? 1,
                'created_at'  => $creado,
                'updated_at'  => $creado,
            ]);
            $ticket->save();

            // La app usa el id real como ticket_id (ver TicketController::store).
            $ticket->forceFill(['ticket_id' => (string) $ticket->id, 'updated_at' => $creado])->save();

            $areaActual   = 'CALIDAD Y GESTION';
            $estadoActual = 'INGRESADO';
            $fecha        = $creado->copy();

            foreach ($d['movimientos'] as $i => $mov) {
                $fecha = $fecha->copy()->addHours(3 + $i);

                switch ($mov[0]) {
                    case 'categoria':
                        $descripcion = 'Categoría asignada: ' . $mov[1];
                        break;
                    case 'area':
                        $descripcion = 'Area anterior: ' . $mov[1] . ' - Nueva area: ' . $mov[2];
                        $areaActual  = $mov[2];
                        break;
                    case 'estado':
                        $descripcion  = 'Estado anterior: ' . $mov[1] . ' - Nuevo estado: ' . $mov[2];
                        $estadoActual = $mov[2];
                        break;
                    default:
                        $descripcion = $mov[1];
                }

                (new Conversion)->forceFill([
                    'ticket_id'   => $ticket->id,
                    'description' => $descripcion,
                    'attachments' => '',
                    'sender'      => (string) $admin->id,
                    'created_by'  => $admin->id,
                    'area_id'     => $areas[$areaActual] ?? null,
                    'created_at'  => $fecha,
                    'updated_at'  => $fecha,
                ])->save();
            }

            $ticket->forceFill([
                'area_id'       => $areas[$areaActual] ?? null,
                'status'        => $estados[$estadoActual] ?? $ticket->status,
                'user_ult_mov'  => $admin->id,
                'fecha_ult_mov' => $fecha,
                'updated_at'    => $fecha,
            ])->save();
        }

        $this->command->info('Tickets de prueba creados: ' . Ticket::count() . ' | movimientos: ' . Conversion::count());
    }
}
