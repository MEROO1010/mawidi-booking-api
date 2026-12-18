<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAppointmentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([
                Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED,
                Appointment::STATUS_COMPLETED, Appointment::STATUS_CANCELLED,
                Appointment::STATUS_NO_SHOW,
            ])],
        ];
    }
}
