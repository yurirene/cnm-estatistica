<?php

namespace App\Services\Formularios;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\QueryException;

class SalvarFormularioUnicoService
{
    /**
     * Cria ou atualiza o único formulário da instância no ano.
     *
     * @param  class-string<Model>  $modelClass
     * @param  array<string, mixed>  $chaves
     * @param  array<string, mixed>  $dados
     */
    public static function salvar(string $modelClass, array $chaves, array $dados): Model
    {
        $formulario = self::buscar($modelClass, $chaves);

        if ($formulario) {
            return self::atualizar($formulario, $dados);
        }

        try {
            return $modelClass::create(array_merge($chaves, $dados));
        } catch (QueryException $e) {
            if (!self::ehViolacaoUnicidade($e)) {
                throw $e;
            }

            return self::atualizar(self::buscarOuFalhar($modelClass, $chaves), $dados);
        }
    }

    /**
     * Devolve o formulário existente ou cria um com os valores padrão.
     *
     * @param  class-string<Model>  $modelClass
     * @param  array<string, mixed>  $chaves
     * @param  array<string, mixed>  $padraoCriacao
     */
    public static function obterOuCriar(string $modelClass, array $chaves, array $padraoCriacao = []): Model
    {
        $formulario = self::buscar($modelClass, $chaves);

        if ($formulario) {
            return self::restaurarSeNecessario($formulario);
        }

        try {
            return $modelClass::create(array_merge($chaves, $padraoCriacao));
        } catch (QueryException $e) {
            if (!self::ehViolacaoUnicidade($e)) {
                throw $e;
            }

            return self::restaurarSeNecessario(self::buscarOuFalhar($modelClass, $chaves));
        }
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @param  array<string, mixed>  $chaves
     */
    private static function buscar(string $modelClass, array $chaves): ?Model
    {
        return self::consulta($modelClass, $chaves)->lockForUpdate()->first();
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @param  array<string, mixed>  $chaves
     */
    private static function buscarOuFalhar(string $modelClass, array $chaves): Model
    {
        return self::consulta($modelClass, $chaves)->lockForUpdate()->firstOrFail();
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @param  array<string, mixed>  $chaves
     */
    private static function consulta(string $modelClass, array $chaves)
    {
        $query = self::usaSoftDeletes($modelClass)
            ? $modelClass::withTrashed()
            : $modelClass::query();

        foreach ($chaves as $campo => $valor) {
            $query->where($campo, $valor);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private static function atualizar(Model $formulario, array $dados): Model
    {
        self::restaurarSeNecessario($formulario);
        $formulario->fill($dados);
        $formulario->save();

        return $formulario;
    }

    private static function restaurarSeNecessario(Model $formulario): Model
    {
        if (self::usaSoftDeletes($formulario::class) && $formulario->trashed()) {
            $formulario->restore();
        }

        return $formulario;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private static function usaSoftDeletes(string $modelClass): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($modelClass), true);
    }

    private static function ehViolacaoUnicidade(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = $e->errorInfo[1] ?? null;

        return $sqlState === '23000' || (int) $driverCode === 1062;
    }
}
