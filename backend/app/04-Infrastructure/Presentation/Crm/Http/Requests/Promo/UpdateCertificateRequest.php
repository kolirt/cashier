<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Promo;

use App\Application\Contexts\Crm\Promo\UpdateCertificate\UpdateCertificateInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateCertificateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'code' => ['sometimes', 'string', 'max:64'],
            // Optional personal binding to a client (null unbinds). Existence
            // validation is a stage-9 TODO — Clients do not exist yet.
            'client_id' => ['sometimes', 'nullable', 'ulid'],
            'expires_at' => ['sometimes', 'nullable', 'date'],
        ];
    }

    public function toInput(): UpdateCertificateInput
    {
        return new UpdateCertificateInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            id: $this->route('certificate'),
            hasCode: $this->has('code'),
            code: $this->has('code') ? $this->validated('code') : null,
            hasClientId: $this->has('client_id'),
            clientId: $this->has('client_id') ? $this->validated('client_id') : null,
            hasExpiresAt: $this->has('expires_at'),
            expiresAt: $this->has('expires_at') ? $this->validated('expires_at') : null,
        );
    }
}
