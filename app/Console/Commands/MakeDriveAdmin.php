<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('drive:make-admin {email : Correo de la cuenta}')]
#[Description('Permite a una cuenta registrar pagos y suspender cuentas')]
class MakeDriveAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = User::whereRaw('lower(email) = ?', [mb_strtolower($this->argument('email'))])->first();

        if ($user === null) {
            $this->error('No hay ninguna cuenta con ese correo.');

            return self::FAILURE;
        }

        $user->forceFill(['is_admin' => true])->save();
        $this->info("{$user->name} ya es administrador.");

        return self::SUCCESS;
    }
}
