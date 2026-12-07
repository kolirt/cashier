<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\Promo;

use App\Application\Contexts\Crm\Promo\CreateCertificate\CreateCertificateInput;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Foundation\Http\FormRequest;

final class StoreCertificateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'region_id' => ['required', 'ulid'],
            // Optional personal binding to a client. Existence validation is
            // a stage-9 TODO — the Clients bounded context does not exist yet.
            'client_id' => ['sometimes', 'nullable', 'ulid'],
            'code' => ['sometimes', 'nullable', 'string', 'max:64'],
            'nominal' => ['required', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
        ];
    }

    public function toInput(): CreateCertificateInput
    {
        return new CreateCertificateInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            regionId: $this->validated('region_id'),
            clientId: $this->has('client_id') ? $this->validated('client_id') : null,
            code: $this->has('code') ? $this->validated('code') : null,
            nominal: (int) $this->validated('nominal'),
            expiresAt: $this->validated('expires_at'),
        );
    }
}
