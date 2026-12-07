<?php

declare(strict_types=1);

use App\Application\Interfaces\Repositories\Grant\CrmUserGrantRepositoryInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\Grant\Grant;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Domain\UserManagement\Permissions\ScopeType;
use App\Infrastructure\Persistence\Eloquent\Models\PaymentMethodModel;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Shared\ValueObjects\Ulid;
use Illuminate\Support\Facades\DB;

function paymentMethodApiCreateShop(mixed $test, User $admin, string $domain): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/shops', [
            'name' => 'Shop '.$domain,
            'type' => 'web',
            'domain' => $domain,
            'languages' => ['uk', 'en'],
            'auth_methods' => ['phone_otp'],
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function paymentMethodApiCreateRegion(mixed $test, User $admin, string $shopId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function paymentMethodApiCreateCash(mixed $test, User $admin, string $regionId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/payment-methods', [
            'region_id' => $regionId,
            'name' => $name,
            'type' => 'cash',
            'checkbox_payment_type' => 'CASH',
            'sort_order' => 5,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function paymentMethodGrantRegionScoped(User $user, string $regionId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::PaymentMethods, $action, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('creates a wayforpay payment method and never exposes the merchant secret', function () {
    $admin = User::factory()->admin()->create();
    $shop = paymentMethodApiCreateShop($this, $admin, 'pm.example.com');
    $region = paymentMethodApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $secret = 'pm-super-secret-key';

    $response = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/payment-methods', [
            'region_id' => $region,
            'name' => ['uk' => 'WayForPay', 'en' => 'WayForPay'],
            'type' => 'wayforpay',
            'checkbox_payment_type' => 'CASHLESS',
            'wayforpay_config' => [
                'merchant_account' => 'pm.example.com',
                'merchant_secret' => $secret,
            ],
            'sort_order' => 1,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.region_id', $region)
        ->assertJsonPath('result.type', 'wayforpay')
        ->assertJsonPath('result.checkbox_payment_type', 'CASHLESS')
        ->assertJsonPath('result.wayforpay_config.merchant_account', 'pm.example.com')
        ->assertJsonPath('result.wayforpay_config.is_configured', true)
        ->assertJsonPath('result.id', fn ($id) => is_string($id) && strlen($id) === 26);

    // The secret is write-only: neither the key nor the value may appear
    // anywhere in the response body.
    expect($response->getContent())->not->toContain('merchant_secret')
        ->and($response->getContent())->not->toContain($secret);

    // The secret is encrypted at rest: the raw column holds ciphertext, not
    // the plaintext secret or readable JSON.
    $raw = DB::table('payment_methods')
        ->where('id', Ulid::fromString($response->json('result.id'))->getValueAsBinary())
        ->value('wayforpay_config');

    expect($raw)->not->toBeNull()
        ->and($raw)->not->toContain($secret)
        ->and($raw)->not->toContain('merchant_secret');
});

it('creates a cash payment method with a null wayforpay config', function () {
    $admin = User::factory()->admin()->create();
    $shop = paymentMethodApiCreateShop($this, $admin, 'pm.example.com');
    $region = paymentMethodApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/payment-methods', [
            'region_id' => $region,
            'name' => ['uk' => 'Готівка', 'en' => 'Cash'],
            'type' => 'cash',
            'checkbox_payment_type' => 'CASH',
            'sort_order' => 3,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.name.uk', 'Готівка')
        ->assertJsonPath('result.type', 'cash')
        ->assertJsonPath('result.wayforpay_config', null)
        ->assertJsonPath('result.sort_order', 3);
});

it('rejects a wayforpay payment method without merchant credentials', function () {
    $admin = User::factory()->admin()->create();
    $shop = paymentMethodApiCreateShop($this, $admin, 'pm.example.com');
    $region = paymentMethodApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/payment-methods', [
            'region_id' => $region,
            'name' => ['uk' => 'WayForPay'],
            'type' => 'wayforpay',
            'checkbox_payment_type' => 'CASHLESS',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['wayforpay_config.merchant_account', 'wayforpay_config.merchant_secret']);
});

it('lists payment methods filtered by region', function () {
    $admin = User::factory()->admin()->create();
    $shop = paymentMethodApiCreateShop($this, $admin, 'pm.example.com');
    $regionA = paymentMethodApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = paymentMethodApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    paymentMethodApiCreateCash($this, $admin, $regionA, ['uk' => 'A-1']);
    paymentMethodApiCreateCash($this, $admin, $regionA, ['uk' => 'A-2']);
    paymentMethodApiCreateCash($this, $admin, $regionB, ['uk' => 'B-1']);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/payment-methods?region_id='.$regionA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 2);
});

it('updates and toggles a payment method', function () {
    $admin = User::factory()->admin()->create();
    $shop = paymentMethodApiCreateShop($this, $admin, 'pm.example.com');
    $region = paymentMethodApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $paymentMethod = paymentMethodApiCreateCash($this, $admin, $region, ['uk' => 'Старе']);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/payment-methods/'.$paymentMethod, [
            'name' => ['uk' => 'Нове', 'en' => 'New'],
            'type' => 'wayforpay',
            'checkbox_payment_type' => 'CASHLESS',
            'wayforpay_config' => [
                'merchant_account' => 'pm.example.com',
                'merchant_secret' => 'rotated-secret',
            ],
            'sort_order' => 9,
        ])
        ->assertOk()
        ->assertJsonPath('result.name.uk', 'Нове')
        ->assertJsonPath('result.type', 'wayforpay')
        ->assertJsonPath('result.wayforpay_config.merchant_account', 'pm.example.com')
        ->assertJsonPath('result.wayforpay_config.is_configured', true)
        ->assertJsonPath('result.sort_order', 9);

    // The rotated secret must be encrypted at rest after the update path too.
    $raw = DB::table('payment_methods')
        ->where('id', Ulid::fromString($paymentMethod)->getValueAsBinary())
        ->value('wayforpay_config');

    expect($raw)->not->toBeNull()
        ->and($raw)->not->toContain('rotated-secret');

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/payment-methods/'.$paymentMethod.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);
});

it('keeps the stored merchant secret when an update omits it', function () {
    $admin = User::factory()->admin()->create();
    $shop = paymentMethodApiCreateShop($this, $admin, 'pm.example.com');
    $region = paymentMethodApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $paymentMethod = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/payment-methods', [
            'region_id' => $region,
            'name' => ['uk' => 'WayForPay'],
            'type' => 'wayforpay',
            'checkbox_payment_type' => 'CASHLESS',
            'wayforpay_config' => [
                'merchant_account' => 'pm.example.com',
                'merchant_secret' => 'original-secret',
            ],
        ])
        ->assertStatus(201)
        ->json('result.id');

    // Секрет не передається — акаунт оновлюється, секрет зберігається.
    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/payment-methods/'.$paymentMethod, [
            'name' => ['uk' => 'WayForPay'],
            'type' => 'wayforpay',
            'checkbox_payment_type' => 'CASHLESS',
            'wayforpay_config' => [
                'merchant_account' => 'new-account.example.com',
            ],
        ])
        ->assertOk()
        ->assertJsonPath('result.wayforpay_config.merchant_account', 'new-account.example.com')
        ->assertJsonPath('result.wayforpay_config.is_configured', true);

    $model = PaymentMethodModel::query()
        ->whereKey(Ulid::fromString($paymentMethod)->getValueAsBinary())
        ->firstOrFail();

    expect($model->wayforpay_config['merchant_secret'])->toBe('original-secret')
        ->and($model->wayforpay_config['merchant_account'])->toBe('new-account.example.com');
});

it('rejects a transition to wayforpay without a merchant secret', function () {
    $admin = User::factory()->admin()->create();
    $shop = paymentMethodApiCreateShop($this, $admin, 'pm.example.com');
    $region = paymentMethodApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $paymentMethod = paymentMethodApiCreateCash($this, $admin, $region, ['uk' => 'Готівка']);

    $response = $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/payment-methods/'.$paymentMethod, [
            'name' => ['uk' => 'WayForPay'],
            'type' => 'wayforpay',
            'checkbox_payment_type' => 'CASHLESS',
            'wayforpay_config' => [
                'merchant_account' => 'pm.example.com',
            ],
        ])
        ->assertStatus(422);

    expect(array_key_exists('wayforpay_config.merchant_secret', $response->json('errors')))->toBeTrue();
});

it('honours a region-scoped grant for a non-admin listing payment methods', function () {
    $admin = User::factory()->admin()->create();
    $shop = paymentMethodApiCreateShop($this, $admin, 'pm.example.com');
    $regionA = paymentMethodApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = paymentMethodApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $paymentMethodA = paymentMethodApiCreateCash($this, $admin, $regionA, ['uk' => 'A-1']);
    paymentMethodApiCreateCash($this, $admin, $regionB, ['uk' => 'B-1']);

    $user = User::factory()->create();
    paymentMethodGrantRegionScoped($user, $regionA, PermissionAction::View);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/payment-methods/'.$paymentMethodA)
        ->assertOk()
        ->assertJsonPath('result.id', $paymentMethodA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/payment-methods')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $paymentMethodA);
});
