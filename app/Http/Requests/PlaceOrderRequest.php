<?php

namespace App\Http\Requests;

use App\Models\Order;
use App\Models\Setting;
use App\Services\OrderService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['phone' => OrderService::normalisePhone((string) $this->input('phone'))]);
    }

    public static function paymentMethods(): array
    {
        return array_values(array_filter([
            'cod',
            Setting::get('enable_bkash') === '1' ? 'bkash' : null,
            Setting::get('enable_nagad') === '1' ? 'nagad' : null,
        ]));
    }

    public function rules(): array
    {
        return [
            'customer_name' => 'required|string|max:100',
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/'],
            'address' => 'required|string|min:8|max:500',
            'shipping_zone' => ['required', Rule::in(array_keys(Order::ZONES))],
            'payment_method' => ['nullable', Rule::in(self::paymentMethods())],
            'transaction_id' => 'nullable|required_unless:payment_method,cod,null|string|max:50',
            'customer_note' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required' => 'আপনার নাম লিখুন।',
            'phone.required' => 'মোবাইল নম্বর লিখুন।',
            'phone.regex' => 'সঠিক ১১ সংখ্যার মোবাইল নম্বর লিখুন (যেমন 017XXXXXXXX)।',
            'address.required' => 'সম্পূর্ণ ঠিকানা লিখুন।',
            'address.min' => 'ঠিকানা আরও বিস্তারিত লিখুন (এলাকা, থানা, জেলা)।',
            'shipping_zone.required' => 'ডেলিভারি এলাকা নির্বাচন করুন।',
            'transaction_id.required_unless' => 'পেমেন্টের ট্রানজেকশন আইডি লিখুন।',
        ];
    }

    public function customer(): array
    {
        $d = $this->validated();

        return [
            'customer_name' => $d['customer_name'],
            'phone' => $d['phone'],
            'address' => $d['address'],
            'shipping_zone' => $d['shipping_zone'],
            'payment_method' => $d['payment_method'] ?? 'cod',
            'transaction_id' => $d['transaction_id'] ?? null,
            'customer_note' => $d['customer_note'] ?? null,
        ];
    }

    /** A double-tap on "confirm order" from the same browser should not create two orders. */
    public function recentDuplicate(): ?Order
    {
        $mine = session('placed_orders', []);
        if (! $mine) {
            return null;
        }

        return Order::whereIn('order_number', $mine)
            ->where('phone', $this->input('phone'))
            ->where('created_at', '>=', now()->subMinutes(2))
            ->latest()->first();
    }

    public static function remember(Order $order): void
    {
        session()->push('placed_orders', $order->order_number);
    }
}
