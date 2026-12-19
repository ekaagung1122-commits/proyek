<?php

namespace Tests\Feature\AdminGunung;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Models\Gunung;
use App\Models\Basecamp;
use App\Models\Booking;
use App\Models\GunungGaleri;
use App\Models\AdminRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create(['name' => 'admin_gunung']);
        $this->admin = User::factory()->create();
        $this->admin->roles()->attach($role->id);

        Sanctum::actingAs($this->admin);
    }

    public function test_admin_gunung_report_index_matches_real_data()
    {
        $gunungAktif = Gunung::factory()->create([
            'created_by' => $this->admin->id,
            'nama' => 'Gunung Aktif',
            'status' => true,
        ]);

        $gunungNonaktif = Gunung::factory()->create([
            'created_by' => $this->admin->id,
            'nama' => 'Gunung Nonaktif',
            'status' => false,
        ]);

        $basecampAktif = Basecamp::factory()->create([
            'gunung_id' => $gunungAktif->id,
        ]);

        $basecampNonaktif = Basecamp::factory()->create([
            'gunung_id' => $gunungNonaktif->id,
        ]);

        GunungGaleri::create(['foto' => 'a.jpg', 'gunung_id' => $gunungAktif->id]);
        GunungGaleri::create(['foto' => 'b.jpg', 'gunung_id' => $gunungAktif->id]);
        GunungGaleri::create(['foto' => 'c.jpg', 'gunung_id' => $gunungNonaktif->id]);

        Booking::factory()->create([
            'basecamp_id' => $basecampAktif->id,
            'status' => 'confirmed',
            'total_price' => 100000,
        ]);
        Booking::factory()->create([
            'basecamp_id' => $basecampAktif->id,
            'status' => 'completed',
            'total_price' => 50000,
        ]);
        Booking::factory()->create([
            'basecamp_id' => $basecampAktif->id,
            'status' => 'pending',
            'total_price' => 75000,
        ]);
        Booking::factory()->create([
            'basecamp_id' => $basecampNonaktif->id,
            'status' => 'cancelled',
            'total_price' => 30000,
        ]);

        AdminRequest::factory()->create([
            'request_by' => $this->admin->id,
            'request_type' => 'admin_basecamp',
        ]);
        AdminRequest::factory()->create([
            'request_by' => $this->admin->id,
            'request_type' => 'admin_basecamp',
        ]);
        AdminRequest::factory()->create([
            'request_by' => $this->admin->id,
            'request_type' => 'admin_gunung',
        ]);

        $response = $this->withHeaders([
            'Accept' => 'application/json',
        ])->getJson('/api/admin-gunung/reports');

        $response->assertStatus(200)
            ->assertJsonPath('data.summary.total_gunung', 2)
            ->assertJsonPath('data.summary.gunung_aktif', 1)
            ->assertJsonPath('data.summary.gunung_tidak_aktif', 1)
            ->assertJsonPath('data.summary.total_basecamp', 2)
            ->assertJsonPath('data.summary.total_galeri', 3)
            ->assertJsonPath('data.summary.total_bookings', 4)
            ->assertJsonPath('data.summary.total_income', 150000)
            ->assertJsonPath('data.summary.total_request', 2)
            ->assertJsonPath('data.bookings_by_status.pending', 1)
            ->assertJsonPath('data.bookings_by_status.confirmed', 1)
            ->assertJsonPath('data.bookings_by_status.completed', 1)
            ->assertJsonPath('data.bookings_by_status.cancelled', 1)
            ->assertJsonCount(2, 'data.gunung_data');

        $gunungData = collect($response->json('data.gunung_data'))->keyBy('nama');

        $this->assertTrue($gunungData['Gunung Aktif']['status']);
        $this->assertFalse($gunungData['Gunung Nonaktif']['status']);
        $this->assertSame(1, $gunungData['Gunung Aktif']['basecamp_count']);
        $this->assertSame(2, $gunungData['Gunung Aktif']['galeri_count']);
        $this->assertSame(3, $gunungData['Gunung Aktif']['booking_count']);
        $this->assertSame(150000, $gunungData['Gunung Aktif']['income']);
        $this->assertSame(1, $gunungData['Gunung Nonaktif']['booking_count']);
        $this->assertSame(0, $gunungData['Gunung Nonaktif']['income']);
    }

    public function test_admin_gunung_report_filters_by_tanggal_naik()
    {
        $gunung = Gunung::factory()->create([
            'created_by' => $this->admin->id,
        ]);
        $basecamp = Basecamp::factory()->create([
            'gunung_id' => $gunung->id,
        ]);

        Booking::factory()->create([
            'basecamp_id' => $basecamp->id,
            'status' => 'confirmed',
            'tanggal_naik' => '2026-01-10',
            'total_price' => 100000,
        ]);
        Booking::factory()->create([
            'basecamp_id' => $basecamp->id,
            'status' => 'confirmed',
            'tanggal_naik' => '2026-02-10',
            'total_price' => 200000,
        ]);

        $response = $this->withHeaders([
            'Accept' => 'application/json',
        ])->getJson('/api/admin-gunung/reports?from=2026-02-01&to=2026-02-28');

        $response->assertStatus(200)
            ->assertJsonPath('data.summary.total_bookings', 1)
            ->assertJsonPath('data.summary.total_income', 200000)
            ->assertJsonPath('data.gunung_data.0.booking_count', 1)
            ->assertJsonPath('data.gunung_data.0.income', 200000);
    }

    public function test_admin_gunung_can_download_report_pdf()
    {
        $gunung = Gunung::factory()->create([
            'created_by' => $this->admin->id,
        ]);
        $basecamp = Basecamp::factory()->create([
            'gunung_id' => $gunung->id,
        ]);
        Booking::factory()->create([
            'basecamp_id' => $basecamp->id,
            'status' => 'confirmed',
            'total_price' => 100000,
        ]);

        $response = $this->withHeaders([
            'Accept' => 'application/json',
        ])->get('/api/admin-gunung/reports/pdf');

        $response->assertStatus(200);
        $this->assertStringContainsString(
            'application/pdf',
            $response->headers->get('content-type')
        );
    }
}
