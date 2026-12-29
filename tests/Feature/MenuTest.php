<?php
namespace Tests\Feature;
use App\Models\MenuRecord;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class MenuTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow('2026-12-28 12:00:00 America/Caracas');
        $this->seed();
        $settings = MenuRecord::findOrFail('settings');
        $data = $settings->data;
        $data['business']['exchangeRate'] = 40;
        $data['business']['rateDate'] = '2026-12-28';
        $settings->update(['data' => $data]);
    }
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }
    private function order(): array
    {
        return ['items' => [['id' => 'burger', 'quantity' => 2, 'size' => 'Pequeño',
            'sauces' => ['BBQ'], 'extras' => [], 'exclusions' => []]],
            'mode' => 'Delivery', 'payment' => 'Efectivo', 'location' => [8.93, -67.41]];
    }
    public function test_catalog_and_quote(): void
    {
        $this->getJson('/api/catalog')->assertOk()->assertJsonPath('open', true)->assertJsonPath('rateCurrent', true);
        $this->postJson('/api/quote', $this->order())->assertOk()
            ->assertJsonPath('total', 19.5)->assertJsonPath('localTotal', 780)
            ->assertJsonPath('deliveryFee', 1.5);
    }
    public function test_unavailable_product_is_rejected_and_stale_rate_is_disclosed(): void
    {
        $product = MenuRecord::findOrFail('product:burger');
        $product->update(['data' => array_merge($product->data, ['available' => false])]);
        $this->postJson('/api/quote', $this->order())->assertUnprocessable();
        $product->update(['data' => array_merge($product->data, ['available' => true])]);
        $settings = MenuRecord::findOrFail('settings');
        $data = $settings->data;
        $data['business']['rateDate'] = '2026-12-27';
        $settings->update(['data' => $data]);
        $this->postJson('/api/quote', $this->order())->assertOk()->assertJsonPath('localTotal', null);
    }
    public function test_admin_can_view_forms(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin')->assertOk()->assertSee('Resumen del restaurante')
            ->assertSee('data-panel="delivery"', false)->assertSee('La Doble Grill');
    }
    public function test_settings_sections_save_independently(): void
    {
        $user = User::factory()->create();
        $before = MenuRecord::findOrFail('settings')->data;
        $this->actingAs($user)->post('/admin/settings', [
            'section' => 'delivery', 'deliveryFee' => '2.75', 'deliveryZones' => '3 | 2.50',
        ])->assertSessionHasNoErrors();
        $after = MenuRecord::findOrFail('settings')->data;
        $this->assertEquals(2.75, $after['business']['deliveryFee']);
        $this->assertEquals($before['business']['exchangeRate'], $after['business']['exchangeRate']);
        $this->assertEquals([['radius' => 3, 'fee' => 2.5]], $after['deliveryZones']);
    }
    public function test_delivery_zones_and_repeated_options_across_products(): void
    {
        $settings = MenuRecord::findOrFail('settings');
        $data = $settings->data;
        $data['deliveryZones'] = [['radius' => 3, 'fee' => 2.5]];
        $settings->update(['data' => $data]);
        $order = $this->order();
        $order['location'] = $data['business']['coordinates'];
        $order['items'][] = ['id' => 'hotdog', 'quantity' => 1, 'size' => 'Pequeño',
            'sauces' => ['BBQ'], 'extras' => [], 'exclusions' => []];
        $this->postJson('/api/quote', $order)->assertOk()->assertJsonPath('deliveryFee', 2.5);
        $order['location'] = [0, 0];
        $this->postJson('/api/quote', $order)->assertUnprocessable();
    }
    public function test_product_options_are_enforced(): void
    {
        $order = $this->order();
        $order['items'][0]['id'] = 'cola';
        $order['items'][0]['size'] = null;
        $this->postJson('/api/quote', $order)->assertUnprocessable();
        $order['items'][0]['sauces'] = [];
        $this->postJson('/api/quote', $order)->assertOk();
    }
    public function test_renaming_an_option_preserves_assignments(): void
    {
        $user = User::factory()->create();
        $settings = MenuRecord::findOrFail('settings')->data;
        $rows = [];
        foreach (['sizes', 'sauces', 'extras', 'exclusions'] as $group) {
            foreach ($settings[$group] as $option) {
                $name = is_array($option) ? $option['name'] : $option;
                $rows[$group][] = ['original' => $name, 'name' => $name === 'BBQ' ? 'Barbacoa' : $name,
                    'price' => is_array($option) ? $option['price'] : null];
            }
        }
        $this->actingAs($user)->post('/admin/options', ['rows' => $rows])->assertSessionHasNoErrors();
        $burger = MenuRecord::findOrFail('product:burger')->data;
        $cola = MenuRecord::findOrFail('product:cola')->data;
        $this->assertContains('Barbacoa', $burger['optionGroups']['sauces']);
        $this->assertSame([], $cola['optionGroups']['sauces']);
    }
}
