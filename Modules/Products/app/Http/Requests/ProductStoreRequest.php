<?php

namespace Modules\Products\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductStoreRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'title'            => ['required', 'string', 'max:255'],
            'description'      => ['nullable', 'string'],
            'main_image'       => ['nullable', 'file', 'max:1024'], // می‌تونی بعدا image validation بذاری
            'meta_title'       => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'status'           => ['required', 'in:draft,published,unpublished'],
            'sales_channel'           => ['required', 'in:online_only,in_store_only,both'],
            'discount_value' => ['nullable', 'integer', 'min:0', 'required_with:discount_type'],
            'discount_type' => ['nullable', 'in:percent,fixed', 'required_with:discount_value'],
            'discount_start_at'              => ['nullable', 'date'],
            'published_at'              => ['nullable', 'date'],
            'discount_end_at'              => ['nullable', 'date'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'is_rechargeable'       => ['nullable', 'boolean'],
            'is_trend'       => ['nullable', 'boolean'],
            'barcode'          => ['nullable', 'string', 'max:100'],
            'sku'              => ['nullable', 'string', 'max:100'],
            'slug' => [
                'nullable',
                'string',
                'min:3',
                'max:255',
                'regex:/^[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*$/u'
            ],
            'stock'            => ['nullable', 'integer', 'min:0'],
            'price'         => ['nullable', 'integer', 'min:0', 'required_if:price_is_usd,0'],
            'price_is_usd'  => ['nullable', 'boolean'],
            'price_usd'     => ['nullable', 'integer', 'min:0', 'required_if:price_is_usd,1'],
            'video'            => ['nullable', 'file', 'max:4096'],
            'categories' => ['required', 'array'],
            'categories.*' => ['exists:categories,id'],
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }
}
