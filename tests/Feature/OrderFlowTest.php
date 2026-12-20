<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attrs = []): Product
    {
        return Product::create($attrs + ['name' => 'Test Mug', 'price' => 500, 'old_price' => 800]);
    }

    private function customer(array $over = []): array
    {
        return $over + [
            'customer_name' => 'Rahim',
            'phone' => '01712345678',
            'address' => 'House 1, Road 2, Mirpur, Dhaka',
            'shipping_zone' => 'inside_dhaka',
        ];
    }

    public function test_store_pages_render(): void
    {
        $p = $this->product();
        foreach (['/', '/products', '/hot-deals', '/search?q=mug', '/lp/'.$p->slug, '/cart', '/track-order', '/sitemap.xml'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_hidden_product_is_not_reachable(): void
    {
        $p = $this->product(['is_active' => false]);
        $this->get('/product/'.$p->slug)->assertNotFound();
        $this->get('/lp/'.$p->slug)->assertNotFound();
    }

    public function test_cart_checkout_charges_zone_delivery(): void
    {
        $p = $this->product();
        Setting::setMany(['free_shipping_min' => '5000', 'free_shipping_min_qty' => '0']);
        $this->post("/cart/add/{$p->slug}", ['qty' => 2])->assertRedirect();
        $this->post('/checkout', $this->customer(['shipping_zone' => 'outside_dhaka']))->assertRedirect();

        $order = Order::with('items')->sole();
        $this->assertSame(1000, $order->subtotal);
        $this->assertSame(130, $order->shipping_charge);
        $this->assertSame(1130, $order->total);
        $this->assertSame('store', $order->source);
        $this->assertSame(2, $order->items->first()->quantity);
    }

    public function test_one_item_pays_delivery_two_items_free(): void
    {
        Setting::setMany(['free_shipping_min' => '0', 'free_shipping_min_qty' => '2']);
        $p = $this->product();
        $this->post("/cart/add/{$p->slug}", ['qty' => 1]);
        $this->post('/checkout', $this->customer(['shipping_zone' => 'outside_dhaka']));
        $this->assertSame(130, Order::sole()->shipping_charge);

        Order::query()->delete();
        $this->flushSession();
        $this->post("/cart/add/{$p->slug}", ['qty' => 2]);
        $this->post('/checkout', $this->customer(['shipping_zone' => 'outside_dhaka', 'phone' => '01811111111']));
        $this->assertSame(0, Order::sole()->shipping_charge);
    }

    public function test_free_delivery_over_threshold(): void
    {
        Setting::setMany(['free_shipping_min' => '1000']);
        $p = $this->product();
        $this->post("/cart/add/{$p->slug}", ['qty' => 2]);
        $this->post('/checkout', $this->customer());
        $this->assertSame(0, Order::sole()->shipping_charge);
    }

    public function test_landing_bundle_with_free_delivery(): void
    {
        $p = $this->product();
        $p->offers()->create(['label' => '1 pc', 'quantity' => 1, 'price' => 500]);
        $two = $p->offers()->create(['label' => '2 pcs', 'quantity' => 2, 'price' => 890, 'free_delivery' => true]);
        $p->update(['stock' => 10]);

        $this->post("/lp/{$p->slug}/order", $this->customer(['offer_id' => $two->id, 'qty' => 1, 'shipping_zone' => 'outside_dhaka']))
            ->assertRedirect();

        $order = Order::sole();
        $this->assertSame(890, $order->total);
        $this->assertSame(0, $order->shipping_charge);
        $this->assertSame('landing', $order->source);
        $this->assertSame(8, $p->fresh()->stock, 'a 2-piece bundle takes 2 units of stock');
    }

    public function test_landing_colour_choice_must_match_pieces(): void
    {
        $p = $this->product(['colors' => [['name' => 'পিংক', 'hex' => '#ff7eb6'], ['name' => 'হলুদ', 'hex' => '#ffd43b']]]);
        $three = $p->offers()->create(['label' => '৩ পিস', 'quantity' => 3, 'price' => 1250]);
        $base = $this->customer(['offer_id' => $three->id, 'qty' => 1]);

        // no colours, wrong total, unknown colour: all refused
        $this->post("/lp/{$p->slug}/order", $base)->assertSessionHasErrors('colors');
        $this->post("/lp/{$p->slug}/order", $base + ['colors' => ['পিংক' => 2]])->assertSessionHasErrors('colors');
        $this->post("/lp/{$p->slug}/order", $base + ['colors' => ['পিংক' => 2, 'লাল' => 1]])->assertSessionHasErrors('colors');
        $this->assertSame(0, Order::count());

        // the same colour twice plus another one
        $this->post("/lp/{$p->slug}/order", $base + ['colors' => ['পিংক' => 2, 'হলুদ' => 1]])->assertRedirect();
        $this->assertStringContainsString('কালার: পিংক ×2, হলুদ ×1', Order::sole()->items->first()->name);
    }

    public function test_landing_ignores_offer_from_another_product(): void
    {
        $p = $this->product();
        $p->offers()->create(['label' => '1 pc', 'quantity' => 1, 'price' => 500]);
        $other = $this->product(['name' => 'Other']);
        $cheap = $other->offers()->create(['label' => 'cheap', 'quantity' => 5, 'price' => 1]);

        $this->post("/lp/{$p->slug}/order", $this->customer(['offer_id' => $cheap->id, 'qty' => 1]));
        $this->assertSame(500 + 70, Order::sole()->total);
    }

    public function test_phone_validation_and_normalisation(): void
    {
        $p = $this->product();
        $this->post("/lp/{$p->slug}/order", $this->customer(['phone' => '12345', 'qty' => 1]))
            ->assertSessionHasErrors('phone');
        $this->assertSame(0, Order::count());

        $this->post("/lp/{$p->slug}/order", $this->customer(['phone' => '+880 1712-345678', 'qty' => 1]));
        $this->assertSame('01712345678', Order::sole()->phone);

        $this->assertSame('01712345678', OrderService::normalisePhone('০১৭১২৩৪৫৬৭৮'));
    }

    public function test_double_submit_does_not_create_two_orders(): void
    {
        $p = $this->product();
        $this->post("/lp/{$p->slug}/order", $this->customer(['qty' => 1]));
        $this->post("/lp/{$p->slug}/order", $this->customer(['qty' => 1]));
        $this->assertSame(1, Order::count());
    }

    public function test_thank_you_page_only_for_the_buyer(): void
    {
        $p = $this->product();
        $this->post("/lp/{$p->slug}/order", $this->customer(['qty' => 1]));
        $number = Order::sole()->order_number;

        $this->get("/order/{$number}/thank-you")->assertOk()->assertSee($number);
        $this->flushSession();
        $this->get("/order/{$number}/thank-you")->assertNotFound();
    }

    public function test_tracking_needs_matching_phone(): void
    {
        $p = $this->product();
        $this->post("/lp/{$p->slug}/order", $this->customer(['qty' => 1]));
        $number = Order::sole()->order_number;

        $this->post('/track-order', ['order_number' => $number, 'phone' => '01999999999'])->assertSessionHasErrors('order_number');
        $this->post('/track-order', ['order_number' => $number, 'phone' => '01712345678'])->assertOk()->assertSee('অপেক্ষমাণ');
    }

    public function test_bkash_needs_transaction_id_only_when_enabled(): void
    {
        $p = $this->product();
        Setting::setMany(['enable_bkash' => '0']);
        $this->post("/lp/{$p->slug}/order", $this->customer(['qty' => 1, 'payment_method' => 'bkash']))
            ->assertSessionHasErrors('payment_method');

        Setting::setMany(['enable_bkash' => '1', 'bkash_number' => '01700000000']);
        $this->post("/lp/{$p->slug}/order", $this->customer(['qty' => 1, 'payment_method' => 'bkash']))
            ->assertSessionHasErrors('transaction_id');
        $this->post("/lp/{$p->slug}/order", $this->customer(['qty' => 1, 'payment_method' => 'bkash', 'transaction_id' => 'ABC123']));
        $this->assertSame('ABC123', Order::sole()->transaction_id);
    }

    public function test_old_store_links_redirect(): void
    {
        $p = $this->product();
        $this->get("/public/product/{$p->slug}/375")->assertRedirect("/lp/{$p->slug}")->assertStatus(301);
        $this->get("/product/{$p->slug}")->assertRedirect("/lp/{$p->slug}")->assertStatus(301);
    }

    public function test_admin_requires_login_and_invoices_render(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/invoices?ids=1')->assertRedirect('/admin/login');

        $p = $this->product();
        $this->post("/lp/{$p->slug}/order", $this->customer(['qty' => 1]));
        $this->actingAs(User::factory()->create());
        $this->get('/admin')->assertOk();
        $this->get('/admin/orders')->assertOk();
        $this->get('/admin/products/'.$p->id.'/edit')->assertOk();
        $this->get('/admin/settings')->assertOk();
        $this->get('/admin/invoices?ids='.Order::sole()->id)->assertOk()->assertSee(Order::sole()->order_number);
    }
}
