<?php

declare(strict_types=1);

use App\Application\Interfaces\Repositories\Grant\CrmUserGrantRepositoryInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\Grant\Grant;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Domain\UserManagement\Permissions\ScopeType;
use App\Infrastructure\Persistence\Eloquent\Models\CashRegisterModel;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Shared\ValueObjects\Ulid;

function fiscalShop(mixed $test, User $admin, string $domain): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/shops', [
            'name' => 'Shop '.$domain,
            'type' => 'web',
            'domain' => $domain,
            'languages' => ['uk'],
            'auth_methods' => ['phone_otp'],
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function fiscalCreateRegister(mixed $test, User $admin, array $overrides = []): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/cash-registers', [
            'name' => 'Каса 1',
            'checkbox_config' => [
                'login' => 'cashier',
                'password' => 'secret',
                'license_key' => 'LIC-123',
            ],
            ...$overrides,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

it('creates a cash register and never exposes the secrets', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/cash-registers', [
            'name' => 'Головна каса',
            'checkbox_config' => [
                'login' => 'cashier',
                'password' => 'secret',
                'license_key' => 'LIC-123',
            ],
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.name', 'Головна каса')
        ->assertJsonPath('result.checkbox_configured', true)
        ->assertJsonPath('result.has_privat24', false)
        ->assertJsonMissingPath('result.checkbox_config')
        ->assertJsonMissingPath('result.privat24_config');
});

it('keeps the stored checkbox secret when updating without a new one', function () {
    $admin = User::factory()->admin()->create();
    $register = fiscalCreateRegister($this, $admin);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/cash-registers/'.$register, [
            'name' => 'Каса перейменована',
            'is_production' => true,
            'enable_cash' => true,
            'enable_email_notification' => false,
            'enable_sms_notification' => true,
            'shop_id' => null,
            'is_active' => true,
        ])
        ->assertOk()
        ->assertJsonPath('result.name', 'Каса перейменована')
        ->assertJsonPath('result.is_production', true)
        ->assertJsonPath('result.enable_cash', true)
        ->assertJsonPath('result.enable_email_notification', false)
        // Secret was omitted → still configured.
        ->assertJsonPath('result.checkbox_configured', true);

    // Secret really is still present in storage (encrypted).
    $row = CashRegisterModel::query()->find(Ulid::fromString($register)->getValueAsBinary());
    expect($row->checkbox_config['login'])->toBe('cashier');
});

it('toggles and deletes a cash register', function () {
    $admin = User::factory()->admin()->create();
    $register = fiscalCreateRegister($this, $admin);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/cash-registers/'.$register.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/cash-registers/'.$register)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/cash-registers/'.$register)
        ->assertNotFound();
});

it('creates a fiscal condition and rejects a duplicate triple', function () {
    $admin = User::factory()->admin()->create();
    $shop = fiscalShop($this, $admin, 'fiscal.example.com');
    $register = fiscalCreateRegister($this, $admin);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/fiscal-conditions', [
            'shop_id' => $shop,
            'payment_type' => 'cash',
            'frontpad_status' => '3',
            'only_if_need_client' => false,
            'cash_register_id' => $register,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.payment_type', 'cash')
        ->assertJsonPath('result.frontpad_status', '3')
        ->assertJsonPath('result.cash_register_id', $register);

    // Same shop + payment + status → unique violation surfaced as 422.
    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/fiscal-conditions', [
            'shop_id' => $shop,
            'payment_type' => 'cash',
            'frontpad_status' => '3',
            'cash_register_id' => $register,
        ])
        ->assertStatus(422);
});

it('lists and filters fiscal conditions by shop', function () {
    $admin = User::factory()->admin()->create();
    $shopA = fiscalShop($this, $admin, 'a.fiscal.example.com');
    $shopB = fiscalShop($this, $admin, 'b.fiscal.example.com');
    $register = fiscalCreateRegister($this, $admin);

    foreach ([[$shopA, 'cash'], [$shopB, 'card']] as [$shop, $type]) {
        $this->actingAs($admin, 'crm')
            ->postJson('/api/crm/fiscal-conditions', [
                'shop_id' => $shop,
                'payment_type' => $type,
                'frontpad_status' => '3',
                'cash_register_id' => $register,
            ])
            ->assertStatus(201);
    }

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/fiscal-conditions?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.shop_id', $shopA);
});

it('denies a user without a fiscal grant', function () {
    $admin = User::factory()->admin()->create();
    fiscalCreateRegister($this, $admin);

    $user = User::factory()->create();

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/cash-registers')
        ->assertForbidden();
});

it('allows a user with an all-scoped fiscal grant to list registers', function () {
    $admin = User::factory()->admin()->create();
    fiscalCreateRegister($this, $admin);

    $user = User::factory()->create();
    $id = CrmUserId::fromBinary($user->getKey());
    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Fiscal, PermissionAction::View, ScopeType::All, null),
    ]);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/cash-registers')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1);
});
