<?php

namespace Modules\Settings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\CacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Modules\Products\Models\Product;
use Modules\Products\Models\ProductVariant;
use Modules\Settings\Http\Requests\SettingStoreRequest;
use Modules\Settings\Http\Requests\SettingUpdateRequest;
use Modules\Settings\Models\Setting;

class SettingsController extends Controller
{
    /**
     * نمایش همه تنظیمات
     */
    public function index()
    {
        $settings = Setting::all();
        return response()->json($settings);
    }

    /**
     * نمایش یک تنظیم
     */
    public function show(Setting $setting)
    {
        return response()->json($setting);
    }

    /**
     * ذخیره یک تنظیم جدید
     */
    public function store(SettingStoreRequest $request)
    {
        $data = $request->validated();
        if ($request->hasFile('value')) {
            $path = $request->file('value')->store('settings', 'public');
            $data['value'] = $path;
        }
        $setting = Setting::create($data);
        return response()->json($setting, 201);
    }
    /**
     * آپدیت یک تنظیم
     */
    public function update(SettingUpdateRequest $request, Setting $setting)
    {
        $data = $request->validated();
        if ($request->hasFile('value')) {
            $path = $request->file('value')->store('settings', 'public');
            $data['value'] = $path;
        }
        $setting->update($data);
        return response()->json($setting);
    }

    /**
     * حذف یک تنظیم
     */
    public function destroy(Setting $setting)
    {
        $setting->delete();

        return response()->json(null, 204);
    }
    public function getGroups()
    {
        $groups = Setting::whereNotNull('group')
            ->distinct()
            ->pluck('group');

        return response()->json($groups);
    }
    /**
     * گرفتن همه تنظیمات یک گروه
     */

    public function getByGroup($group)
    {
        $settings = Setting::where('group', $group)->get();
        return response()->json($settings);
    }

    /**
     * ذخیره یا آپدیت مجموعه تنظیمات یک گروه
     */
    public function saveGroup(Request $request, $group)
    {
        $data = $request->validate([
            'settings' => 'required|array',
            'settings.*.id'    => 'nullable|integer|exists:settings,id',
            'settings.*.key'   => 'required|string|max:255',
            'settings.*.value' => 'nullable',
            'settings.*.type'  => 'required|string|in:string,boolean,number,json,text,image,editor',
        ]);

        // مقدار قبلی نرخ دلار
        $oldRate = Setting::where('key', 'usd_rate')->first()?->value;

        foreach ($data['settings'] as $item) {
            if (!empty($item['id'])) {
                $setting = Setting::find($item['id']);
                $setting->update([
                    'key'   => $item['key'],
                    'value' => $item['value'],
                    'type'  => $item['type'],
                    'group' => $group,
                ]);
            } else {
                Setting::create([
                    'key'   => $item['key'],
                    'value' => $item['value'],
                    'type'  => $item['type'],
                    'group' => $group,
                ]);
            }
        }

        // مقدار جدید نرخ دلار
        $newRate = Setting::where('key', 'usd_rate')->first()?->value;

        // اگه تغییر کرده، محاسبه مجدد
        if ((int) $oldRate !== (int) $newRate) {
            $this->recalculateUsdPrices((int) $newRate);
        }

        return response()->json(['message' => 'Group settings saved successfully']);
    }

    protected function recalculateUsdPrices(int $newRate): void
    {
        $usdProducts = Product::where('price_is_usd', true)->get();
        foreach ($usdProducts as $product) {
            $product->price = (int) round(($product->price_usd ?? 0) * $newRate);
            $product->saveQuietly();
            Cache::forget("product_final_price_{$product->id}");
            CacheService::forget("product_detail_{$product->id}");
        }

        $usdVariants = ProductVariant::where('price_is_usd', true)->get();
        foreach ($usdVariants as $variant) {
            $variant->price = (int) round(($variant->price_usd ?? 0) * $newRate);
            $variant->saveQuietly();
            Cache::forget("variant_final_price_{$variant->id}");
        }

        CacheService::forgetProducts();
    }
}
