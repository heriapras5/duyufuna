<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Service;
use App\Models\ServiceItem;
use App\Models\Traffic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MoneyChangerAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_admin' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createLeadAt(string $createdAt, string $noHp = '08123456789'): Customer
    {
        $customer = Customer::create([
            'nama' => 'Lead ' . $noHp,
            'no_hp' => $noHp,
            'status' => 'baru',
            'sumber' => 'Visa',
        ]);
        $customer->created_at = Carbon::parse($createdAt);
        $customer->save();

        return $customer;
    }

    private function createTrafficLeadAt(string $createdAt, string $ip = '10.0.0.5'): Traffic
    {
        $traffic = Traffic::create([
            'route_name' => 'customer.store',
            'menu' => 'Visa',
            'category' => 'Visa',
            'service' => 'Visa Umroh',
            'item' => 'Visa Umroh Individu',
            'url' => 'https://example.test/customer',
            'ip' => $ip,
            'device' => 'Desktop',
            'is_lead' => true,
            'nama' => 'Budi',
            'no_hp' => '08123456789',
            'status' => 'baru',
        ]);
        $traffic->created_at = Carbon::parse($createdAt);
        $traffic->save();

        return $traffic;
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

    public function test_dashboard_defaults_to_daily_period(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-23 10:00:00'));
        $admin = $this->admin();

        $this->actingAs($admin)
            ->getJson(route('admin.dashboard.data'))
            ->assertOk()
            ->assertJsonPath('filter', 'harian')
            ->assertJsonPath('periodLabel', 'Harian')
            ->assertJsonPath('hasCustomRange', false)
            ->assertJsonPath('fromDateInput', '2026-12-23')
            ->assertJsonPath('toDateInput', '2026-12-23')
            ->assertJsonPath('trendStep', 'day')
            ->assertJsonCount(1, 'leadChartCategories');
    }

    public function test_dashboard_period_ranges_follow_reference_calendar_boundaries(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-23 10:00:00'));
        $admin = $this->admin();

        $this->actingAs($admin)
            ->getJson(route('admin.dashboard.data', ['filter' => 'mingguan']))
            ->assertOk()
            ->assertJsonPath('fromDateInput', '2026-12-21')
            ->assertJsonPath('toDateInput', '2026-12-27')
            ->assertJsonPath('periodLabel', 'Mingguan')
            ->assertJsonPath('trendStep', 'week')
            ->assertJsonCount(1, 'leadChartCategories');

        $this->actingAs($admin)
            ->getJson(route('admin.dashboard.data', ['filter' => 'bulanan']))
            ->assertOk()
            ->assertJsonPath('fromDateInput', '2026-12-01')
            ->assertJsonPath('toDateInput', '2026-12-31')
            ->assertJsonPath('periodLabel', 'Bulanan')
            ->assertJsonPath('trendStep', 'month')
            ->assertJsonCount(1, 'leadChartCategories');

        $this->actingAs($admin)
            ->getJson(route('admin.dashboard.data', ['filter' => 'tahunan']))
            ->assertOk()
            ->assertJsonPath('fromDateInput', '2026-01-01')
            ->assertJsonPath('toDateInput', '2026-12-31')
            ->assertJsonPath('periodLabel', 'Tahunan')
            ->assertJsonPath('trendStep', 'year')
            ->assertJsonCount(1, 'leadChartCategories');
    }

    public function test_dashboard_custom_range_is_not_clamped_and_uses_reference_labels(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-23 10:00:00'));
        $admin = $this->admin();

        $this->actingAs($admin)
            ->getJson(route('admin.dashboard.data', [
                'date_from' => '2026-12-20',
                'date_to' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertJsonPath('hasCustomRange', true)
            ->assertJsonPath('periodLabel', 'Rentang Kustom')
            ->assertJsonPath('fromDateInput', '2026-12-20')
            ->assertJsonPath('toDateInput', '2026-12-31')
            ->assertJsonPath('trendStep', 'day')
            ->assertJsonPath('periodSummaryLabel', '(20 Des 2026 s.d. 31 Des 2026)')
            ->assertJsonCount(12, 'leadChartCategories');

        $this->actingAs($admin)
            ->get(route('admin.dashboard', [
                'date_from' => '2026-12-20',
                'date_to' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertSee('id="infoPeriodLabel">Rentang Kustom</div>', false)
            ->assertSee('value="2026-12-31"', false)
            ->assertDontSee('Periode Ini', false);
    }

    public function test_dashboard_includes_last_day_in_charts_sources_and_previous_window_comparison(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-23 10:00:00'));
        $admin = $this->admin();

        $this->createLeadAt('2026-12-20 12:00:00', '081200000001');
        $this->createLeadAt('2026-12-21 12:00:00', '081200000002');
        $this->createLeadAt('2026-12-22 12:00:00', '081200000003');
        $this->createLeadAt('2026-12-23 15:30:00', '081200000004');
        $this->createTrafficLeadAt('2026-12-23 16:00:00', '10.0.0.5');

        $response = $this->actingAs($admin)
            ->getJson(route('admin.dashboard.data', [
                'date_from' => '2026-12-22',
                'date_to' => '2026-12-23',
            ]))
            ->assertOk()
            ->assertJsonPath('periodLeads', 2)
            ->assertJsonPath('periodTraffic', 1)
            ->assertJsonPath('periodVisitors', 1)
            ->assertJsonPath('leadChange', 0)
            ->assertJsonPath('trafficChange', 100)
            ->assertJsonPath('visitsBySumber.Visa', 1)
            ->assertJsonCount(2, 'leadChartCategories');

        $this->assertSame(2, array_sum($response->json('leadChartData')));
        $this->assertSame(1, array_sum($response->json('trafficChartData')));
        $this->assertSame(1, array_sum($response->json('visitorChartData')));
    }

    public function test_dashboard_custom_chart_granularity_matches_reference_thresholds(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-23 10:00:00'));
        $admin = $this->admin();

        // 31 hari inklusif: tetap harian.
        $this->actingAs($admin)
            ->getJson(route('admin.dashboard.data', [
                'date_from' => '2026-11-23',
                'date_to' => '2026-12-23',
            ]))
            ->assertOk()
            ->assertJsonPath('trendStep', 'day')
            ->assertJsonCount(31, 'leadChartCategories');

        // 45 hari inklusif: mingguan (7 bucket Senin-Minggu).
        $this->actingAs($admin)
            ->getJson(route('admin.dashboard.data', [
                'date_from' => '2026-11-09',
                'date_to' => '2026-12-23',
            ]))
            ->assertOk()
            ->assertJsonPath('trendStep', 'week')
            ->assertJsonCount(7, 'leadChartCategories');

        // 100 hari inklusif: bulanan (Sep, Okt, Nov, Des).
        $this->actingAs($admin)
            ->getJson(route('admin.dashboard.data', [
                'date_from' => '2026-09-15',
                'date_to' => '2026-12-23',
            ]))
            ->assertOk()
            ->assertJsonPath('trendStep', 'month')
            ->assertJsonCount(4, 'leadChartCategories');
    }
}
