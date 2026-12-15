<?php

namespace App\Http\Requests;

use App\Models\Catalog;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $phone = preg_replace('/[\s()-]/', '', (string) $this->input('phone'));
        $this->merge(['phone' => preg_replace('/^(?:\+?92|0)?(3\d{9})$/D', '+92$1', $phone), 'email' => strtolower((string) $this->email)]);
    }

    public function rules(): array
    {
        return ['name' => 'required|string|max:80', 'email' => 'required|email|max:180|unique:users', 'phone' => ['required', 'regex:/^\+923\d{9}$/D', 'unique:users'], 'password' => 'required|string|min:10|max:72|confirmed', 'terms' => 'accepted', 'ref' => Catalog::rules()['referrals'] ? 'nullable|string|max:64' : 'exclude'];
    }
}
