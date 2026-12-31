<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    /**
     * Chiunque può provare ad accedere: il controllo vero è nel LoginController.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Regole di validazione del login: controllano solo che email e password ci siano e abbiano la forma giusta.
     * Non controllano che la password sia quella giusta: lo fa Auth::attempt nel LoginController.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }
}
