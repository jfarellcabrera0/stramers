<?php

namespace App\Actions\Fortify;

use App\Enums\CoinReason;
use App\Models\User;
use App\Rules\NickConflict;
use App\Rules\ValidNick;
use App\Services\StarterKit;
use App\Services\Wallet;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'nick' => ['required', new ValidNick],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => $this->passwordRules(),
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
        ])->validate();

        // GAP-031: si otro registro gana la carrera, el índice único responde y se muestra el mismo error.
        try {
            return DB::transaction(function () use ($input) {
                $user = User::create([
                    'name' => $input['name'],
                    'nick' => $input['nick'],
                    'email' => $input['email'],
                    'password' => Hash::make($input['password']),
                ]);

                // El saldo inicial se abona con Wallet para que quede registrado (CAP04-F02-AC03).
                app(Wallet::class)->credit($user, config('stramers.starting_coins'), CoinReason::StartingBalance);

                // El kit inicial se entrega en la misma transacción: si falla, no se crea el jugador.
                app(StarterKit::class)->grant($user);

                return $user;
            });
        } catch (UniqueConstraintViolationException $e) {
            NickConflict::convert($e);
        }
    }
}
