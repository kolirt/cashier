<?php

declare(strict_types=1);

use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\Promo\Entities\Discount\Discount;
use App\Domain\Promo\Entities\Promocode\Enums\PromocodeType;
use App\Domain\Promo\Entities\Promocode\Promocode;
use App\Domain\Promo\Entities\Promotion\Promotion;
use App\Domain\Promo\Enums\DiscountSource;
use App\Domain\Promo\Enums\ManualDiscountType;
use App\Domain\Promo\Services\Cart\Cart;
use App\Domain\Promo\Services\Cart\CartItem;
use App\Domain\Promo\Services\DiscountCalculator;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\Flag;
use App\Domain\Promo\ValueObjects\GroupKey;
use App\Domain\Promo\ValueObjects\IsActive;
use App\Domain\Promo\ValueObjects\ManualDiscount;
use App\Domain\Promo\ValueObjects\NthNumber;
use App\Domain\Promo\ValueObjects\Percent;
use App\Domain\Promo\ValueObjects\PromocodeCode;
use App\Domain\Promo\ValueObjects\PromotionSchedule;
use App\Domain\Promo\ValueObjects\Quantity;
use App\Domain\Promo\ValueObjects\Reason;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Shared\ValueObjects\TranslatableString;

function promoItem(int $unitPrice, int $quantity = 1, ?CategoryId $category = null, ?ProductId $product = null, ?ProductVariationId $variation = null): CartItem
{
    return new CartItem(
        variationId: $variation ?? ProductVariationId::generate(),
        productId: $product,
        categoryId: $category,
        unitPrice: Cents::fromInt($unitPrice),
        quantity: Quantity::fromInt($quantity),
    );
}

/**
 * @param  list<CategoryId>  $categories
 */
function promoMakePromotion(int $nth, int $percent, array $categories = [], ?PromotionSchedule $schedule = null, ?string $groupKey = null): Promotion
{
    return Promotion::create(
        regionId: RegionId::generate(),
        name: TranslatableString::fromArray(['uk' => 'Акція']),
        nth: NthNumber::fromInt($nth),
        percent: Percent::fromInt($percent),
        categoryIds: $categories,
        schedule: $schedule,
        groupKey: is_null($groupKey) ? null : GroupKey::fromString($groupKey),
        isActive: IsActive::fromBool(true),
    );
}

function promoMakePromocode(
    PromocodeType $type,
    ?int $percent = null,
    ?int $amount = null,
    bool $stackable = false,
    ?int $minOrderAmount = null,
    ?int $maxDiscount = null,
    array $productIds = [],
    array $categoryIds = [],
): Promocode {
    return Promocode::create(
        regionId: RegionId::generate(),
        code: PromocodeCode::fromString('PROMO10'),
        type: $type,
        percent: is_null($percent) ? null : Percent::fromInt($percent),
        amount: is_null($amount) ? null : Cents::fromInt($amount),
        canUsedWithPromotions: Flag::fromBool($stackable),
        isUsedOnce: Flag::fromBool(false),
        isPersonal: Flag::fromBool(false),
        firstOrderOnly: Flag::fromBool(false),
        minOrderAmount: is_null($minOrderAmount) ? null : Cents::fromInt($minOrderAmount),
        maxDiscount: is_null($maxDiscount) ? null : Cents::fromInt($maxDiscount),
        limit: null,
        startedAt: null,
        expiredAt: null,
        productIds: $productIds,
        categoryIds: $categoryIds,
        isActive: IsActive::fromBool(true),
    );
}

function promoNow(): DateTimeImmutable
{
    // Wednesday, 15:00.
    return new DateTimeImmutable('2026-07-01 15:00:00');
}

function promoFullWeekSchedule(string $from, string $to): PromotionSchedule
{
    return PromotionSchedule::fromArray(array_fill_keys(range(1, 7), [['from' => $from, 'to' => $to]]));
}

it('applies Origami 3+1 per category: the cheapest of four pizzas is free', function () {
    $pizza = CategoryId::generate();
    $cheapPizza = ProductVariationId::generate();

    $cart = Cart::fromItems([
        promoItem(20000, 1, $pizza),
        promoItem(15000, 1, $pizza),
        promoItem(12000, 1, $pizza),
        promoItem(10000, 1, $pizza, variation: $cheapPizza),
        promoItem(5000, 1, CategoryId::generate()), // a drink — not a pizza
    ]);

    $result = (new DiscountCalculator)->calculate(
        $cart,
        [promoMakePromotion(nth: 4, percent: 100, categories: [$pizza])],
        [],
        null,
        null,
        promoNow(),
    );

    expect($result->winner)->not->toBeNull()
        ->and($result->winner->source)->toBe(DiscountSource::Promotion)
        ->and($result->winner->total)->toBe(10000)
        ->and($result->totalDiscount)->toBe(10000)
        ->and($result->payable)->toBe($cart->total() - 10000)
        ->and($result->winner->positions)->toHaveCount(1)
        ->and($result->winner->positions[0]->variationId->equals($cheapPizza))->toBeTrue()
        ->and($result->winner->positions[0]->units)->toBe(1)
        ->and($result->winner->positions[0]->amount)->toBe(10000);
});

it('applies Uzetut 4+1 on the whole cart: every fifth item is free', function () {
    $cart = Cart::fromItems([
        promoItem(500),
        promoItem(400),
        promoItem(300),
        promoItem(200),
        promoItem(100),
    ]);

    $result = (new DiscountCalculator)->calculate(
        $cart,
        [promoMakePromotion(nth: 5, percent: 100)],
        [],
        null,
        null,
        promoNow(),
    );

    expect($result->winner->total)->toBe(100)
        ->and($result->totalDiscount)->toBe(100);
});

it('combines the Yakuza grouped promotions into one candidate that beats a standalone one', function () {
    $pizza = CategoryId::generate();
    $rolls = CategoryId::generate();

    $cart = Cart::fromItems([
        promoItem(20000, 4, $pizza),
        promoItem(10000, 6, $rolls),
    ]);

    $grouped = [
        promoMakePromotion(nth: 4, percent: 100, categories: [$pizza], groupKey: 'yakuza'),
        promoMakePromotion(nth: 6, percent: 100, categories: [$rolls], groupKey: 'yakuza'),
    ];
    // A standalone competitor: 10% on every second item across the cart.
    $standalone = promoMakePromotion(nth: 2, percent: 10);

    $result = (new DiscountCalculator)->calculate(
        $cart,
        [...$grouped, $standalone],
        [],
        null,
        null,
        promoNow(),
    );

    // Group: 4th pizza free (20000) + 6th roll free (10000) = 30000.
    // Standalone: units desc [20000 x4, 10000 x6], every 2nd → 2x2000 + 3x1000 = 7000.
    expect($result->winner->source)->toBe(DiscountSource::Promotion)
        ->and($result->winner->sourceId)->toBe('yakuza')
        ->and($result->winner->total)->toBe(30000)
        ->and($result->totalDiscount)->toBe(30000);
});

it('applies happy hours -75% on every third dish inside the 10:00-22:00 schedule', function () {
    $dishes = CategoryId::generate();

    $cart = Cart::fromItems([promoItem(10000, 3, $dishes)]);

    $promotion = promoMakePromotion(
        nth: 3,
        percent: 75,
        categories: [$dishes],
        schedule: promoFullWeekSchedule('10:00', '22:00'),
    );

    $inside = (new DiscountCalculator)->calculate($cart, [$promotion], [], null, null, promoNow());

    expect($inside->winner->total)->toBe(7500)
        ->and($inside->winner->positions[0]->units)->toBe(1);

    $outside = (new DiscountCalculator)->calculate(
        $cart,
        [$promotion],
        [],
        null,
        null,
        new DateTimeImmutable('2026-07-01 23:00:00'),
    );

    expect($outside->winner)->toBeNull()
        ->and($outside->totalDiscount)->toBe(0);
});

it('lets a manual operator discount disable the automatic candidates', function () {
    $cart = Cart::fromItems([
        promoItem(500),
        promoItem(400),
        promoItem(300),
        promoItem(200),
        promoItem(100),
    ]);

    $manual = new ManualDiscount(
        type: ManualDiscountType::Percent,
        percent: Percent::fromInt(10),
        amount: null,
        reason: Reason::fromString('Постійний клієнт'),
        authorId: CrmUserId::generate(),
    );

    $result = (new DiscountCalculator)->calculate(
        $cart,
        [promoMakePromotion(nth: 5, percent: 100)],
        [],
        null,
        $manual,
        promoNow(),
    );

    expect($result->winner->source)->toBe(DiscountSource::Manual)
        ->and($result->winner->total)->toBe(150) // 10% of 1500
        ->and($result->totalDiscount)->toBe(150);
});

it('supports a manual fixed-amount discount capped by the cart total', function () {
    $cart = Cart::fromItems([promoItem(1000)]);

    $manual = new ManualDiscount(
        type: ManualDiscountType::Amount,
        percent: null,
        amount: Cents::fromInt(5000),
        reason: Reason::fromString('Компенсація'),
        authorId: CrmUserId::generate(),
    );

    $result = (new DiscountCalculator)->calculate($cart, [], [], null, $manual, promoNow());

    expect($result->winner->total)->toBe(1000)
        ->and($result->payable)->toBe(0);
});

it('stacks a promocode with the winning promotion only when the flag allows it', function () {
    $cart = Cart::fromItems([
        promoItem(500),
        promoItem(400),
        promoItem(300),
        promoItem(200),
        promoItem(100),
    ]);

    $promotion = promoMakePromotion(nth: 5, percent: 100); // saves 100

    $stackable = promoMakePromocode(PromocodeType::OrderDiscount, percent: 10, stackable: true);

    $stacked = (new DiscountCalculator)->calculate($cart, [$promotion], [], $stackable, null, promoNow());

    expect($stacked->winner->source)->toBe(DiscountSource::Promotion)
        ->and($stacked->promocode)->not->toBeNull()
        ->and($stacked->promocode->total)->toBe(150) // 10% of 1500
        ->and($stacked->totalDiscount)->toBe(250);

    $exclusive = promoMakePromocode(PromocodeType::OrderDiscount, percent: 10, stackable: false);

    $competed = (new DiscountCalculator)->calculate($cart, [$promotion], [], $exclusive, null, promoNow());

    // 150 (promocode) > 100 (promotion) → the promocode wins the competition.
    expect($competed->winner->source)->toBe(DiscountSource::Promocode)
        ->and($competed->promocode)->toBeNull()
        ->and($competed->totalDiscount)->toBe(150);
});

it('keeps the promotion when a non-stackable promocode saves less', function () {
    $cart = Cart::fromItems([
        promoItem(500),
        promoItem(400),
        promoItem(300),
        promoItem(200),
        promoItem(100),
    ]);

    $promotion = promoMakePromotion(nth: 5, percent: 100); // saves 100
    $promocode = promoMakePromocode(PromocodeType::OrderDiscount, amount: 50, stackable: false);

    $result = (new DiscountCalculator)->calculate($cart, [$promotion], [], $promocode, null, promoNow());

    expect($result->winner->source)->toBe(DiscountSource::Promotion)
        ->and($result->totalDiscount)->toBe(100);
});

it('lets the maximum of parallel candidates win and traces its source', function () {
    $cart = Cart::fromItems([
        promoItem(1000),
        promoItem(900),
        promoItem(800),
        promoItem(700),
    ]);

    $small = promoMakePromotion(nth: 4, percent: 50); // 4th unit 700 → 350
    $big = promoMakePromotion(nth: 2, percent: 50);   // units 2 & 4 → 450 + 350 = 800

    $result = (new DiscountCalculator)->calculate($cart, [$small, $big], [], null, null, promoNow());

    expect($result->winner->sourceId)->toBe($big->getId()->getValueAsString())
        ->and($result->winner->total)->toBe(800);
});

it('applies a fixed promotional price inside its date window and caps the discounted units', function () {
    $variation = ProductVariationId::generate();

    $cart = Cart::fromItems([promoItem(15000, 2, variation: $variation)]);

    $discount = Discount::create(
        regionId: RegionId::generate(),
        productVariationId: $variation,
        price: Cents::fromInt(10000),
        startAt: new DateTimeImmutable('2026-07-01 00:00:00'),
        endAt: new DateTimeImmutable('2026-07-02 00:00:00'),
        quantity: Quantity::fromInt(1),
        isActive: IsActive::fromBool(true),
    );

    $inside = (new DiscountCalculator)->calculate($cart, [], [$discount], null, null, promoNow());

    expect($inside->winner->source)->toBe(DiscountSource::FixedPrice)
        ->and($inside->winner->total)->toBe(5000) // one unit only (quantity cap)
        ->and($inside->winner->positions[0]->units)->toBe(1);

    $outside = (new DiscountCalculator)->calculate(
        $cart,
        [],
        [$discount],
        null,
        null,
        new DateTimeImmutable('2026-07-05 12:00:00'),
    );

    expect($outside->winner)->toBeNull();
});

it('lets a fixed price compete with promotions and the maximum win', function () {
    $variation = ProductVariationId::generate();

    $cart = Cart::fromItems([
        promoItem(15000, 2, variation: $variation),
        promoItem(5000, 2),
    ]);

    // Fixed price saves 2 x 5000 = 10000.
    $discount = Discount::create(
        regionId: RegionId::generate(),
        productVariationId: $variation,
        price: Cents::fromInt(10000),
        startAt: null,
        endAt: null,
        quantity: null,
        isActive: IsActive::fromBool(true),
    );

    // Promotion saves the cheapest of four units: 5000 x 50% = 2500.
    $promotion = promoMakePromotion(nth: 4, percent: 50);

    $result = (new DiscountCalculator)->calculate($cart, [$promotion], [$discount], null, null, promoNow());

    expect($result->winner->source)->toBe(DiscountSource::FixedPrice)
        ->and($result->winner->total)->toBe(10000);
});

it('honours the promocode minimum order amount and the discount cap', function () {
    $cart = Cart::fromItems([promoItem(1000)]);

    $belowMinimum = promoMakePromocode(PromocodeType::OrderDiscount, percent: 50, minOrderAmount: 5000);

    $skipped = (new DiscountCalculator)->calculate($cart, [], [], $belowMinimum, null, promoNow());

    expect($skipped->winner)->toBeNull()
        ->and($skipped->totalDiscount)->toBe(0);

    $capped = promoMakePromocode(PromocodeType::OrderDiscount, percent: 50, maxDiscount: 200);

    $result = (new DiscountCalculator)->calculate($cart, [], [], $capped, null, promoNow());

    expect($result->winner->source)->toBe(DiscountSource::Promocode)
        ->and($result->winner->total)->toBe(200); // 500 capped to 200
});

it('scopes a category promocode to matching positions with a per-position trace', function () {
    $sushi = CategoryId::generate();
    $sushiVariation = ProductVariationId::generate();

    $cart = Cart::fromItems([
        promoItem(10000, 2, $sushi, variation: $sushiVariation),
        promoItem(7000, 1, CategoryId::generate()),
    ]);

    $promocode = promoMakePromocode(PromocodeType::CategoryDiscount, percent: 20, categoryIds: [$sushi]);

    $result = (new DiscountCalculator)->calculate($cart, [], [], $promocode, null, promoNow());

    expect($result->winner->source)->toBe(DiscountSource::Promocode)
        ->and($result->winner->total)->toBe(4000) // 20% of 20000
        ->and($result->winner->positions)->toHaveCount(1)
        ->and($result->winner->positions[0]->variationId->equals($sushiVariation))->toBeTrue();
});

it('marks free delivery without touching the cart totals', function () {
    $cart = Cart::fromItems([promoItem(10000)]);

    $promocode = promoMakePromocode(PromocodeType::FreeDelivery);

    $result = (new DiscountCalculator)->calculate($cart, [], [], $promocode, null, promoNow());

    expect($result->freeDelivery)->toBeTrue()
        ->and($result->totalDiscount)->toBe(0)
        ->and($result->payable)->toBe(10000);
});
