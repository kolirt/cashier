<?php

declare(strict_types=1);

use App\Application\Interfaces\Repositories\Grant\CrmUserGrantRepositoryInterface;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\Grant\Grant;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Domain\UserManagement\Permissions\ScopeType;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Shared\ValueObjects\Ulid;

function certificateApiCreateShop(mixed $test, User $admin, string $domain): string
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

function certificateApiCreateRegion(mixed $test, User $admin, string $shopId, array $name): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', [
            'shop_id' => $shopId,
            'name' => $name,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function certificateApiCreateCertificate(mixed $test, User $admin, string $regionId, array $overrides = []): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/certificates', [
            'region_id' => $regionId,
            'nominal' => 1000,
            ...$overrides,
        ])
        ->assertStatus(201)
        ->json('result.id');
}

function certificateGrantRegionScoped(User $user, string $regionId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Promo, $action, ScopeType::Region, Ulid::fromString($regionId)),
    ]);
}

it('creates a certificate with an explicit code where balance equals nominal and status is active', function () {
    $admin = User::factory()->admin()->create();
    $shop = certificateApiCreateShop($this, $admin, 'certificate.example.com');
    $region = certificateApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $certificateId = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/certificates', [
            'region_id' => $region,
            'code' => 'GIFT2026',
            'nominal' => 1500,
            'expires_at' => '2026-12-31T00:00:00+00:00',
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.region_id', $region)
        ->assertJsonPath('result.code', 'GIFT2026')
        ->assertJsonPath('result.nominal', 1500)
        ->assertJsonPath('result.balance', 1500)
        ->assertJsonPath('result.status', 'active')
        ->assertJsonPath('result.is_active', true)
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/certificates/'.$certificateId)
        ->assertOk()
        ->assertJsonPath('result.code', 'GIFT2026')
        ->assertJsonPath('result.balance', 1500);
});

it('creates a certificate without a code, auto-generating a sixteen character code', function () {
    $admin = User::factory()->admin()->create();
    $shop = certificateApiCreateShop($this, $admin, 'certificate.example.com');
    $region = certificateApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $code = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/certificates', [
            'region_id' => $region,
            'nominal' => 1000,
        ])
        ->assertStatus(201)
        ->json('result.code');

    expect($code)->toBeString();
    expect(mb_strlen($code))->toBe(16);
});

it('rejects a certificate with a duplicate code in the same region', function () {
    $admin = User::factory()->admin()->create();
    $shop = certificateApiCreateShop($this, $admin, 'certificate.example.com');
    $region = certificateApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    certificateApiCreateCertificate($this, $admin, $region, ['code' => 'DUPLICATE']);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/certificates', [
            'region_id' => $region,
            'code' => 'DUPLICATE',
            'nominal' => 1000,
        ])
        ->assertStatus(422);
});

it('lists certificates filtered by region, shop, search and active status', function () {
    $admin = User::factory()->admin()->create();
    $shopA = certificateApiCreateShop($this, $admin, 'a.certificate.example.com');
    $shopB = certificateApiCreateShop($this, $admin, 'b.certificate.example.com');
    $regionA = certificateApiCreateRegion($this, $admin, $shopA, ['uk' => 'A']);
    $regionB = certificateApiCreateRegion($this, $admin, $shopB, ['uk' => 'B']);
    $certificateA = certificateApiCreateCertificate($this, $admin, $regionA, ['code' => 'ALPHA123']);
    certificateApiCreateCertificate($this, $admin, $regionB, ['code' => 'BETA456']);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/certificates?region_id='.$regionA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $certificateA);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/certificates?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $certificateA);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/certificates?search=ALPHA')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $certificateA);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/certificates?region_id='.$regionA.'&is_active=1')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $certificateA);
});

it('updates a certificate code and expiration date', function () {
    $admin = User::factory()->admin()->create();
    $shop = certificateApiCreateShop($this, $admin, 'certificate.example.com');
    $region = certificateApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $certificate = certificateApiCreateCertificate($this, $admin, $region, ['code' => 'OLDCODE']);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/certificates/'.$certificate, [
            'code' => 'NEWCODE',
            'expires_at' => '2027-01-01T00:00:00+00:00',
        ])
        ->assertOk()
        ->assertJsonPath('result.code', 'NEWCODE');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/certificates/'.$certificate)
        ->assertOk()
        ->assertJsonPath('result.code', 'NEWCODE');
});

it('toggles a certificate active status back and forth', function () {
    $admin = User::factory()->admin()->create();
    $shop = certificateApiCreateShop($this, $admin, 'certificate.example.com');
    $region = certificateApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $certificate = certificateApiCreateCertificate($this, $admin, $region);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/certificates/'.$certificate.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.status', 'disabled')
        ->assertJsonPath('result.is_active', false);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/certificates/'.$certificate.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.status', 'active')
        ->assertJsonPath('result.is_active', true);
});

it('deletes a certificate', function () {
    $admin = User::factory()->admin()->create();
    $shop = certificateApiCreateShop($this, $admin, 'certificate.example.com');
    $region = certificateApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $certificate = certificateApiCreateCertificate($this, $admin, $region);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/certificates/'.$certificate)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/certificates/'.$certificate)
        ->assertNotFound();
});

it('cascades certificate deletion when the region is deleted', function () {
    $admin = User::factory()->admin()->create();
    $shop = certificateApiCreateShop($this, $admin, 'certificate.example.com');
    $region = certificateApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    certificateApiCreateCertificate($this, $admin, $region);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/regions/'.$region)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/certificates')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 0);
});

it('honours a region-scoped grant for a non-admin listing certificates', function () {
    $admin = User::factory()->admin()->create();
    $shop = certificateApiCreateShop($this, $admin, 'certificate.example.com');
    $regionA = certificateApiCreateRegion($this, $admin, $shop, ['uk' => 'A']);
    $regionB = certificateApiCreateRegion($this, $admin, $shop, ['uk' => 'B']);
    $certificateA = certificateApiCreateCertificate($this, $admin, $regionA);
    certificateApiCreateCertificate($this, $admin, $regionB);

    $user = User::factory()->create();
    certificateGrantRegionScoped($user, $regionA, PermissionAction::View);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/certificates/'.$certificateA)
        ->assertOk()
        ->assertJsonPath('result.id', $certificateA);

    $this->actingAs($user, 'crm')
        ->getJson('/api/crm/certificates')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $certificateA);
});

it('issues a certificate bound to a client and unbinds it later', function () {
    $admin = User::factory()->admin()->create();
    $shop = certificateApiCreateShop($this, $admin, 'cert-client.example.com');
    $region = certificateApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);

    $clientId = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/clients', [
            'shop_id' => $shop,
            'phone' => '+380670000001',
        ])
        ->assertStatus(201)
        ->json('result.id');

    $certificate = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/certificates', [
            'region_id' => $region,
            'nominal' => 50000,
            'client_id' => $clientId,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.client_id', $clientId)
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/certificates/'.$certificate)
        ->assertOk()
        ->assertJsonPath('result.client_id', $clientId);

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/certificates/'.$certificate, [
            'client_id' => null,
        ])
        ->assertOk()
        ->assertJsonPath('result.client_id', null);
});

it('rejects binding a certificate to a client of another shop', function () {
    $admin = User::factory()->admin()->create();
    $shopA = certificateApiCreateShop($this, $admin, 'cert-a.example.com');
    $shopB = certificateApiCreateShop($this, $admin, 'cert-b.example.com');
    $regionA = certificateApiCreateRegion($this, $admin, $shopA, ['uk' => 'A']);

    $foreignClient = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/clients', ['shop_id' => $shopB, 'phone' => '+380670009999'])
        ->assertStatus(201)
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/certificates', [
            'region_id' => $regionA,
            'nominal' => 1000,
            'client_id' => $foreignClient,
        ])
        ->assertStatus(422);
});

it('issues a bearer certificate without a client by default', function () {
    $admin = User::factory()->admin()->create();
    $shop = certificateApiCreateShop($this, $admin, 'cert-bearer.example.com');
    $region = certificateApiCreateRegion($this, $admin, $shop, ['uk' => 'Центр']);
    $certificate = certificateApiCreateCertificate($this, $admin, $region);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/certificates/'.$certificate)
        ->assertOk()
        ->assertJsonPath('result.client_id', null);
});
