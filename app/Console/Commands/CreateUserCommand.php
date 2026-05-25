<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateUserCommand extends Command
{
    protected $signature = 'user:create {email : E-mail do novo usuário} {name : Nome do usuário}';

    protected $description = 'Cria um novo usuário com senha temporária.';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $name  = trim((string) $this->argument('name'));

        $validator = Validator::make(
            ['email' => $email, 'name' => $name],
            [
                'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
                'name'  => ['required', 'string', 'min:1', 'max:120'],
            ],
            [
                'email.required' => 'O e-mail é obrigatório.',
                'email.email'    => 'Informe um e-mail válido.',
                'email.max'      => 'O e-mail deve ter no máximo 190 caracteres.',
                'email.unique'   => 'Este e-mail já está em uso.',
                'name.required'  => 'O nome é obrigatório.',
                'name.max'       => 'O nome deve ter no máximo 120 caracteres.',
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $temporaryPassword = Str::random(12);

        $user = User::create([
            'email'                => $email,
            'name'                 => $name,
            'password'             => $temporaryPassword,
            'must_change_password' => true,
        ]);

        $this->newLine();
        $this->info('Usuário criado:');
        $this->line("  ID: {$user->id}");
        $this->line("  Email: {$user->email}");
        $this->line("  Senha temporária: {$temporaryPassword}");
        $this->line('  Trocar no primeiro login: SIM');
        $this->newLine();
        $this->comment('Compartilhe a senha por canal seguro. Ela não será mostrada novamente.');

        return self::SUCCESS;
    }
}
