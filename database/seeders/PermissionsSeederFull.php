<?php

namespace Database\Seeders;

use App\Models\Module;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Registra todos los modulos y permisos que el codigo referencia (@can / middleware
 * 'permission:') y deja el rol Admin con acceso total. Es aditivo e idempotente:
 * no quita permisos existentes ni de la tabla ni del rol.
 */
class PermissionsSeederFull extends Seeder
{
    public function run()
    {
        $crud = ['manage', 'create', 'edit', 'delete'];

        $modules = [
            'analisisregistrosnna' => ['manage', 'export'],
            'analytics-dashboard'  => ['manage', 'create', 'delete', 'export'],
            'announcement'         => $crud,
            'apikey'               => array_merge($crud, ['export']),
            'apilog'               => array_merge($crud, ['export']),
            'blog'                 => array_merge($crud, ['show', 'export']),
            'booking'              => array_merge($crud, ['design', 'fill', 'payment']),
            'candidatos'           => $crud,
            'category'             => array_merge($crud, ['show', 'export']),
            'chat'                 => ['manage'],
            'contratos'            => ['edit', 'delete'],
            'customfield'          => array_merge($crud, ['export', 'view']),
            'dashboardwidget'      => $crud,
            'document'             => $crud,
            'empleados'            => $crud,
            'estado'               => $crud,
            'event'                => $crud,
            'faqs'                 => $crud,
            'feedback'             => ['manage', 'show', 'delete'],
            'form'                 => array_merge($crud, ['design', 'duplicate', 'fill', 'integration', 'payment']),
            'form-category'        => $crud,
            'form-rule'            => $crud,
            'form-status'          => $crud,
            'form-template'        => array_merge($crud, ['design']),
            'knowledge'            => $crud,
            'knowledge-category'   => $crud,
            'landing-page'         => ['manage'],
            'language'             => ['manage', 'create', 'delete'],
            'listadoelectoral'     => $crud,
            'maenotarios'          => $crud,
            'maeplantillas'        => ['edit'],
            'mailtemplate'         => ['manage', 'edit', 'export'],
            'marcarsinhuella'      => ['manage'],
            'module'               => array_merge($crud, ['show', 'export']),
            'page-setting'         => array_merge($crud, ['export']),
            'parametros'           => array_merge($crud, ['export']),
            'permission'           => $crud,
            'poll'                 => array_merge($crud, ['result', 'vote']),
            'priority'             => array_merge($crud, ['export']),
            'rcms'                 => array_merge($crud, ['export']),
            'role'                 => array_merge($crud, ['export']),
            'setting'              => ['manage'],
            'sms-template'         => ['manage', 'edit', 'export'],
            'statusticket'         => array_merge($crud, ['export', 'view']),
            'submitted-form'       => ['manage', 'edit', 'delete', 'show', 'copyurl', 'download'],
            'testimonial'          => $crud,
            'ticket'               => array_merge($crud, ['export', 'sendmail']),
            'ticketdashboard'      => ['manage'],
            'ticketnote'           => ['create', 'store'],
            'ticketsareas'         => array_merge($crud, ['export', 'view']),
            'ticketscategory'      => array_merge($crud, ['export']),
            'tipoinmuebles'        => $crud,
            'tramites'             => ['edit'],
            'traslados'            => array_merge($crud, ['export']),
            'uip'                  => ['manage'],
            'user'                 => array_merge($crud, ['export', 'impersonate', 'phoneverified', 'emailverified']),
        ];

        // Permisos cuyo nombre no sigue el patron accion-modulo.
        $sueltos = [
            'access-all-form',
            'change-status-form-status',
            'document-generate-document',
            'theme-setting-form',
        ];

        foreach ($modules as $module => $acciones) {
            Module::firstOrCreate(['name' => $module]);
            foreach ($acciones as $accion) {
                Permission::firstOrCreate(['name' => $accion . '-' . $module]);
            }
        }

        foreach ($sueltos as $nombre) {
            Permission::firstOrCreate(['name' => $nombre]);
        }

        Role::firstOrCreate(['name' => 'Admin'])->givePermissionTo(Permission::all());
    }
}
