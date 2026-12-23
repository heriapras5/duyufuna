<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Service;
use App\Models\ServiceItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoneyChangerAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_admin' => true]);
    }

    private function seedMoneyChanger(): array
    {
        $category = Category::create([
            'name' => 'Penukaran Uang',
            'slug' => 'penukaran-uang',
            'icon' => '💵',
            'page_type' => 'form',
            'is_catalog' => false,
            'item_label' => 'Layanan Penukaran',
        ]);

        $service = Service::create([
            'category_id' => $category->id,
            'title' => 'Penukaran Riyal',
            'slug' => 'penukaran-riyal',
            'status' => true,
        ]);

        $item = ServiceItem::create([
            'service_id' => $service->id,
            'title' => 'Riyal Cash',
            'slug' => 'riyal-cash',
            'status' => true,
            'sort' => 1,
        ]);

        return [$category, $service, $item];
    }

    public function test_money_changer_admin_hides_add_service_and_item_controls(): void
    {
        $admin = $this->admin();
        [$category, $service] = $this->seedMoneyChanger();

        $this->actingAs($admin)
            ->get(route('admin.categories.show', $category))
            ->assertOk()
            ->assertDontSee(route('admin.services.create', ['category_id' => $category->id]), false)
            ->assertDontSee(route('admin.services.items', $service), false)
            ->assertSee('Penukaran Riyal');

        $this->actingAs($admin)
            ->get(route('admin.services.edit', $service))
            ->assertOk()
            ->assertDontSee(route('admin.services.items', $service), false)
            ->assertDontSee('Pilihan Layanan Penukaran');

        $this->actingAs($admin)
            ->get(route('admin.services.create', ['category_id' => $category->id]))
            ->assertRedirect(route('admin.categories.show', $category))
            ->assertSessionHas('info');

        $this->actingAs($admin)
            ->post(route('admin.services.store'), [
                'category_id' => $category->id,
                'title' => 'Penukaran Dolar',
            ])
            ->assertRedirect(route('admin.categories.show', $category))
            ->assertSessionHas('info');

        $this->assertDatabaseMissing('services', ['title' => 'Penukaran Dolar']);
    }

    public function test_money_changer_item_routes_are_blocked(): void
    {
        $admin = $this->admin();
        [, $service, $item] = $this->seedMoneyChanger();

        $this->actingAs($admin)->get(route('admin.services.items', $service))->assertNotFound();
        $this->actingAs($admin)->get(route('admin.services.items.create', $service))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.services.items.store', $service), ['title' => 'Dolar'])->assertNotFound();
        $this->actingAs($admin)->get(route('admin.services.items.edit', $item))->assertNotFound();
        $this->actingAs($admin)->put(route('admin.services.items.update', $item), ['title' => 'Dolar'])->assertNotFound();
        $this->actingAs($admin)->delete(route('admin.services.items.destroy', $item))->assertNotFound();

        $this->assertDatabaseHas('service_items', ['id' => $item->id, 'title' => 'Riyal Cash']);
    }

    public function test_dashboard_daily_filter_uses_single_date_bucket(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->getJson(route('admin.dashboard.data', ['filter' => 'harian']))
            ->assertOk()
            ->assertJsonPath('filter', 'harian')
            ->assertJsonPath('trendStep', 'day')
            ->assertJsonPath('isSingleDay', true)
            ->assertJsonCount(1, 'leadChartCategories')
            ->assertJsonCount(1, 'leadChartData')
            ->assertJsonCount(1, 'trafficChartData')
            ->assertJsonCount(1, 'visitorChartData');

        $this->assertSame($response->json('fromDateInput'), $response->json('toDateInput'));

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['filter' => 'harian']))
            ->assertOk()
            ->assertSee('id="infoDateSeparator"', false)
            ->assertSee('id="infoToDate"', false);
    }

    public function test_dashboard_single_day_custom_range_is_flagged(): void
    {
        $admin = $this->admin();
        $today = now()->format('Y-m-d');

        $this->actingAs($admin)
            ->getJson(route('admin.dashboard.data', [
                'filter' => 'harian',
                'date_from' => $today,
                'date_to' => $today,
            ]))
            ->assertOk()
            ->assertJsonPath('hasCustomRange', true)
            ->assertJsonPath('isSingleDay', true)
            ->assertJsonCount(1, 'leadChartCategories');

        $this->actingAs($admin)
            ->getJson(route('admin.dashboard.data', [
                'date_from' => now()->subDays(2)->format('Y-m-d'),
                'date_to' => $today,
            ]))
            ->assertOk()
            ->assertJsonPath('isSingleDay', false)
            ->assertJsonCount(3, 'leadChartCategories');
    }
}
