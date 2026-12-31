<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Trasforma un utente nel JSON che riceve il frontend.
 *
 * Il modello User contiene anche la password (con l'hash) e altri campi interni. Qui li lascio fuori:
 * il JSON contiene solo ciò che serve al frontend, così nessun dato sensibile esce per sbaglio.
 *
 * @mixin User
 */
final class UserResource extends JsonResource
{
    /**
     * Sceglie quali campi dell'utente finiscono nella risposta: id, nome ed email, e nient'altro.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Solo questi tre campi escono dall'API. Se aggiungo un campo al modello, non compare da solo: va scritto qui.
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
        ];
    }
}
