<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFriendRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nick' => ['required_without:code', 'nullable', 'string', 'max:20'],
            'code' => ['nullable', 'string', 'max:20'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nick.required_without' => 'Escribe el nick de tu amigo',
            'nick.max' => 'Un nick tiene como máximo 20 caracteres',
        ];
    }
}
