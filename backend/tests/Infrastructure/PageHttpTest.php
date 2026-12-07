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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function pageApiCreateShop(mixed $test, User $admin, string $domain): string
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

function pageGrantShopScoped(User $user, string $shopId, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Content, $action, ScopeType::Shop, Ulid::fromString($shopId)),
    ]);
}

function pageGrantRegionScoped(User $user, PermissionAction $action): void
{
    $id = CrmUserId::fromBinary($user->getKey());

    app(CrmUserGrantRepositoryInterface::class)->replaceForUser($id, [
        Grant::create($id, PermissionSection::Content, $action, ScopeType::Region, Ulid::generate()),
    ]);
}

function pageApiFirstPageId(mixed $test, User $admin, string $shopId): string
{
    return $test->actingAs($admin, 'crm')
        ->getJson('/api/crm/pages?shop_id='.$shopId)
        ->assertOk()
        ->json('result.items.0.id');
}

it('syncs the home system page with its banner and benefits blocks, idempotently', function () {
    $admin = User::factory()->admin()->create();
    $shop = pageApiCreateShop($this, $admin, 'sync.example.com');

    $this->artisan('content:sync-pages')->assertExitCode(0);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/pages?shop_id='.$shop)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1);

    $pageId = pageApiFirstPageId($this, $admin, $shop);

    $show = $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/pages/'.$pageId)
        ->assertOk()
        ->json('result');

    expect($show['type'])->toBe('system')
        ->and($show['key'])->toBe('home')
        ->and($show['additions'])->toHaveCount(2);

    expect(array_column($show['additions'], 'key'))->toContain('banner', 'benefits');

    // Running the sync again must not create duplicate pages or blocks.
    $this->artisan('content:sync-pages')->assertExitCode(0);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/pages?shop_id='.$shop)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1);

    $showAgain = $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/pages/'.$pageId)
        ->assertOk()
        ->json('result');

    expect($showAgain['additions'])->toHaveCount(2);
});

it('keeps edited block data across a re-run of the sync', function () {
    $admin = User::factory()->admin()->create();
    $shop = pageApiCreateShop($this, $admin, 'resync.example.com');

    $this->artisan('content:sync-pages')->assertExitCode(0);

    $pageId = pageApiFirstPageId($this, $admin, $shop);
    $show = $this->actingAs($admin, 'crm')->getJson('/api/crm/pages/'.$pageId)->json('result');
    $benefits = collect($show['additions'])->firstWhere('key', 'benefits');

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/pages/'.$pageId, [
            'additions' => [
                ['id' => $benefits['id'], 'object_data' => [
                    'heading' => ['uk' => 'Змінено вручну'],
                    'is_visible' => false,
                ]],
            ],
        ])
        ->assertOk();

    $this->artisan('content:sync-pages')->assertExitCode(0);

    $showAfter = $this->actingAs($admin, 'crm')->getJson('/api/crm/pages/'.$pageId)->json('result');
    $benefitsAfter = collect($showAfter['additions'])->firstWhere('key', 'benefits');

    expect($benefitsAfter['object_data']['heading']['uk'])->toBe('Змінено вручну')
        ->and($benefitsAfter['object_data']['is_visible'])->toBeFalse();
});

it('lists pages filtered by shop and search, and show exposes translatable flags', function () {
    $admin = User::factory()->admin()->create();
    $shopA = pageApiCreateShop($this, $admin, 'a.example.com');
    $shopB = pageApiCreateShop($this, $admin, 'b.example.com');

    $this->artisan('content:sync-pages')->assertExitCode(0);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/pages?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/pages?search=home')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 2);

    $pageId = pageApiFirstPageId($this, $admin, $shopA);

    $show = $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/pages/'.$pageId)
        ->assertOk()
        ->json('result');

    $benefits = collect($show['additions'])->firstWhere('key', 'benefits');

    expect($benefits['object_structure']['heading']['translatable'])->toBeTrue()
        ->and($benefits['object_structure']['is_visible']['translatable'])->toBeFalse();

    unset($shopB);
});

it('validates and round-trips the benefits object_data', function () {
    $admin = User::factory()->admin()->create();
    $shop = pageApiCreateShop($this, $admin, 'benefits.example.com');
    $this->artisan('content:sync-pages')->assertExitCode(0);

    $pageId = pageApiFirstPageId($this, $admin, $shop);
    $show = $this->actingAs($admin, 'crm')->getJson('/api/crm/pages/'.$pageId)->json('result');
    $benefits = collect($show['additions'])->firstWhere('key', 'benefits');

    $updated = $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/pages/'.$pageId, [
            'additions' => [
                ['id' => $benefits['id'], 'object_data' => [
                    'heading' => ['uk' => 'Чому саме ми', 'en' => 'Why us'],
                    'text' => null,
                    'is_visible' => '1',
                ]],
            ],
        ])
        ->assertOk()
        ->json('result');

    $updatedBenefits = collect($updated['additions'])->firstWhere('key', 'benefits');

    expect($updatedBenefits['object_data']['heading']['uk'])->toBe('Чому саме ми')
        ->and($updatedBenefits['object_data']['heading']['en'])->toBe('Why us')
        ->and($updatedBenefits['object_data']['is_visible'])->toBeTrue();

    // A translatable field sent as a raw string instead of a locale map → 422.
    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/pages/'.$pageId, [
            'additions' => [
                ['id' => $benefits['id'], 'object_data' => [
                    'heading' => 'not a locale map',
                    'is_visible' => true,
                ]],
            ],
        ])
        ->assertStatus(422);

    // A key that does not exist on the block's schema → 422.
    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/pages/'.$pageId, [
            'additions' => [
                ['id' => $benefits['id'], 'object_data' => [
                    'heading' => ['uk' => 'X'],
                    'is_visible' => true,
                    'unknown_field' => 'x',
                ]],
            ],
        ])
        ->assertStatus(422);
});

it('validates array_data items for the banner block and casts booleans regardless of wire type', function () {
    $admin = User::factory()->admin()->create();
    $shop = pageApiCreateShop($this, $admin, 'banner.example.com');
    $this->artisan('content:sync-pages')->assertExitCode(0);

    $pageId = pageApiFirstPageId($this, $admin, $shop);
    $show = $this->actingAs($admin, 'crm')->getJson('/api/crm/pages/'.$pageId)->json('result');
    $banner = collect($show['additions'])->firstWhere('key', 'banner');

    $updated = $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/pages/'.$pageId, [
            'additions' => [
                ['id' => $banner['id'], 'array_data' => [
                    ['url' => ['uk' => '/promo'], 'image' => null],
                ]],
            ],
        ])
        ->assertOk()
        ->json('result');

    $bannerAfter = collect($updated['additions'])->firstWhere('key', 'banner');

    expect($bannerAfter['array_data'])->toHaveCount(1)
        ->and($bannerAfter['array_data'][0]['url']['uk'])->toBe('/promo');

    // Missing the required `url` field on an array item → 422.
    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/pages/'.$pageId, [
            'additions' => [
                ['id' => $banner['id'], 'array_data' => [
                    ['image' => null],
                ]],
            ],
        ])
        ->assertStatus(422);
});

it('creates and deletes a custom page, rejecting a duplicate key and a system-page deletion', function () {
    $admin = User::factory()->admin()->create();
    $shop = pageApiCreateShop($this, $admin, 'custom.example.com');
    $this->artisan('content:sync-pages')->assertExitCode(0);

    $customId = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/pages', [
            'shop_id' => $shop,
            'key' => 'about',
            'title' => ['uk' => 'Про нас'],
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.type', 'custom')
        ->assertJsonPath('result.key', 'about')
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/pages', [
            'shop_id' => $shop,
            'key' => 'about',
            'title' => ['uk' => 'Дублікат'],
        ])
        ->assertStatus(422);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/pages/'.$customId)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/pages/'.$customId)
        ->assertStatus(404);

    $homeId = pageApiFirstPageId($this, $admin, $shop);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/pages/'.$homeId)
        ->assertStatus(400);
});

it('honours a shop-scoped grant and rejects a region-scoped grant for the content section', function () {
    $admin = User::factory()->admin()->create();
    $shopA = pageApiCreateShop($this, $admin, 'grant-a.example.com');
    pageApiCreateShop($this, $admin, 'grant-b.example.com');

    $this->artisan('content:sync-pages')->assertExitCode(0);

    $pageA = pageApiFirstPageId($this, $admin, $shopA);

    $shopUser = User::factory()->create();
    pageGrantShopScoped($shopUser, $shopA, PermissionAction::View);

    $this->actingAs($shopUser, 'crm')
        ->getJson('/api/crm/pages/'.$pageA)
        ->assertOk()
        ->assertJsonPath('result.id', $pageA);

    $this->actingAs($shopUser, 'crm')
        ->getJson('/api/crm/pages')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $pageA);

    $regionUser = User::factory()->create();
    pageGrantRegionScoped($regionUser, PermissionAction::View);

    $this->actingAs($regionUser, 'crm')
        ->getJson('/api/crm/pages/'.$pageA)
        ->assertStatus(403);

    $this->actingAs($regionUser, 'crm')
        ->getJson('/api/crm/pages')
        ->assertStatus(403);
});

it('uploads a file for a block and lets array_data reference it, rejecting a foreign uuid', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $shop = pageApiCreateShop($this, $admin, 'file.example.com');
    $this->artisan('content:sync-pages')->assertExitCode(0);

    $pageId = pageApiFirstPageId($this, $admin, $shop);
    $show = $this->actingAs($admin, 'crm')->getJson('/api/crm/pages/'.$pageId)->json('result');
    $banner = collect($show['additions'])->firstWhere('key', 'banner');

    $upload = $this->actingAs($admin, 'crm')
        ->post('/api/crm/pages/'.$pageId.'/additions/'.$banner['id'].'/files', [
            'file' => UploadedFile::fake()->image('banner.png'),
        ], ['Accept' => 'application/json'])
        ->assertStatus(201)
        ->json('result');

    expect($upload['uuid'])->toBeString();
    expect($upload['url'])->toContain('.png');

    $updated = $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/pages/'.$pageId, [
            'additions' => [
                ['id' => $banner['id'], 'array_data' => [
                    ['url' => ['uk' => '/promo'], 'image' => $upload['uuid']],
                ]],
            ],
        ])
        ->assertOk()
        ->json('result');

    $bannerAfter = collect($updated['additions'])->firstWhere('key', 'banner');

    expect($bannerAfter['array_data'][0]['image'])->toBe($upload['uuid'])
        ->and($bannerAfter['files'])->toHaveCount(1);

    // Referencing a uuid that was never uploaded for this block → 422.
    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/pages/'.$pageId, [
            'additions' => [
                ['id' => $banner['id'], 'array_data' => [
                    ['url' => ['uk' => '/promo'], 'image' => (string) Str::uuid()],
                ]],
            ],
        ])
        ->assertStatus(422);
});
