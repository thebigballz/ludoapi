<?php

namespace App\Http\Requests\Wallet;

use Illuminate\Foundation\Http\FormRequest;

class WithdrawalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge([
                'phone' => $this->normalizePhone($this->input('phone')),
            ]);
        }
    }

    private function normalizePhone(?string $phone): ?string
    {
        if (! $phone) return null;
        $digits = preg_replace('/[^\d]/', '', $phone);
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return '254' . substr($digits, 1);
        }
        if ((str_starts_with($digits, '7') || str_starts_with($digits, '1')) && strlen($digits) === 9) {
            return '254' . $digits;
        }
        return $digits;
    }

    public function rules(): array
    {
        return [
            'phone'  => ['required', 'string', 'regex:/^254[17][0-9]{8}$/'],
            'amount' => [
                'required',
                'numeric',
                'min:10',
                'max:' . config('ludo.max_daily_withdrawal'),
            ],
        ];
    }
}
