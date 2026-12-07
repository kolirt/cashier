<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Ordering\Entities\Order\Enums\DeliveryType;
use App\Domain\Ordering\Entities\Order\Enums\OrderStatus;
use App\Domain\Ordering\Entities\Order\Enums\PaymentStatus;
use App\Domain\Ordering\Entities\Order\Order;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderAddress;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderCustomer;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderDelivery;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderGeo;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderId;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderPayment;
use App\Domain\Ordering\Entities\Order\ValueObjects\OrderTotals;
use App\Domain\Ordering\ValueObjects\Cents;
use App\Domain\Promo\Enums\ManualDiscountType;
use App\Domain\Promo\ValueObjects\Cents as PromoCents;
use App\Domain\Promo\ValueObjects\ManualDiscount;
use App\Domain\Promo\ValueObjects\Percent;
use App\Domain\Promo\ValueObjects\Reason;
use App\Domain\ShopManagement\Entities\Kitchen\ValueObjects\KitchenId;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\PaymentMethodId;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Domain\ShopManagement\Entities\Zone\ValueObjects\ZoneId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use App\Shared\ValueObjects\Ulid;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderModel extends ModelWithUlid
{
    protected $table = 'orders';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'shop_id',
        'region_id',
        'zone_id',
        'kitchen_id',
        'client_id',
        'customer_phone',
        'customer_first_name',
        'customer_email',
        'lat',
        'lng',
        'city_id',
        'street',
        'house',
        'flat',
        'porch',
        'code',
        'floor',
        'comment',
        'delivery_type',
        'delivery_date',
        'delivery_time',
        'payment_method_id',
        'payment_code',
        'payment_name',
        'status',
        'payment_status',
        'payment_response',
        'frontpad_id',
        'frontpad_number',
        'frontpad_data',
        'frontpad_sending',
        'frontpad_sending_at',
        'last_frontpad_code',
        'subtotal',
        'discount',
        'delivery_price',
        'certificate_amount',
        'bonus_amount',
        'total',
        'need_receipt',
        'auto_confirm',
        'person_count',
        'aggregator_service_lines',
        'manual_discount_type',
        'manual_discount_percent',
        'manual_discount_amount',
        'manual_discount_reason',
        'manual_discount_author_id',
    ];

    protected $casts = [
        'lat' => 'float',
        'lng' => 'float',
        'delivery_type' => DeliveryType::class,
        'delivery_date' => 'immutable_date',
        'status' => OrderStatus::class,
        'payment_status' => PaymentStatus::class,
        'payment_response' => 'array',
        'frontpad_data' => 'array',
        'frontpad_sending' => 'boolean',
        'frontpad_sending_at' => 'immutable_datetime',
        'subtotal' => 'integer',
        'discount' => 'integer',
        'delivery_price' => 'integer',
        'certificate_amount' => 'integer',
        'bonus_amount' => 'integer',
        'total' => 'integer',
        'need_receipt' => 'boolean',
        'auto_confirm' => 'boolean',
        'person_count' => 'integer',
        'aggregator_service_lines' => 'array',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(OrderProductModel::class, 'order_id');
    }

    public function toEntity(): Order
    {
        return new Order(
            id: OrderId::fromBinary($this->id),
            shopId: ShopId::fromBinary($this->shop_id),
            regionId: RegionId::fromBinary($this->region_id),
            zoneId: is_null($this->zone_id) ? null : ZoneId::fromBinary($this->zone_id),
            kitchenId: is_null($this->kitchen_id) ? null : KitchenId::fromBinary($this->kitchen_id),
            clientId: is_null($this->client_id) ? null : ClientId::fromBinary($this->client_id),
            customer: new OrderCustomer(
                phone: $this->customer_phone,
                firstName: $this->customer_first_name,
                email: $this->customer_email,
            ),
            geo: new OrderGeo(
                lat: is_null($this->lat) ? null : (float) $this->lat,
                lng: is_null($this->lng) ? null : (float) $this->lng,
            ),
            address: new OrderAddress(
                cityId: is_null($this->city_id) ? null : Ulid::fromBinary($this->city_id)->getValueAsString(),
                street: $this->street,
                house: $this->house,
                flat: $this->flat,
                porch: $this->porch,
                code: $this->code,
                floor: $this->floor,
                comment: $this->comment,
            ),
            delivery: new OrderDelivery(
                type: $this->delivery_type,
                date: $this->delivery_date?->format('Y-m-d'),
                time: $this->delivery_time,
            ),
            payment: new OrderPayment(
                methodId: PaymentMethodId::fromBinary($this->payment_method_id),
                code: $this->payment_code,
                name: $this->payment_name,
            ),
            totals: new OrderTotals(
                subtotal: Cents::fromInt($this->subtotal),
                discount: Cents::fromInt($this->discount),
                deliveryPrice: Cents::fromInt($this->delivery_price),
                certificateAmount: Cents::fromInt($this->certificate_amount),
                bonusAmount: Cents::fromInt($this->bonus_amount),
                total: Cents::fromInt($this->total),
            ),
            status: $this->status,
            paymentStatus: $this->payment_status,
            paymentResponse: $this->payment_response,
            needReceipt: (bool) $this->need_receipt,
            autoConfirm: (bool) $this->auto_confirm,
            personCount: (int) $this->person_count,
            products: $this->products->map(fn (OrderProductModel $product) => $product->toEntity())->all(),
            aggregatorServiceLines: $this->aggregator_service_lines,
            frontpadId: $this->frontpad_id,
            frontpadNumber: $this->frontpad_number,
            frontpadData: $this->frontpad_data,
            frontpadSending: (bool) $this->frontpad_sending,
            frontpadSendingAt: is_null($this->frontpad_sending_at)
                ? null
                : DateTimeImmutable::createFromInterface($this->frontpad_sending_at),
            lastFrontpadCode: $this->last_frontpad_code,
            manualDiscount: $this->toManualDiscount(),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }

    private function toManualDiscount(): ?ManualDiscount
    {
        if (is_null($this->manual_discount_type) || is_null($this->manual_discount_author_id)) {
            return null;
        }

        return new ManualDiscount(
            type: ManualDiscountType::from($this->manual_discount_type),
            percent: is_null($this->manual_discount_percent) ? null : Percent::fromInt((int) $this->manual_discount_percent),
            amount: is_null($this->manual_discount_amount) ? null : PromoCents::fromInt((int) $this->manual_discount_amount),
            reason: Reason::fromString((string) $this->manual_discount_reason),
            authorId: CrmUserId::fromBinary($this->manual_discount_author_id),
        );
    }
}
