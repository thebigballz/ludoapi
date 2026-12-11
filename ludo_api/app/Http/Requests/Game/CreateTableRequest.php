<?php

namespace App\Http\Requests\Game;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CreateTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'stake_amount' => [
                'required',
                'numeric',
                'min:' . config('ludo.min_stake'),
                'max:' . config('ludo.max_stake'),
            ],
            'min_players' => [
                'sometimes',
                'integer',
                'min:2',
                'max:4',
            ],
            'max_players' => [
                'sometimes',
                'integer',
                'min:2',
                'max:4',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $minPlayers = (int) ($this->input('min_players') ?? config('ludo.min_players', 2));
                $maxPlayers = (int) ($this->input('max_players') ?? config('ludo.max_players', 4));

                if ($minPlayers > $maxPlayers) {
                    $validator->errors()->add(
                        'min_players',
                        'Minimum players cannot exceed maximum players.'
                    );
                }
            },
        ];
    }
}
