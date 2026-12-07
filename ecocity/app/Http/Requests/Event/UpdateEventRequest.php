<?php

namespace App\Http\Requests\Event;

use App\Support\DateTimeHelper;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin ?? false;
    }

    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'direction_id' => ['required', 'integer', 'exists:directions,id'],
            'description' => ['required', 'string', 'min:10', 'max:10000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'registration_starts_at' => ['required', 'date'],
            'registration_ends_at' => ['required', 'date', 'after_or_equal:registration_starts_at', 'before_or_equal:starts_at'],
            'location' => ['required', 'string', 'min:5', 'max:255'],
            'max_participants' => ['required', 'integer', 'min:2', 'max:10000'],
            'image' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
                'dimensions:min_width=800,min_height=450',
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $start = DateTimeHelper::fromAlmatyInput($this->input('starts_at'));
            $end = DateTimeHelper::fromAlmatyInput($this->input('ends_at'));
            if ($start && $end) {
                $minutes = $start->diffInMinutes($end, false);
                if ($minutes <= 0 || $minutes > 720) {
                    $validator->errors()->add('ends_at', 'Продолжительность мероприятия должна составлять от 1 минуты до 12 часов.');
                }
            }
        });
    }
}
