<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('aviso_usuarios');
        Schema::dropIfExists('avisos');
        Schema::dropIfExists('consignacao_produtos');
        Schema::dropIfExists('fluxo_estoque_produtos');
        Schema::dropIfExists('produtos_fluxo_caixa');
        Schema::dropIfExists('pedidos');
        Schema::dropIfExists('produtos');

        $roleNames = ['secreatria_produtos', 'secretaria_produtos', 'produtos_vendedor', 'produtos_caixa'];
        $roleIds = DB::table('roles')->whereIn('name', $roleNames)->pluck('id');

        if ($roleIds->isNotEmpty()) {
            // Usuários dessas roles ficam sem perfil até reatribuição manual.
            DB::table('users')->whereIn('role_id', $roleIds)->update(['role_id' => null]);
            DB::table('permission_role')->whereIn('role_id', $roleIds)->delete();
            DB::table('roles')->whereIn('id', $roleIds)->delete();
        }

        $permissionIds = DB::table('permissions')
            ->where(function ($q) {
                $q->where('resource', 'like', '%produto%')
                    ->orWhere('resource', 'like', '%pedido%')
                    ->orWhere('resource', 'avisos')
                    ->orWhere('slug', 'like', 'dashboard.produtos%')
                    ->orWhere('slug', 'like', 'dashboard.pedidos%')
                    ->orWhere('slug', 'like', 'dashboard.estoque%')
                    ->orWhere('slug', 'like', 'dashboard.consignacao%')
                    ->orWhere('slug', 'like', 'dashboard.avisos%');
            })
            ->pluck('id');

        if ($permissionIds->isNotEmpty()) {
            DB::table('permission_role')->whereIn('permission_id', $permissionIds)->delete();
            DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        }
    }

    public function down(): void
    {
        // Remoção irreversível de módulos descontinuados.
    }
};
