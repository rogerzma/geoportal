<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CrearRoot extends Command
{
    protected $signature = 'geoportal:crear-root';

    protected $description = 'Crea un superusuario (root) desde el servidor';

    public function handle(): int
    {
        $datos = [
            'name' => $this->ask('Nombre'),
            'email' => $this->ask('Correo'),
            'password' => $this->secret('Contraseña (mínimo 12 caracteres)'),
            'password_confirmation' => $this->secret('Confirmar contraseña'),
        ];

        $validador = Validator::make($datos, [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:12|confirmed',
        ]);

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        // El modelo User cifra la contraseña (cast "hashed").
        User::create([
            'name' => $datos['name'],
            'email' => $datos['email'],
            'password' => $datos['password'],
            'tipo_usuario' => 'root',
        ]);

        $this->info('Superusuario creado. Ya puede iniciar sesión en /login.');

        return self::SUCCESS;
    }
}
