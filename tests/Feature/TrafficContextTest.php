<?php

namespace Tests\Feature;

use App\Exports\LeadsExport;
use App\Exports\TrafficExport;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Service;
use App\Models\ServiceItem;
use App\Models\Traffic;
use App\Models\User;
use App\Services\TrafficContextResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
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

    private function seedVisa(): array
    {
        $category = Category::create([
            'name' => 'Visa',
            'slug' => 'visa',
            'is_catalog' => true,
            'page_type' => 'catalog',
            'group_label' => 'Jenis',
            'item_label' => 'Layanan Visa',
        ]);

        $service = Service::create([
            'category_id' => $category->id,
            'title' => 'Visa Umroh',
            'slug' => 'visa-umroh',
            'status' => true,
        ]);

        $item = ServiceItem::create([
            'service_id' => $service->id,
            'title' => 'Visa Umroh Individu',
            'slug' => 'visa-umroh-individu',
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
            ->assertSee('Kategori')
            ->assertSee('Asal Kunjungan')
            ->assertDontSee('Kategori / Layanan')
            ->assertDontSee('>Referrer<', false)
            ->assertSee('Hotel')
            ->assertSee('Mekkah · Swissotel Al Maqam')
            ->assertSee('>Swissotel Al Maqam</a>', false)
            ->assertSee('>Mekkah</span>', false)
            ->assertDontSee('>http://localhost/detail/swissotel-al-maqam</a>', false);

        $this->actingAs($admin)
            ->get(route('admin.traffics.index', ['type' => 'leads']))
            ->assertOk()
            ->assertSee('Halaman')
            ->assertSee('Hotel · Mekkah · Swissotel Al Maqam');

        $this->actingAs($admin)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Halaman')
            ->assertSee('Mekkah · Swissotel Al Maqam')
            ->assertDontSee('Sumber / Layanan');

        $this->actingAs($admin)
            ->get(route('admin.customers.show', Customer::firstOrFail()))
            ->assertOk()
            ->assertSee('Swissotel Al Maqam')
            ->assertSee('Mekkah');
    }

    public function test_page_label_uses_human_page_names_instead_of_raw_urls(): void
    {
        $resolver = app(TrafficContextResolver::class);

        $this->assertSame('Beranda', $resolver->resolvePageLabel('https://duyufuna.com/'));
        $this->assertSame('Kontak', $resolver->resolvePageLabel('https://duyufuna.com/kontak'));
        $this->assertSame('Visa Umroh Group', $resolver->resolvePageLabel('https://duyufuna.com/detail/visa-umroh-group'));

        $this->seedVisa();
        $this->assertSame('Visa Umroh Individu', $resolver->resolvePageLabel('https://duyufuna.com/detail/visa-umroh-individu'));

        $traffic = new Traffic([
            'route_name' => 'detail.show',
            'url' => 'https://duyufuna.com/detail/visa-umroh-individu',
            'is_lead' => false,
        ]);

        $this->assertSame('Visa Umroh Individu', $traffic->pageLabel());
        $this->assertSame('https://duyufuna.com/detail/visa-umroh-individu', $traffic->pageUrl());

        $lead = new Traffic([
            'route_name' => 'customer.store',
            'url' => 'https://duyufuna.com/customer',
            'referrer' => 'https://duyufuna.com/detail/visa-umroh-individu',
            'is_lead' => true,
        ]);

        $this->assertSame('Visa Umroh Individu', $lead->pageLabel());
        $this->assertSame('https://duyufuna.com/detail/visa-umroh-individu', $lead->pageUrl());
    }

    public function test_traffic_menu_group_is_distinct_from_page_label_and_category(): void
    {
        $this->seedVisa();
        [, , $hotelItem] = $this->seedHotel();

        $visa = new Traffic([
            'route_name' => 'detail.show',
            'url' => 'http://localhost/detail/visa-umroh-individu',
            'is_lead' => false,
        ]);

        $this->assertSame('Visa Umroh Individu', $visa->pageLabel());
        $this->assertSame('Visa Umroh', $visa->menuGroupLabel());
        $this->assertSame('Visa', $visa->categoryLabel());

        $hotel = new Traffic([
            'route_name' => 'detail.show',
            'url' => 'http://localhost/detail/' . $hotelItem->slug,
            'is_lead' => false,
        ]);

        $this->assertSame('Swissotel Al Maqam', $hotel->pageLabel());
        $this->assertSame('Mekkah', $hotel->menuGroupLabel());
        $this->assertSame('Hotel', $hotel->categoryLabel());

        $contact = new Traffic([
            'route_name' => 'pages.kontak',
            'menu' => 'Kontak',
            'url' => 'http://localhost/kontak',
            'is_lead' => false,
        ]);

        $this->assertSame('Kontak', $contact->pageLabel());
        $this->assertNull($contact->menuGroupLabel());
        $this->assertNull($contact->categoryLabel());
    }

    public function test_leads_table_shows_source_page_name_from_referrer(): void
    {
        $this->seedVisa();

        $lead = Traffic::create([
            'route_name' => 'customer.store',
            'menu' => 'Visa',
            'category' => 'Visa',
            'service' => 'Visa Umroh',
            'item' => 'Visa Umroh Individu',
            'url' => 'https://duyufuna.com/customer',
            'referrer' => 'https://duyufuna.com/detail/visa-umroh-individu',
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
            'sumber' => 'Visa',
            'layanan' => 'Visa Umroh',
            'item' => 'Visa Umroh Individu',
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Halaman')
            ->assertSee('>Visa Umroh Individu</a>', false)
            ->assertDontSee('>https://duyufuna.com/detail/visa-umroh-individu</a>', false);

        $this->actingAs($admin)
            ->get(route('admin.traffics.index', ['type' => 'leads']))
            ->assertOk()
            ->assertSee('>Visa Umroh Individu</a>', false);
    }

    public function test_visa_detail_and_contact_page_log_clean_labels(): void
    {
        [, , $item] = $this->seedVisa();

        $this->get('/detail/' . $item->slug)->assertOk();
        $this->get('/kontak')->assertOk();

        $detail = Traffic::where('route_name', 'detail.show')->firstOrFail();
        $this->assertSame('Visa', $detail->menu);
        $this->assertSame('Visa', $detail->category);
        $this->assertSame('Visa Umroh', $detail->service);
        $this->assertSame('Visa Umroh Individu', $detail->item);
        $this->assertSame('Visa · Visa Umroh · Visa Umroh Individu', $detail->contextLabel());

        $contact = Traffic::where('route_name', 'pages.kontak')->firstOrFail();
        $this->assertSame('Kontak', $contact->menu);
        $this->assertSame('Kontak', $contact->menuLabel());
        $this->assertNull($contact->category);
    }

    public function test_resolver_does_not_use_technical_route_labels_for_unknown_routes(): void
    {
        $resolver = app(TrafficContextResolver::class);

        $this->assertSame('Kontak', $resolver->resolveRoute('pages.kontak')['menu']);
        $this->assertSame('Visa', $resolver->resolveRoute('visa.show')['menu']);
        $this->assertSame('Beranda', $resolver->resolveUrl('http://localhost/')['menu']);
        $this->assertSame('Kontak', $resolver->resolveUrl('http://localhost/kontak')['menu']);
    }

    public function test_legacy_menu_labels_are_normalized_for_display(): void
    {
        $this->assertSame('Kontak', (new Traffic(['menu' => 'Pages Kontak']))->menuLabel());
        $this->assertSame('Kontak', (new Traffic(['menu' => 'Page Kontak']))->menuLabel());
        $this->assertSame('Layanan', (new Traffic(['menu' => 'Detail Show']))->menuLabel());
        $this->assertSame('Layanan', (new Traffic(['menu' => 'Detail Layanan']))->menuLabel());
        $this->assertSame('Galeri Layanan', (new Traffic(['menu' => 'Galeri']))->menuLabel());
        $this->assertNull((new Traffic(['menu' => null]))->menuLabel());
    }

    public function test_detail_menu_label_uses_specific_item_names(): void
    {
        $this->seedVisa();
        [, , $hotelItem] = $this->seedHotel();

        $visaTraffic = new Traffic([
            'route_name' => 'detail.show',
            'url' => 'http://localhost/detail/visa-umroh-individu',
            'is_lead' => false,
        ]);
        $this->assertSame('Visa Umroh Individu', $visaTraffic->menuLabel());
        $this->assertSame('Visa · Visa Umroh · Visa Umroh Individu', $visaTraffic->contextLabel());

        $hotelTraffic = new Traffic([
            'route_name' => 'detail.show',
            'url' => 'http://localhost/detail/' . $hotelItem->slug,
            'is_lead' => false,
        ]);
        $this->assertSame('Hotel Swissotel Al Maqam', $hotelTraffic->menuLabel());
        $this->assertSame('Hotel · Mekkah · Swissotel Al Maqam', $hotelTraffic->contextLabel());
    }

    public function test_legacy_detail_traffic_displays_specific_context_without_migration(): void
    {
        [, , $hotelItem] = $this->seedHotel();

        Traffic::create([
            'route_name' => 'detail.show',
            'menu' => 'Detail Show',
            'category' => null,
            'service' => null,
            'item' => null,
            'url' => 'http://localhost/detail/' . $hotelItem->slug,
            'device' => 'Desktop',
            'is_lead' => false,
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);

        $response = $this->actingAs($admin)->get(route('admin.traffics.index'));

        $response->assertOk()
            ->assertSee('>Swissotel Al Maqam</a>', false)
            ->assertSee('>Mekkah</span>', false)
            ->assertSee('Hotel · Mekkah · Swissotel Al Maqam')
            ->assertDontSee('Detail Layanan');
    }

    public function test_legacy_lead_resolves_from_customer_data_without_doing_anything(): void
    {
        $this->seedVisa();

        Customer::create([
            'nama' => 'Budi',
            'no_hp' => '08123456789',
            'status' => 'baru',
            'sumber' => 'Visa',
            'layanan' => 'Visa Umroh',
            'item' => 'Visa Umroh Individu',
        ]);

        $lead = Traffic::create([
            'route_name' => 'customer.store',
            'menu' => 'Detail Layanan',
            'url' => 'http://localhost/customer',
            'nama' => 'Budi',
            'no_hp' => '08123456789',
            'device' => 'Desktop',
            'is_lead' => true,
        ]);

        $this->assertSame('Visa · Visa Umroh · Visa Umroh Individu', $lead->contextLabel());
        $this->assertSame('Visa', $lead->categoryLabel());
        $this->assertSame('Visa Umroh · Visa Umroh Individu', $lead->serviceItemLabel());
        $this->assertSame('Visa Umroh Individu', $lead->menuLabel());
    }

    public function test_legacy_lead_without_referrer_or_customer_resolves_from_previous_visit(): void
    {
        [, , $hotelItem] = $this->seedHotel();

        $visit = Traffic::create([
            'route_name' => 'detail.show',
            'menu' => 'Detail Show',
            'url' => 'http://localhost/detail/' . $hotelItem->slug,
            'ip' => '10.0.0.5',
            'device' => 'Mobile',
            'is_lead' => false,
        ]);
        $visit->created_at = now()->subMinutes(10);
        $visit->save();

        $lead = Traffic::create([
            'route_name' => 'customer.store',
            'menu' => 'Detail Layanan',
            'url' => 'http://localhost/customer',
            'referrer' => null,
            'ip' => '10.0.0.5',
            'device' => 'Mobile',
            'is_lead' => true,
        ]);
        $lead->created_at = now()->subMinutes(5);
        $lead->save();

        $this->assertSame('Hotel · Mekkah · Swissotel Al Maqam', $lead->contextLabel());
        $this->assertSame('Hotel', $lead->categoryLabel());
        $this->assertSame('Mekkah · Swissotel Al Maqam', $lead->serviceItemLabel());
    }

    public function test_repair_migration_fixes_generic_detail_and_lead_context(): void
    {
        $this->seedVisa();
        [, , $hotelItem] = $this->seedHotel();

        $genericDetail = Traffic::create([
            'route_name' => 'detail.show',
            'menu' => 'Detail Layanan',
            'url' => 'http://localhost/detail/visa-umroh-individu',
            'device' => 'Desktop',
            'is_lead' => false,
        ]);

        $leadTraffic = Traffic::create([
            'route_name' => 'customer.store',
            'menu' => 'Hotel',
            'url' => 'http://localhost/customer',
            'referrer' => 'http://localhost/detail/' . $hotelItem->slug,
            'nama' => 'Budi',
            'no_hp' => '08123456789',
            'device' => 'Desktop',
            'is_lead' => true,
        ]);

        $customer = Customer::create([
            'nama' => 'Budi',
            'no_hp' => '08123456789',
            'status' => 'baru',
            'sumber' => 'Detail Layanan',
        ]);

        $migration = require database_path('migrations/2026_12_23_000002_repair_traffic_detail_context.php');
        $migration->up();

        $genericDetail->refresh();
        $leadTraffic->refresh();
        $customer->refresh();

        $this->assertSame('Visa', $genericDetail->menu);
        $this->assertSame('Visa', $genericDetail->category);
        $this->assertSame('Visa Umroh', $genericDetail->service);
        $this->assertSame('Visa Umroh Individu', $genericDetail->item);

        $this->assertSame('Hotel', $leadTraffic->category);
        $this->assertSame('Mekkah', $leadTraffic->service);
        $this->assertSame('Swissotel Al Maqam', $leadTraffic->item);
        $this->assertSame('Hotel', $leadTraffic->menu);

        $this->assertSame('Hotel', $customer->sumber);
        $this->assertSame('Mekkah', $customer->layanan);
        $this->assertSame('Swissotel Al Maqam', $customer->item);
    }

    public function test_backfill_migration_fixes_legacy_traffic_rows(): void
    {
        $this->seedVisa();

        $legacyDetail = Traffic::create([
            'route_name' => 'detail.show',
            'menu' => 'Detail Show',
            'url' => 'http://localhost/detail/visa-umroh-individu',
            'device' => 'Desktop',
            'is_lead' => false,
        ]);

        $legacyContact = Traffic::create([
            'route_name' => 'pages.kontak',
            'menu' => 'Pages Kontak',
            'url' => 'http://localhost/kontak',
            'device' => 'Desktop',
            'is_lead' => false,
        ]);

        $migration = require database_path('migrations/2026_12_22_000001_normalize_legacy_traffic_context.php');
        $migration->up();

        $legacyDetail->refresh();
        $legacyContact->refresh();

        $this->assertSame('Visa', $legacyDetail->menu);
        $this->assertSame('Visa', $legacyDetail->category);
        $this->assertSame('Visa Umroh', $legacyDetail->service);
        $this->assertSame('Visa Umroh Individu', $legacyDetail->item);
        $this->assertSame('Kontak', $legacyContact->menu);
        $this->assertNull($legacyContact->category);
    }

    public function test_pdf_export_views_render_clean_tables_without_form_konsultasi(): void
    {
        $traffic = new Traffic([
            'route_name' => 'detail.show',
            'menu' => 'Visa',
            'category' => 'Visa',
            'service' => 'Visa Umroh',
            'item' => 'Visa Umroh Individu',
            'url' => 'http://localhost/detail/visa-umroh-individu',
            'referrer' => 'https://www.google.com/search?q=visa+umroh',
            'device' => 'Mobile',
            'status' => 'baru',
        ]);
        $traffic->created_at = Carbon::parse('2026-12-22 10:15:00');

        $trafficHtml = view('admin.traffics.export-pdf', [
            'traffics' => collect([$traffic]),
            'exportedAt' => '22 Dec 2026 23:00',
        ])->render();

        $this->assertStringContainsString('Data Traffic', $trafficHtml);
        $this->assertStringContainsString('Visa Umroh Individu', $trafficHtml);
        $this->assertStringContainsString('Halaman', $trafficHtml);
        $this->assertStringContainsString('badge-amber', $trafficHtml);
        $this->assertStringNotContainsString('Form Konsultasi', $trafficHtml);
        $this->assertStringNotContainsString('Konsultasi', $trafficHtml);

        $lead = new Customer([
            'nama' => 'Siti Aminah',
            'no_hp' => '081298765432',
            'sumber' => 'Visa',
            'layanan' => 'Visa Umroh',
            'item' => 'Visa Umroh Individu',
            'alamat' => 'Jakarta Timur',
            'status' => 'konversi',
        ]);
        $lead->created_at = Carbon::parse('2026-12-22 10:15:00');

        $leadsHtml = view('admin.customers.export-pdf', [
            'customers' => collect([$lead]),
            'exportedAt' => '22 Dec 2026 23:00',
        ])->render();

        $this->assertStringContainsString('Data Leads', $leadsHtml);
        $this->assertStringContainsString('Siti Aminah', $leadsHtml);
        $this->assertStringContainsString('Halaman', $leadsHtml);
        $this->assertStringContainsString('Visa Umroh Individu', $leadsHtml);
        $this->assertStringContainsString('badge-green', $leadsHtml);
        $this->assertStringNotContainsString('Form Konsultasi', $leadsHtml);
    }

    public function test_excel_exports_have_report_title_header_and_total_rows(): void
    {
        $traffic = new Traffic([
            'route_name' => 'detail.show',
            'menu' => 'Visa',
            'category' => 'Visa',
            'service' => 'Visa Umroh',
            'item' => 'Visa Umroh Individu',
            'nama' => 'Budi',
            'no_hp' => '08123456789',
            'referrer' => 'https://www.google.com',
            'device' => 'Desktop',
            'status' => 'baru',
        ]);
        $traffic->created_at = Carbon::parse('2026-12-22 10:15:00');

        $trafficSheet = $this->loadExcelSheet(new TrafficExport(collect([$traffic])));
        $this->assertSame('Data Traffic', $trafficSheet->getTitle());
        $this->assertSame('Data Traffic', $trafficSheet->getCell('A1')->getValue());
        $this->assertStringContainsString('Diekspor pada', (string) $trafficSheet->getCell('A2')->getValue());
        $this->assertSame('No', $trafficSheet->getCell('A3')->getValue());
        $this->assertSame('Kategori', $trafficSheet->getCell('F3')->getValue());
        $this->assertSame('Halaman', $trafficSheet->getCell('C3')->getValue());
        $this->assertSame(1, $trafficSheet->getCell('A4')->getValue());
        $this->assertSame('Visa Umroh Individu', $trafficSheet->getCell('C4')->getValue());
        $this->assertSame('Visa Umroh Individu', $trafficSheet->getCell('H4')->getValue());
        $this->assertSame('Baru', $trafficSheet->getCell('K4')->getValue());
        $this->assertSame('Total: 1 data', $trafficSheet->getCell('A5')->getValue());
        $this->assertSame('005C3B', strtoupper((string) $trafficSheet->getStyle('A3')->getFill()->getStartColor()->getRGB()));

        $lead = new Customer([
            'nama' => 'Siti Aminah',
            'no_hp' => '081298765432',
            'sumber' => 'Visa',
            'layanan' => 'Visa Umroh',
            'item' => 'Visa Umroh Individu',
            'alamat' => 'Jakarta Timur',
            'status' => 'konversi',
        ]);
        $lead->created_at = Carbon::parse('2026-12-22 10:15:00');

        $leadsSheet = $this->loadExcelSheet(new LeadsExport(collect([$lead])));
        $this->assertSame('Data Leads', $leadsSheet->getTitle());
        $this->assertSame('Data Leads', $leadsSheet->getCell('A1')->getValue());
        $this->assertSame('No', $leadsSheet->getCell('A3')->getValue());
        $this->assertSame('Kategori', $leadsSheet->getCell('F3')->getValue());
        $this->assertSame('Halaman', $leadsSheet->getCell('C3')->getValue());
        $this->assertSame(1, $leadsSheet->getCell('A4')->getValue());
        $this->assertSame('Siti Aminah', $leadsSheet->getCell('D4')->getValue());
        $this->assertSame('Visa Umroh Individu', $leadsSheet->getCell('C4')->getValue());
        $this->assertSame('Konversi', $leadsSheet->getCell('J4')->getValue());
        $this->assertSame('Total: 1 lead', $leadsSheet->getCell('A5')->getValue());
    }

    private function loadExcelSheet(TrafficExport|LeadsExport $export): \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet
    {
        $raw = Excel::raw($export, ExcelFormat::XLSX);
        $tmp = tempnam(sys_get_temp_dir(), 'zafar-export-') . '.xlsx';
        file_put_contents($tmp, $raw);

        try {
            return IOFactory::load($tmp)->getActiveSheet();
        } finally {
            @unlink($tmp);
            @unlink(substr($tmp, 0, -5));
        }
    }
}
