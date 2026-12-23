<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('formularios_local_v1')) {
            return;
        }

        $this->removerDuplicatas();

        if (Schema::hasIndex('formularios_local_v1', 'formularios_local_ano_local_idx')) {
            Schema::table('formularios_local_v1', function (Blueprint $table) {
                $table->dropIndex('formularios_local_ano_local_idx');
            });
        }

        if (!Schema::hasIndex('formularios_local_v1', 'formularios_local_ano_local_unq')) {
            Schema::table('formularios_local_v1', function (Blueprint $table) {
                $table->unique(['ano_referencia', 'local_id'], 'formularios_local_ano_local_unq');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('formularios_local_v1')) {
            return;
        }

        if (Schema::hasIndex('formularios_local_v1', 'formularios_local_ano_local_unq')) {
            Schema::table('formularios_local_v1', function (Blueprint $table) {
                $table->dropUnique('formularios_local_ano_local_unq');
            });
        }

        if (!Schema::hasIndex('formularios_local_v1', 'formularios_local_ano_local_idx')) {
            Schema::table('formularios_local_v1', function (Blueprint $table) {
                $table->index(['ano_referencia', 'local_id'], 'formularios_local_ano_local_idx');
            });
        }
    }

    private function removerDuplicatas(): void
    {
        $grupos = DB::table('formularios_local_v1')
            ->select('ano_referencia', 'local_id')
            ->groupBy('ano_referencia', 'local_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($grupos as $grupo) {
            $ids = DB::table('formularios_local_v1')
                ->where('ano_referencia', $grupo->ano_referencia)
                ->where('local_id', $grupo->local_id)
                ->orderByRaw('deleted_at IS NULL DESC')
                ->orderByDesc('updated_at')
                ->orderBy('id')
                ->pluck('id');

            $ids->shift();

            if ($ids->isNotEmpty()) {
                DB::table('formularios_local_v1')->whereIn('id', $ids)->delete();
            }
        }
    }
};
