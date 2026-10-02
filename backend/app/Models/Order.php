<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PriceType;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Pedido de um cliente com os produtos solicitados.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $customer_name
 * @property string|null $customer_phone
 * @property string|null $customer_email
 * @property PriceType $price_type
 * @property OrderStatus $status
 * @property Carbon|null $due_date
 * @property string $discount
 * @property string $shipping
 * @property string|null $notes
 * @property Carbon|null $stock_deducted_at
 * @property-read Collection<int, OrderItem> $items
 * @property-read User|null $user
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * user_id e stock_deducted_at são controlados pelo OrderService.
     *
     * @var list<string>
     */
    protected $fillable = [
        'customer_name',
        'customer_phone',
        'customer_email',
        'price_type',
        'status',
        'due_date',
        'discount',
        'shipping',
        'notes',
    ];

    protected $attributes = [
        'status' => 'pending',
        'price_type' => 'retail',
        'discount' => 0,
        'shipping' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_type' => PriceType::class,
            'status' => OrderStatus::class,
            'due_date' => 'date',
            'discount' => 'decimal:2',
            'shipping' => 'decimal:2',
            'stock_deducted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function subtotal(): float
    {
        return round($this->items->sum(fn (OrderItem $item) => $item->total()), 2);
    }

    public function total(): float
    {
        return max(0, round($this->subtotal() - (float) $this->discount + (float) $this->shipping, 2));
    }

    /**
     * Busca por cliente ou número do pedido.
     *
     * @param  Builder<Order>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $number = ltrim($term, '#');
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        $query->where(function (Builder $q) use ($like, $number) {
            $q->where('customer_name', 'ilike', $like)
                ->orWhere('customer_phone', 'ilike', $like);

            if (ctype_digit($number)) {
                $q->orWhere('id', (int) $number);
            }
        });
    }

    /**
     * Aceita um status específico ou o grupo "open" (pendente, em produção, pronto).
     *
     * @param  Builder<Order>  $query
     */
    public function scopeOfStatus(Builder $query, ?string $status): void
    {
        match ($status) {
            null, '', 'all' => null,
            'open' => $query->whereIn('status', array_map(
                fn (OrderStatus $s) => $s->value,
                OrderStatus::open()
            )),
            default => $query->where('status', $status),
        };
    }
}
