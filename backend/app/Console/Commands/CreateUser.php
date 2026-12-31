<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('user:create {email : Email of the user} {name : Name of the user}')]
#[Description('Create a user who can log in, asking for the password')]
final class CreateUser extends Command
{
    /**
     * La password non è mai un argomento né un'opzione: si chiede con un prompt che non la mostra.
     */
    public function handle(): int
    {
        // Prima email e nome: se sono sbagliati non serve chiedere la password.
        $validator = Validator::make([
            'email' => $this->argument('email'),
            'name' => $this->argument('name'),
        ], [
            'email' => ['required', 'email', 'unique:users,email'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return $this->reportErrors($validator);
        }

        $data = $validator->validated();

        $password = $this->secret('Password');
        $confirmation = $this->secret('Repeat the password');

        $validator = Validator::make([
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        if ($validator->fails()) {
            return $this->reportErrors($validator);
        }

        // La password si salva con l'hash: lo fa il modello User (cast 'hashed').
        User::create([
            'email' => $data['email'],
            'name' => $data['name'],
            'password' => $validator->validated()['password'],
        ]);

        $this->info('User created.');

        return 0;
    }

    /**
     * Scrive gli errori di validazione e restituisce il codice di uscita 1.
     */
    private function reportErrors(ValidatorContract $validator): int
    {
        foreach ($validator->errors()->all() as $message) {
            $this->error($message);
        }

        return 1;
    }
}
