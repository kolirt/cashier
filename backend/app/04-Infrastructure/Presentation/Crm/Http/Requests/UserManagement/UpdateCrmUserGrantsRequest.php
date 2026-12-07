<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\UserManagement;

use App\Application\Contexts\Crm\UserManagement\UpdateCrmUserGrants\GrantSpecInput;
use App\Application\Contexts\Crm\UserManagement\UpdateCrmUserGrants\UpdateCrmUserGrantsInput;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateCrmUserGrantsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'grants' => ['present', 'array'],
            'grants.*.section' => ['required', 'string', Rule::in($this->sectionValues())],
            'grants.*.action' => ['required', 'string', Rule::in($this->actionValues())],
            'grants.*.scope' => ['required', 'string', Rule::in(['all', 'shops', 'regions'])],
            'grants.*.ids' => ['sometimes', 'array'],
            'grants.*.ids.*' => ['string', 'ulid'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            foreach ((array) $this->input('grants', []) as $index => $grant) {
                $section = PermissionSection::tryFrom($grant['section'] ?? '');
                $action = PermissionAction::tryFrom($grant['action'] ?? '');
                $scope = $grant['scope'] ?? null;

                if (!is_null($section) && !is_null($action) && !$section->hasAction($action)) {
                    $validator->errors()->add(
                        "grants.{$index}.action",
                        "Action '{$action->getValue()}' is not valid for section '{$section->getValue()}'.",
                    );
                }

                if (in_array($scope, ['shops', 'regions'], true) && empty($grant['ids'])) {
                    $validator->errors()->add(
                        "grants.{$index}.ids",
                        'At least one scope id is required for shops/regions scope.',
                    );
                }
            }
        });
    }

    public function toInput(): UpdateCrmUserGrantsInput
    {
        $grants = array_map(
            fn (array $grant) => new GrantSpecInput(
                section: $grant['section'],
                action: $grant['action'],
                scope: $grant['scope'],
                ids: array_values($grant['ids'] ?? []),
            ),
            $this->validated('grants'),
        );

        return new UpdateCrmUserGrantsInput(
            actingUserId: Ulid::fromBinary($this->user()->getKey())->getValueAsString(),
            userId: (string) $this->route('user'),
            grants: $grants,
        );
    }

    /** @return list<string> */
    private function sectionValues(): array
    {
        return array_map(fn (PermissionSection $section) => $section->getValue(), PermissionSection::cases());
    }

    /** @return list<string> */
    private function actionValues(): array
    {
        return array_map(fn (PermissionAction $action) => $action->getValue(), PermissionAction::cases());
    }
}
