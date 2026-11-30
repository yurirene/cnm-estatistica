<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndexIfMissing('formularios_local_v1', 'formularios_local_ano_local_idx', ['ano_referencia', 'local_id']);
        $this->addIndexIfMissing('formularios_federacao_v1', 'formularios_fed_ano_fed_idx', ['ano_referencia', 'federacao_id']);
        $this->addIndexIfMissing('formularios_sinodal_v1', 'formularios_sin_ano_sin_idx', ['ano_referencia', 'sinodal_id']);
        $this->addIndexIfMissing('rankings', 'rankings_sinodal_ano_idx', ['sinodal_id', 'ano_referencia']);
        $this->addIndexIfMissing('comprovantes_aci', 'comprovantes_aci_sinodal_ano_idx', ['sinodal_id', 'ano']);
        $this->addIndexIfMissing('parametros', 'parametros_nome_idx', ['nome']);
    }

    public function down(): void
    {
        $this->dropIndexIfExists('formularios_local_v1', 'formularios_local_ano_local_idx');
        $this->dropIndexIfExists('formularios_federacao_v1', 'formularios_fed_ano_fed_idx');
        $this->dropIndexIfExists('formularios_sinodal_v1', 'formularios_sin_ano_sin_idx');
        $this->dropIndexIfExists('rankings', 'rankings_sinodal_ano_idx');
        $this->dropIndexIfExists('comprovantes_aci', 'comprovantes_aci_sinodal_ano_idx');
        $this->dropIndexIfExists('parametros', 'parametros_nome_idx');
    }

    /**
     * @param  list<string>  $columns
     */
    private function addIndexIfMissing(string $table, string $indexName, array $columns): void
    {
        if (!Schema::hasTable($table) || Schema::hasIndex($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName) {
            $blueprint->index($columns, $indexName);
        });
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (!Schema::hasTable($table) || !Schema::hasIndex($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($indexName) {
            $blueprint->dropIndex($indexName);
        });
    }
};
