<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Policies\InvitationPolicy;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Invitar a un amigo por su nick (ruta; errores sin filtración según GAP-040). No acepta nada del cuerpo: el remitente es siempre quien tiene la sesión.
 * Cualquier motivo de rechazo se devuelve como error `invitation`; un nick inexistente da el mismo mensaje que un
 * jugador que no es amigo.
 */
class InviteFriendRequest extends FormRequest
{
    private ?User $target = null;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $nick = (string) $this->route('nick');
            $this->target = User::whereRaw('lower(nick) = ?', [mb_strtolower($nick)])->first();

            if ($this->target === null) {
                $validator->errors()->add('invitation', InvitationPolicy::NOT_FRIEND);

                return;
            }

            $response = Gate::forUser($this->user())->inspect('invite-friend', $this->target);

            if ($response->denied()) {
                $validator->errors()->add('invitation', $response->message());
            }
        });
    }

    /** El amigo invitado; solo existe tras validar. */
    public function target(): User
    {
        return $this->target;
    }
}
