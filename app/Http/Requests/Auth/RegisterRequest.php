<?php

namespace App\Http\Requests\Auth;

use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function validated($key = null, $default = null)
    {
        $validated = parent::validated();
        
        $validated['name'] = \App\Actions\SanitizeInput::execute($validated['name']);
        $validated['slug'] = Str::slug($validated['name']);
        
        return $validated;
    }
}