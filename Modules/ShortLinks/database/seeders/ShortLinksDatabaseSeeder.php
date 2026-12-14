<?php

namespace Modules\ShortLinks\Database\Seeders;

use App\Models\Module;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** Permisos del módulo para el rol Admin (mismo patrón que PermissionsSeederTraslados). */
class ShortLinksDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::firstOrCreate(['name' => 'Admin']);
        Module::firstOrCreate(['name' => 'shortlinks']);

        foreach (['manage', 'create', 'edit', 'delete', 'export'] as $permission) {
            $role->givePermissionTo(Permission::firstOrCreate(['name' => $permission . '-shortlinks']));
        }
    }
}
