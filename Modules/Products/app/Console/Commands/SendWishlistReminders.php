<?php

namespace Modules\Wishlist\Console\Commands;

use App\Services\SmsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Modules\Orders\Models\Order;
use Modules\Wishlist\Models\Wishlist;

class SendWishlistReminders extends Command
{
    protected $signature = 'wishlist:send-reminders {--days=30 : Days after which to remind}';

    protected $description = 'Send reminder SMS to users who added products to wishlist but did not purchase after N days.';

    private int $wishlistsProcessed = 0;

    private int $remindersSent = 0;

    private int $skippedAlreadyBought = 0;

    private int $failedCount = 0;

    public function handle(SmsService $sms): int
    {
        Log::channel('daily')->info(
            'wishlist:send-reminders started'
        );

        try {
            $days = (int) $this->option('days');

            // ── گام ۱: پیدا کردن کاندیدها ──
            $candidates = Wishlist::eligibleForReminder($days)
                ->with([
                    'user:id,full_name,mobile',
                    'product:id,title,slug,status,sales_channel,stock,price,discount_value,discount_type,discount_start_at,discount_end_at',
                ])
                ->get();

            if ($candidates->isEmpty()) {
                $this->info('No wishlist reminder candidates found.');
                Log::channel('daily')->info(
                    'wishlist:send-reminders completed - No candidates.'
                );
                return self::SUCCESS;
            }

            // ── گام ۲: پردازش هر wishlist ──
            foreach ($candidates as $wishlist) {
                $this->processWishlist($wishlist, $sms, $days);
            }

            $this->info(
                "Wishlists processed: {$this->wishlistsProcessed}, " .
                    "Reminders sent: {$this->remindersSent}, " .
                    "Skipped (already bought): {$this->skippedAlreadyBought}, " .
                    "Failed: {$this->failedCount}"
            );

            Log::channel('daily')->info(
                "wishlist:send-reminders completed - " .
                    "Processed: {$this->wishlistsProcessed}, " .
                    "Sent: {$this->remindersSent}, " .
                    "Skipped: {$this->skippedAlreadyBought}, " .
                    "Failed: {$this->failedCount}"
            );

            return self::SUCCESS;
        } catch (\Throwable $e) {
            Log::channel('daily')->error(
                'wishlist:send-reminders failed: ' . $e->getMessage()
            );

            $this->error('Command failed: ' . $e->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * پردازش یک wishlist: بررسی خرید، ارسال پیامک، ست کردن فلگ.
     */
    private function processWishlist(Wishlist $wishlist, SmsService $sms, int $days): void
    {
        $user = $wishlist->user;
        $product = $wishlist->product;

        // ── اعتبارسنجی اولیه ──
        if (!$user || !$user->mobile) {
            return;
        }

        if (!$product || $product->status !== 'published') {
            return;
        }

        if (!in_array($product->sales_channel, ['online_only', 'both'], true)) {
            return;
        }



        // ── بررسی اینکه کاربر این محصول را بعد از افزودن به wishlist نخریده باشد ──
        if ($this->userHasBoughtProductAfter($user->id, $product->id, $wishlist->created_at)) {
            $this->skippedAlreadyBought++;

            // فلگ رو ست می‌کنیم تا دفعه‌ی بعد دوباره بررسی نشه
            $this->markReminded($wishlist);

            Log::channel('daily')->info(
                "Wishlist reminder skipped: user #{$user->id} already bought product #{$product->id}"
            );
            return;
        }

        // ── ارسال پیامک ──
        try {
            $firstName = strtok(trim($user->full_name), ' ');

            $sms->sendToKavenegar(
                "favoritesreminder",
                $user->mobile,
                $firstName,
                [
                    'token20' =>  $product->title,
                ]
            );
        } catch (\Throwable $e) {
            $this->failedCount++;
            Log::channel('daily')->error(
                "Wishlist reminder SMS failed for wishlist #{$wishlist->id} " .
                    "(user #{$user->id}, product #{$product->id}): " . $e->getMessage()
            );
            return; // فلگ ست نمی‌شه که دفعه‌ی بعد دوباره تلاش بشه
        }

        // ── ست کردن فلگ ──
        $this->markReminded($wishlist);

        $this->wishlistsProcessed++;
        $this->remindersSent++;

        Log::channel('daily')->info(
            "Wishlist reminder sent: user #{$user->id} for product #{$product->id} " .
                "({$days} days after wishlist)"
        );
    }

    /**
     * بررسی می‌کند که آیا کاربر این محصول را بعد از زمان مشخص سفارش داده یا نه.
     */
    private function userHasBoughtProductAfter(int $userId, int $productId, $since): bool
    {
        return Order::query()
            ->where('user_id', $userId)
            ->where('created_at', '>=', $since)
            ->where(function ($q) {
                $q->whereIn('status', ['paid', 'completed', 'shipped', 'delivered'])
                    ->orWhere('payment_status', 'paid');
            })
            ->whereHas('items', function ($q) use ($productId) {
                $q->where('product_id', $productId);
            })
            ->exists();
    }

    /**
     * ست کردن reminded_at با query builder (بدون trigger observer).
     */
    private function markReminded(Wishlist $wishlist): void
    {
        Wishlist::where('id', $wishlist->id)->update([
            'reminded_at' => now(),
        ]);
    }
}
