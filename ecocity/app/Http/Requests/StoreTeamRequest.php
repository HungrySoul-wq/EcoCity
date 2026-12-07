<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', 'unique:teams,name'],
            'motto' => ['nullable', 'string', 'max:255'],
            'max_members' => ['required', 'integer', 'min:2', 'max:50'],
        ];
    }
}
