<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEcoEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOrganizer() ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'in:cleanup,planting,recycling,education'],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:10'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'max_participants' => ['required', 'integer', 'min:1', 'max:5000'],
            'eco_points_reward' => ['required', 'integer', 'min:10', 'max:1000'],
        ];
    }
}
