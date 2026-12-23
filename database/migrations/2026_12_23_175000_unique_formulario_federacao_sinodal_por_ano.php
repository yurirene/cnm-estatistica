<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->protegerTabela(
            'formularios_federacao_v1',
            'federacao_id',
            'formularios_fed_ano_fed_idx',
            'formularios_fed_ano_fed_unq'
        );
        $this->protegerTabela(
            'formularios_sinodal_v1',
            'sinodal_id',
            'formularios_sin_ano_sin_idx',
            'formularios_sin_ano_sin_unq'
        );
    }

    public function down(): void
    {
        $this->reverterTabela(
            'formularios_federacao_v1',
            'federacao_id',
            'formularios_fed_ano_fed_idx',
            'formularios_fed_ano_fed_unq'
        );
        $this->reverterTabela(
            'formularios_sinodal_v1',
            'sinodal_id',
            'formularios_sin_ano_sin_idx',
            'formularios_sin_ano_sin_unq'
        );
    }

    private function protegerTabela(
        string $tabela,
        string $colunaInstancia,
        string $indiceAntigo,
        string $indiceUnico
    ): void {
        if (!Schema::hasTable($tabela)) {
            return;
        }

        $this->removerDuplicatas($tabela, $colunaInstancia);

        if (Schema::hasIndex($tabela, $indiceAntigo)) {
            Schema::table($tabela, function (Blueprint $table) use ($indiceAntigo) {
                $table->dropIndex($indiceAntigo);
            });
        }

        if (!Schema::hasIndex($tabela, $indiceUnico)) {
            Schema::table($tabela, function (Blueprint $table) use ($colunaInstancia, $indiceUnico) {
                $table->unique(['ano_referencia', $colunaInstancia], $indiceUnico);
            });
        }
    }

    private function reverterTabela(
        string $tabela,
        string $colunaInstancia,
        string $indiceAntigo,
        string $indiceUnico
    ): void {
        if (!Schema::hasTable($tabela)) {
            return;
        }

        if (Schema::hasIndex($tabela, $indiceUnico)) {
            Schema::table($tabela, function (Blueprint $table) use ($indiceUnico) {
                $table->dropUnique($indiceUnico);
            });
        }

        if (!Schema::hasIndex($tabela, $indiceAntigo)) {
            Schema::table($tabela, function (Blueprint $table) use ($colunaInstancia, $indiceAntigo) {
                $table->index(['ano_referencia', $colunaInstancia], $indiceAntigo);
            });
        }
    }

    private function removerDuplicatas(string $tabela, string $colunaInstancia): void
    {
        $grupos = DB::table($tabela)
            ->select('ano_referencia', $colunaInstancia)
            ->groupBy('ano_referencia', $colunaInstancia)
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($grupos as $grupo) {
            $query = DB::table($tabela)
                ->where('ano_referencia', $grupo->ano_referencia)
                ->where($colunaInstancia, $grupo->{$colunaInstancia});

            if (Schema::hasColumn($tabela, 'deleted_at')) {
                $query->orderByRaw('deleted_at IS NULL DESC');
            }

            $ids = $query
                ->orderByDesc('updated_at')
                ->orderBy('id')
                ->pluck('id');

            $ids->shift();

            if ($ids->isNotEmpty()) {
                DB::table($tabela)->whereIn('id', $ids)->delete();
            }
        }
    }
};
