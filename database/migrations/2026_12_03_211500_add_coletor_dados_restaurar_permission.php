<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissao = Permission::updateOrCreate(
            [
                'slug' => 'dashboard.coletor-dados.restaurar',
                'resource' => 'coletor-dados',
            ],
            [
                'name' => 'Módulo Coletor-dados - restaurar',
                'slug' => 'dashboard.coletor-dados.restaurar',
                'resource' => 'coletor-dados',
            ]
        );

        $roleIds = DB::table('permission_role')
            ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->where('permissions.resource', 'coletor-dados')
            ->distinct()
            ->pluck('permission_role.role_id');

        $agora = now();
        Role::query()
            ->whereIn('id', $roleIds)
            ->get()
            ->each(function (Role $role) use ($permissao, $agora) {
                $existe = DB::table('permission_role')
                    ->where('role_id', $role->id)
                    ->where('permission_id', $permissao->id)
                    ->exists();

                if (! $existe) {
                    DB::table('permission_role')->insert([
                        'role_id' => $role->id,
                        'permission_id' => $permissao->id,
                        'created_at' => $agora,
                        'updated_at' => $agora,
                    ]);
                }

                if (method_exists($role, 'clearCache')) {
                    $role->clearCache();
                }
            });
    }

    public function down(): void
    {
        $slug = 'dashboard.coletor-dados.restaurar';
        $id = Permission::where('slug', $slug)->value('id');

        if ($id) {
            DB::table('permission_role')->where('permission_id', $id)->delete();
            Permission::where('id', $id)->delete();
        }

        Role::query()
            ->where('slug', 'local')
            ->get()
            ->each(function (Role $role) {
                if (method_exists($role, 'clearCache')) {
                    $role->clearCache();
                }
            });
    }
};
