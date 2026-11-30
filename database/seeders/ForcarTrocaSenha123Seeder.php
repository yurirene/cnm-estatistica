<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ForcarTrocaSenha123Seeder extends Seeder
{
    /**
     * Marca must_change_password para usuários cuja senha atual é "123".
     *
     * Uso:
     * php artisan db:seed --class=ForcarTrocaSenha123Seeder
     */
    public function run(): void
    {
        $atualizados = 0;
        $verificados = 0;

        User::query()
            ->select(['id', 'password', 'must_change_password'])
            ->orderBy('id')
            ->chunkById(200, function ($usuarios) use (&$atualizados, &$verificados) {
                foreach ($usuarios as $usuario) {
                    $verificados++;

                    if (!Hash::check('123', $usuario->password)) {
                        continue;
                    }

                    if ($usuario->must_change_password) {
                        continue;
                    }

                    $usuario->forceFill([
                        'must_change_password' => true,
                    ])->save();

                    $atualizados++;
                }
            });

        $this->command?->info("Usuários verificados: {$verificados}");
        $this->command?->info("Usuários marcados para trocar senha: {$atualizados}");
    }
}
