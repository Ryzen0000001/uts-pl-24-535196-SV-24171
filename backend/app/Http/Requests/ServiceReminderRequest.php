<?php

namespace App\Http\Requests;

use App\Support\ValidationMessages;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ServiceReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dibatasi middleware auth:sanctum dan kepemilikan dicari di controller
    }

    public function rules(): array
    {
        return [
            'service_log_id' => ['required', 'integer', 'min:1'],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return ValidationMessages::messages();
    }

    public function attributes(): array
    {
        return ValidationMessages::attributes();
    }

    /**
     * Kesalahan input klien dicatat sebagai warning. Hanya nama field yang
     * dicatat, bukan nilainya, supaya data pribadi tidak masuk log.
     */
    protected function failedValidation(Validator $validator): void
    {
        Log::warning('pengingat.validasi_gagal', [
            'user_id' => $this->user()?->id,
            'aksi' => 'menyimpan pengingat servis',
            'sebab' => 'validasi gagal',
            'field' => array_keys($validator->errors()->toArray()),
        ]);

        throw (new ValidationException($validator))
            ->errorBag($this->errorBag)
            ->redirectTo($this->getRedirectUrl());
    }
}
