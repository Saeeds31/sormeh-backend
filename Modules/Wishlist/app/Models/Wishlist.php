<?php

namespace Modules\Wishlist\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Products\Models\Product;
use Modules\Users\Models\User;

// use Modules\Wishlist\Database\Factories\WishlistFactory;

class Wishlist extends Model
{
    use HasFactory;
    protected $fillable = ['user_id', 'product_id','reminded_at'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeEligibleForReminder($query, int $daysAgo = 30)
    {
        return $query
            ->whereNull('reminded_at')
            ->where('created_at', '<=', now()->subDays($daysAgo))
            ->whereHas('product', function ($q) {
                $q->where('status', 'published')
                    ->whereIn('sales_channel', ['online_only', 'both']);
            })
            // محصول هنوز موجود باشه
            ->whereHas('product', function ($q) {
                $q->where(function ($q2) {
                    $q2->where('stock', '>', 0)
                        ->orWhereHas('variants', fn($q3) => $q3->where('stock', '>', 0));
                });
            })
            // کاربر در این بازه خریدی از این محصول نداشته باشه
            ->whereDoesntHave('user.orders', function ($q) use ($daysAgo) {
                $q->where('created_at', '>=', now()->subDays($daysAgo))
                    ->whereIn('status', ['paid', 'completed', 'shipped', 'delivered'])
                    ->orWhere('payment_status', 'paid')
                    ->whereHas('items', function ($qi) {
                        $qi->whereColumn('order_items.product_id', 'wishlists.product_id');
                    });
            });
    }
}
