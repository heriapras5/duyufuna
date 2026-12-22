<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Service;
use App\Models\ServiceItem;
use App\Models\Traffic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrafficContextTest extends TestCase
{
    use RefreshDatabase;

    private function seedHotel(): array
    {
        $category = Category::create([
            'name' => 'Hotel',
            'slug' => 'hotel',
            'is_catalog' => true,
            'page_type' => 'catalog',
            'group_label' => 'Kota',
            'item_label' => 'Hotel',
        ]);

        $service = Service::create([
            'category_id' => $category->id,
            'title' => 'Mekkah',
            'slug' => 'mekkah',
            'status' => true,
        ]);

        $item = ServiceItem::create([
            'service_id' => $service->id,
            'title' => 'Swissotel Al Maqam',
            'slug' => 'swissotel-al-maqam',
            'status' => true,
            'sort' => 1,
        ]);

        return [$category, $service, $item];
    }

    public function test_detail_page_logs_specific_menu_and_service_context(): void
    {
        [, , $item] = $this->seedHotel();

        $this->get('/detail/' . $item->slug)->assertOk();

        $traffic = Traffic::where('route_name', 'detail.show')->firstOrFail();

        $this->assertSame('Hotel', $traffic->menu);
        $this->assertSame('Hotel', $traffic->category);
        $this->assertSame('Mekkah', $traffic->service);
        $this->assertSame('Swissotel Al Maqam', $traffic->item);
        $this->assertSame('Hotel · Mekkah · Swissotel Al Maqam', $traffic->contextLabel());
    }

    public function test_admin_traffic_and_leads_show_specific_context(): void
    {
        $this->seedHotel();

        Traffic::create([
            'route_name' => 'detail.show',
            'menu' => 'Hotel',
            'category' => 'Hotel',
            'service' => 'Mekkah',
            'item' => 'Swissotel Al Maqam',
            'url' => 'http://localhost/detail/swissotel-al-maqam',
            'device' => 'Desktop',
            'is_lead' => false,
        ]);

        Traffic::create([
            'route_name' => 'customer.store',
            'menu' => 'Hotel',
            'category' => 'Hotel',
            'service' => 'Mekkah',
            'item' => 'Swissotel Al Maqam',
            'url' => 'http://localhost/customer',
            'nama' => 'Budi',
            'no_hp' => '08123456789',
            'device' => 'Desktop',
            'is_lead' => true,
            'status' => 'baru',
        ]);

        Customer::create([
            'nama' => 'Budi',
            'no_hp' => '08123456789',
            'status' => 'baru',
            'sumber' => 'Hotel',
            'layanan' => 'Mekkah',
            'item' => 'Swissotel Al Maqam',
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.traffics.index'))
            ->assertOk()
            ->assertSee('Hotel · Mekkah · Swissotel Al Maqam');

        $this->actingAs($admin)
            ->get(route('admin.traffics.index', ['type' => 'leads']))
            ->assertOk()
            ->assertSee('Hotel · Mekkah · Swissotel Al Maqam');

        $this->actingAs($admin)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Hotel · Mekkah · Swissotel Al Maqam');

        $this->actingAs($admin)
            ->get(route('admin.customers.show', Customer::firstOrFail()))
            ->assertOk()
            ->assertSee('Swissotel Al Maqam')
            ->assertSee('Mekkah');
    }
}
