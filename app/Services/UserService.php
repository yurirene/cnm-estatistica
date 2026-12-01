<?php

namespace App\Services;

use App\Models\Role;
use App\Models\Regiao;
use App\Models\User;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserService
{

    public const HIERARQUIA = [
        1 => [2, 3],
        2 => [8],
        8 => [9],
        9 => [10]
    ];

    public const INSTANCIAS = [
        'sinodal' => 'App\Models\Sinodal',
        'federacao' => 'App\Models\Federacao',
        'local' => 'App\Models\Local',
    ];

    public static function getRoles()
    {
        $actor = auth()->user();
        if ($actor?->admin) {
            return Role::all();
        }

        $allowedIds = self::allowedRoleIds($actor);

        return Role::whereIn('id', $allowedIds)->get();
    }

    /**
     * IDs de roles que o ator pode atribuir (hierarquia). Admin: todas.
     *
     * @return list<int>
     */
    public static function allowedRoleIds(?User $actor = null): array
    {
        $actor ??= auth()->user();
        if ($actor === null) {
            return [];
        }

        if ($actor->admin) {
            return Role::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $ids = self::HIERARQUIA[$actor->role_id] ?? [];

        return array_values(array_map('intval', $ids));
    }

    public static function assertCanAssignRole(int $roleId): void
    {
        $actor = auth()->user();
        // Chamadas internas (seeders/tests) sem ator HTTP.
        if ($actor === null) {
            return;
        }

        if ($actor->admin) {
            return;
        }

        if (! in_array($roleId, self::allowedRoleIds($actor), true)) {
            throw ValidationException::withMessages([
                'role_id' => 'Você não pode atribuir este perfil.',
            ]);
        }
    }

    public static function getRegioes()
    {
        if (auth()->user()->admin) {
            return Regiao::all();
        }
        return Regiao::where('id', auth()->user()->regiao_id)->get();
    }

    public static function gerarSenhaTemporaria(): string
    {
        return '123';
    }

    public static function store(Request $request)
    {
        DB::beginTransaction();

        try {
            $roleId = (int) $request->role_id;
            self::assertCanAssignRole($roleId);

            $senhaTemporaria = self::gerarSenhaTemporaria();

            $usuario = new User([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($senhaTemporaria),
                'must_change_password' => true,
            ]);
            $usuario->role_id = $roleId;
            $usuario->save();
            $usuario->temporary_plain_password = $senhaTemporaria;

            $data = [];

            if ($request->filled('regiao_id')) {
                $data['regiao_id'] = $request->regiao_id;
            }

            if ($request->filled('campo')) {
                $campo = $request->campo;
                if (! in_array($campo, ['sinodal_id', 'federacao_id', 'local_id'], true)) {
                    throw new Exception('Campo de vínculo inválido');
                }
                $data[$campo] = $request->$campo;
            }

            if (!empty($data)) {
                $usuario->forceFill($data)->save();
            }

            DB::commit();

            return $usuario;
        } catch (ValidationException $th) {
            DB::rollBack();
            throw $th;
        } catch (\Throwable $th) {
            DB::rollBack();
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
            throw new Exception("Erro ao Salvar");
        }
    }

    public static function update(User $usuario, Request $request)
    {
        try {
            $data = [
                'name' => $request->name,
                'email' => $request->email
            ];

            if ($request->filled('regiao_id')) {
                $data['regiao_id'] = $request->regiao_id;
            }

            if ($request->filled('campo')) {
                $campo = $request->campo;
                if (! in_array($campo, ['sinodal_id', 'federacao_id', 'local_id'], true)) {
                    throw new Exception('Campo de vínculo inválido');
                }
                $data[$campo] = $request->$campo;
            }

            $usuario->forceFill($data)->save();

            if ($request->filled('role_id')) {
                $roleId = (int) $request->role_id;
                self::assertCanAssignRole($roleId);
                $usuario->role_id = $roleId;
                $usuario->save();
            }

            if (Gate::allows('isAdmin')) {
                $usuario = $usuario->fresh();
                self::atualizarPastaGoogleDrive($usuario, $request);
                self::atualizarConfiguracaoGmail($usuario->fresh(), $request);
            }

            return $usuario->fresh();
        } catch (ValidationException $th) {
            throw $th;
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
            throw new Exception("Erro ao Atualizar");
        }
    }

    public static function usuarioVinculado(
        Request $request,
        Model $instancia,
        string $perfil,
        string $campo
    ) : User {
        try {
            $usuario = $instancia->usuario;

            $perfil = Role::where('name', $perfil)->first();

            $new_request = (new Request([
                'name' => $request->nome_usuario,
                'email' => $request->email_usuario,
                $campo => $instancia->id,
                'role_id' => $perfil->id,
                'campo' => $campo
            ]));


            if (!is_null($usuario)) {
                $usuario =  self::update($usuario, $new_request);
            } else {
                $usuario = self::store($new_request);
            }

            return $usuario;
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
            throw new Exception("Erro ao processar usuário vinculado");

        }
    }

    public static function resetarSenha(User $usuario): string
    {
        try {
            $senhaTemporaria = self::gerarSenhaTemporaria();
            $usuario->update([
                'password' => Hash::make($senhaTemporaria),
                'must_change_password' => true,
            ]);

            return $senhaTemporaria;
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
            throw new Exception("Erro ao resetar senha");

        }
    }

    public static function queryUser(User $usuario, string $relacionamento) : array
    {
        foreach ($usuario->$relacionamento as $relacao) {
            $administrando[] = $relacao->id;
        }
        return $administrando;
    }

    public static function checkUser(array $request) : array
    {
        $usuario = User::where('email', $request['email'])
            ->when($request['isNovo'] == "true", function($sql) use ($request) {
                return $sql->where('id', '!=', $request['idUsuario']);
            })
            ->get()
            ->isNotEmpty();
            if ($usuario) {
                return [
                    'status' => false,
                    'msg' => 'E-mail em uso por outra UMP'
                ];
            }
            return [
                'status' => true,
                'msg' => 'E-mail disponível'
            ];
    }

    /**
     * Os registros da plataforma utilizam o id da sinodal, federação e local
     * Este método é responsavel por retornar o campo do banco de dados e o id da instância
     *
     * @return array
     */
    public static function getCampoInstanciaDB(): array
    {
        $retorno = [];
        $perfil = auth()->user()->role->name;

        if ($perfil == User::ROLE_SINODAL) {
            $retorno = [
                'campo' => 'sinodal_id',
                'id' => auth()->user()->sinodal_id
            ];
        }

        if ($perfil == User::ROLE_FEDERACAO) {
            $retorno = [
                'campo' => 'federacao_id',
                'id' => auth()->user()->federacao_id
            ];
        }

        if ($perfil == User::ROLE_LOCAL) {
            $retorno = [
                'campo' => 'local_id',
                'id' => auth()->user()->local_id
            ];
        }
        return $retorno;
    }

    /**
     * Retorna a model da instancia do usuário
     *
     * @param User $usuario
     * @return Model|null
     */
    public static function getInstanciaUsuarioLogado(?User $usuario = null): ?Model
    {
        if (is_null($usuario)) {
            $usuario = auth()->user();
        }

        $instancia = null;
        if ($usuario->role->name == User::ROLE_SINODAL) {
            $instancia = $usuario->sinodal;
        } elseif ($usuario->role->name == User::ROLE_FEDERACAO) {
            $instancia = $usuario->federacao;
        } elseif ($usuario->role->name == User::ROLE_LOCAL) {
            $instancia = $usuario->local;
        }
        return $instancia;
    }

    public static function atualizarPastaGoogleDrive(User $usuario, Request $request): void
    {
        if (! Gate::allows('isAdmin')) {
            return;
        }

        if (! in_array($usuario->role->name, User::ROLES_ARQUIVOS, true)) {
            return;
        }

        if (! $request->has('google_drive_folder')) {
            return;
        }

        $request->validate([
            'google_drive_folder' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            GoogleDriveService::sincronizarPastaUsuario(
                $usuario,
                $request->input('google_drive_folder') ?: null
            );
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile(),
            ]);
            throw new Exception('Não foi possível configurar a pasta do Google Drive para este usuário.');
        }
    }

    public static function atualizarConfiguracaoGmail(User $usuario, Request $request): void
    {
        if (! Gate::allows('isAdmin')) {
            return;
        }

        $roleName = $usuario->role->name;

        if (! in_array($roleName, User::ROLES_GMAIL, true)) {
            if ($usuario->gmail_alias || $usuario->gmail_label) {
                $usuario->update(GmailService::dadosParaGravar($roleName, null, null));
            }

            return;
        }

        if (! $request->has('gmail_alias') && ! $request->has('gmail_label')) {
            return;
        }

        $request->merge([
            'gmail_alias' => trim((string) $request->input('gmail_alias')) ?: null,
            'gmail_label' => trim((string) $request->input('gmail_label')) ?: null,
        ]);

        $request->validate([
            'gmail_alias' => ['nullable', 'email', 'max:255'],
            'gmail_label' => ['nullable', 'string', 'max:100', 'regex:/^[^"\r\n]*$/'],
        ]);

        $usuario->update(GmailService::dadosParaGravar(
            $roleName,
            $request->input('gmail_alias'),
            $request->input('gmail_label')
        ));
    }

}
