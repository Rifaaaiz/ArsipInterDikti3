<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PeminjamanDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:approve,reject'],
            'alasan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function isApproved(): bool
    {
        return $this->validated('decision') === 'approve';
    }

    public function rejectionReason(): ?string
    {
        return $this->isApproved() ? null : ($this->validated('alasan') ?: null);
    }
}
