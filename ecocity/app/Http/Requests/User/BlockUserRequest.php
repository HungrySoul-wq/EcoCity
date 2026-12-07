<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class BlockUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin ?? false;
    }

    public function rules(): array
    {
        return [
            'block_reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }
}
