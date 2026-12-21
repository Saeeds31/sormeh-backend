<?php

namespace Modules\Payment\Services;

use Modules\Settings\Models\Setting;

class PaymentGatewayDiscountService
{
    /**
     * کلید تنظیمات درصد تخفیف درگاه نقدی
     */
    public const SETTING_DISCOUNT_PERCENT = 'cash_gateway_discount_percent';

    /**
     * درصد پیش‌فرض (اگر کلید تنظیمات وجود نداشت)
     */
    public const DEFAULT_PERCENT = 18;

    /**
     * لیست درگاه‌های نقدی (دستی - اینجا کم و زیاد کنید)
     *
     * @var array<string>
     */
    protected array $cashGateways = [
        'zarinpal',
        'zibal',
        'parsian',
        'card_transfer'
    ];

    /**
     * گرفتن درصد تخفیف از تنظیمات
     * - اگر کلید نبود → پیش‌فرض ۱۸
     * - اگر صفر بود → بدون تخفیف
     * - اگر بیشتر از صفر بود → همون درصد
     */
    public function getDiscountPercent(): float
    {
        $value = Setting::where('key', self::SETTING_DISCOUNT_PERCENT)->value('value');

        if ($value === null || !is_numeric($value)) {
            return self::DEFAULT_PERCENT;
        }

        return (float) $value;
    }

    /**
     * آیا درگاه مورد نظر نقدی است؟
     */
    public function isCashGateway(?string $gateway): bool
    {
        if (empty($gateway)) {
            return false;
        }

        return in_array($gateway, $this->cashGateways, true);
    }

    /**
     * محاسبه مبلغ تخفیف برای یک درگاه و مبلغ قابل پرداخت
     *
     * @param  string|null  $gateway  نام درگاه (مثلاً zarinpal)
     * @param  int  $payableAmount  مبلغ قابل پرداخت (بعد از تخفیف‌های قبلی)
     * @return int  مبلغ تخفیف (0 اگر درگاه نقدی نبود یا درصد صفر بود)
     */
    public function calculateDiscount(?string $gateway, int $payableAmount): int
    {
        if (!$this->isCashGateway($gateway)) {
            return 0;
        }

        $percent = $this->getDiscountPercent();

        if ($percent <= 0 || $payableAmount <= 0) {
            return 0;
        }

        return (int) floor($payableAmount * $percent / 100);
    }
}
