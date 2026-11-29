<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Support\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceBookingDuplicateAndCompanyInfoTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_booking_same_machine_date_service_type_is_rejected_but_different_machine_allowed(): void
    {
        $customer = Customer::create([
            'customer_code' => 'CUST-DUP01',
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'company' => 'PT Kopi Maju',
            'address' => 'Jember, Jawa Timur',
        ]);

        // Booking pertama mesin A
        $res1 = $this->postJson('/api/services/bookings', [
            'serial_number' => 'SN-2026-MDIGR30-AAA1',
            'machine_model' => 'Mesin Penepung Kopi',
            'service_type' => 'maintenance_rutin',
            'scheduled_date' => '2026-12-10',
            'address' => 'Jember, Jawa Timur',
            'email' => $customer->email,
        ]);
        $res1->assertCreated()->assertJson(['success' => true]);

        // Booking kedua mesin SAMA, tanggal SAMA, tindakan SAMA -> ditolak 422
        $res2 = $this->postJson('/api/services/bookings', [
            'serial_number' => 'SN-2026-MDIGR30-AAA1',
            'machine_model' => 'Mesin Penepung Kopi',
            'service_type' => 'maintenance_rutin',
            'scheduled_date' => '2026-12-10',
            'address' => 'Jember, Jawa Timur',
            'email' => $customer->email,
        ]);
        $res2->assertStatus(422)->assertJson(['success' => false]);

        // Booking ketiga mesin BEDA, tanggal SAMA, tindakan SAMA -> diperbolehkan!
        $res3 = $this->postJson('/api/services/bookings', [
            'serial_number' => 'SN-2026-MDIFM500-BBB2',
            'machine_model' => 'Box Fermentasi Kakao',
            'service_type' => 'maintenance_rutin',
            'scheduled_date' => '2026-12-10',
            'address' => 'Jember, Jawa Timur',
            'email' => $customer->email,
        ]);
        $res3->assertCreated()->assertJson(['success' => true]);
    }

    public function test_company_info_syncs_with_admin_account_phone_and_jember_address(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'phone' => '0812-9999-8888',
        ]);

        CompanyProfile::create([
            'name' => CompanyProfile::DEFAULT_NAME,
            'address' => CompanyProfile::DEFAULT_ADDRESS,
            'city' => CompanyProfile::DEFAULT_CITY,
            'phone' => '0341-111111',
        ]);
        Site::flush();

        $res = $this->getJson('/api/company-info');
        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'PT Manufactur Dynamic Indonesia')
            ->assertJsonPath('data.phone', '0812-9999-8888')
            ->assertJsonPath('data.whatsapp', '6281299998888')
            ->assertJsonPath('data.city', 'Kabupaten Jember, Jawa Timur');

        // Admin mengubah nomor telepon via /admin/akun (hanya angka tanpa tanda -) -> langsung ter-update
        $this->actingAs($admin)->put(route('admin.account.update'), [
            'name' => 'Admin Utama',
            'email' => $admin->email,
            'phone' => '085177776666',
        ])->assertRedirect(route('admin.account.edit'));

        $resAfter = $this->getJson('/api/company-info');
        $resAfter->assertOk()
            ->assertJsonPath('data.phone', '085177776666')
            ->assertJsonPath('data.whatsapp', '6285177776666');
    }

    public function test_register_saves_address_and_customer_can_add_new_address(): void
    {
        $reg = $this->postJson('/api/register', [
            'name' => 'Andi',
            'email' => 'andi@example.com',
            'password' => 'Password123',
            'company' => 'CV Kopi Jember',
            'phone' => '081234567899',
            'address' => 'Jl. Kalimantan No. 12, Sumbersari, Jember',
        ]);
        $reg->assertCreated()->assertJson(['success' => true]);

        $list = $this->getJson('/api/addresses?email=andi@example.com');
        $list->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.address', 'Jl. Kalimantan No. 12, Sumbersari, Jember');

        $add = $this->postJson('/api/addresses', [
            'email' => 'andi@example.com',
            'label' => 'Gudang Cabang',
            'address' => 'Jl. Gajah Mada No. 45, Kaliwates, Jember',
            'is_default' => false,
        ]);
        $add->assertCreated()->assertJson(['success' => true]);

        $listAfter = $this->getJson('/api/addresses?email=andi@example.com');
        $listAfter->assertOk()->assertJsonCount(2, 'data');
    }
}
