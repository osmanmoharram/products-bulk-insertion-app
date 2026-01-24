<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    
    protected function prepareForValidation()
    {
        $this->merge([
            'slug' => Str::slug($this->input('name')),
        ]);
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

        $slug = Str::slug($validated['name']);

        if (User::where('slug', $slug)->exists()) {
            $slug = Str::slug($validated['name'] . '-' . time());
        }
        
        $validated['name'] = \App\Actions\SanitizeInput::execute($validated['name']);
        $validated['slug'] = $slug;
        
        return $validated;
    }
}