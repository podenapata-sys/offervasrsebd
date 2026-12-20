<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductOffer;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderService
{
    /** Colour names a product comes in, in order. */
    public static function colorNames(Product $product): array
    {
        return collect($product->colors ?? [])->pluck('name')->filter()->values()->all();
    }

    /**
     * Turn the buyer's colour choice ({name: count}) into text such as "পিংক ×2, হলুদ ×1".
     * Returns '' when no choice was sent, null when the choice does not fit the product or the number of pieces.
     */
    public static function colorText(Product $product, mixed $colors, int $pieces): ?string
    {
        if (blank($colors)) {
            return '';
        }
        $allowed = self::colorNames($product);
        if (! is_array($colors) || ! $allowed) {
            return null;
        }
        $parts = [];
        $sum = 0;
        foreach ($colors as $name => $count) {
            if (! in_array($name, $allowed, true) || ! is_numeric($count) || (int) $count != $count || $count < 0) {
                return null;
            }
            if ($count > 0) {
                $parts[] = $name.' ×'.(int) $count;
                $sum += (int) $count;
            }
        }

        return $sum === $pieces ? implode(', ', $parts) : null;
    }

    /** Build a priced line. qty = how many times the product (or bundle) is bought. */
    public static function line(Product $product, ?ProductOffer $offer, int $qty, string $colorText = ''): array
    {
        $unit = $offer ? $offer->price : $product->price;
        $name = $offer ? $product->name.' ('.$offer->label.')' : $product->name;
        if ($colorText !== '') {
            $name .= ' – কালার: '.$colorText;
        }

        return [
            'product' => $product,
            'offer' => $offer,
            'name' => $name,
            'image' => $product->image_url,
            'qty' => $qty,
            'unit_price' => $unit,
            'old_price' => $offer ? $offer->old_price : $product->old_price,
            'line_total' => $unit * $qty,
            'pieces' => ($offer ? max(1, (int) $offer->quantity) : 1) * $qty,
            'free_delivery' => (bool) ($offer ? $offer->free_delivery : $product->free_delivery),
        ];
    }

    public static function shippingFor(Collection $lines, string $zone): int
    {
        if ($lines->isEmpty()) {
            return 0;
        }
        $subtotal = $lines->sum('line_total');
        $freeMin = (int) Setting::get('free_shipping_min', 0);
        $freeQty = (int) Setting::get('free_shipping_min_qty', 0);
        if ($lines->contains('free_delivery', true) || ($freeMin > 0 && $subtotal >= $freeMin)
            || ($freeQty > 0 && $lines->sum('pieces') >= $freeQty)) {
            return 0;
        }

        return (int) Setting::get($zone === 'inside_dhaka' ? 'shipping_inside_dhaka' : 'shipping_outside_dhaka', 0);
    }

    public static function totals(Collection $lines, string $zone): array
    {
        $subtotal = (int) $lines->sum('line_total');
        $shipping = self::shippingFor($lines, $zone);

        return ['subtotal' => $subtotal, 'shipping' => $shipping, 'total' => $subtotal + $shipping];
    }

    /**
     * @param  Collection  $lines  lines from self::line()
     * @param  array  $customer  customer_name, phone, address, shipping_zone, payment_method, transaction_id, customer_note
     */
    public static function place(Collection $lines, array $customer, string $source = 'store'): Order
    {
        $order = DB::transaction(function () use ($lines, $customer, $source) {
            $t = self::totals($lines, $customer['shipping_zone']);

            $order = Order::create([
                'customer_name' => $customer['customer_name'],
                'phone' => $customer['phone'],
                'address' => $customer['address'],
                'shipping_zone' => $customer['shipping_zone'],
                'payment_method' => $customer['payment_method'] ?? 'cod',
                'transaction_id' => $customer['transaction_id'] ?? null,
                'customer_note' => $customer['customer_note'] ?? null,
                'subtotal' => $t['subtotal'],
                'shipping_charge' => $t['shipping'],
                'total' => $t['total'],
                'source' => $source,
                'ip_address' => request()->ip(),
            ]);

            foreach ($lines as $l) {
                $units = $l['qty'] * ($l['offer']?->quantity ?? 1);
                $order->items()->create([
                    'product_id' => $l['product']->id,
                    'product_offer_id' => $l['offer']?->id,
                    'name' => $l['name'],
                    'image' => $l['product']->image,
                    'quantity' => $l['qty'],
                    'unit_price' => $l['unit_price'],
                    'line_total' => $l['line_total'],
                ]);
                if ($l['product']->stock !== null) {
                    Product::whereKey($l['product']->id)->decrement('stock', $units);
                }
            }

            return $order;
        });

        self::notify($order);

        return $order;
    }

    /** Optional email alert for each new order (Settings → Tracking & alerts). Never blocks checkout. */
    private static function notify(Order $order): void
    {
        $to = Setting::get('order_notify_email');
        if (! $to) {
            return;
        }
        try {
            $order->load('items');
            $body = "New order {$order->order_number}\n{$order->customer_name} – {$order->phone}\n{$order->address}\n\n"
                .$order->items->map(fn ($i) => "• {$i->name} × {$i->quantity} = ৳{$i->line_total}")->join("\n")
                ."\n\nDelivery: ৳{$order->shipping_charge}\nTotal: ৳{$order->total}\n\n".url('/admin/orders/'.$order->id);
            Mail::raw($body, fn ($m) => $m->to($to)->subject("New order {$order->order_number} – ৳{$order->total}"));
        } catch (\Throwable $e) {
            Log::warning('Order email failed: '.$e->getMessage());
        }
    }

    /** Normalise Bangladeshi mobile numbers to 11 digits, e.g. 01632932249. */
    public static function normalisePhone(string $phone): string
    {
        $bn = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        $phone = str_replace($bn, range(0, 9), $phone);
        $digits = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '88')) {
            $digits = substr($digits, 2);
        }

        return $digits;
    }
}
