<?php

namespace Tests\Feature;

use App\Models\CustomOrder;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomOrderApiAndAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_custom_order_flow_submit_quote_accept_and_is_custom_order_label(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = Customer::create([
            'customer_code' => 'CUST-RFQ01',
            'name' => 'Rudi',
            'email' => 'rudi@example.com',
            'phone' => '081234567890',
            'company' => 'CV Kopi Jember',
            'address' => 'Sumbersari, Jember',
        ]);

        // 1. Customer ajukan custom order TANPA budget
        $submit = $this->postJson('/api/custom-orders', [
            'machine_name' => 'Mesin Roaster Kopi',
            'desired_capacity' => '15 kg/batch',
            'desired_dimension' => 'P 150cm x L 90cm x T 140cm',
            'power_source' => 'Listrik 3 Phase',
            'quantity' => 1,
            'delivery_address' => 'Sumbersari, Jember',
            'notes' => 'Tambahkan kontrol suhu digital PID',
            'email' => $customer->email,
        ]);
        $submit->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.quoted_price', null);

        $rfqId = $submit->json('data.id');

        // 2. Admin tetapkan harga penawaran di dashboard
        $this->actingAs($admin)
            ->put(route('admin.custom_orders.quote', $rfqId), [
                'quoted_price' => 45000000,
                'admin_notes' => 'Material SUS 304 2mm, estimasi 21 hari kerja.',
            ])
            ->assertRedirect(route('admin.custom_orders.show', $rfqId));

        $co = CustomOrder::findOrFail($rfqId);
        $this->assertEquals('quoted', $co->status);
        $this->assertEquals(45000000.0, (float) $co->quoted_price);

        // 3. Customer setujui penawaran -> otomatis jadi Order dengan is_custom = true
        $accept = $this->postJson("/api/custom-orders/{$rfqId}/accept", [
            'email' => $customer->email,
        ]);
        $accept->assertOk()
            ->assertJsonPath('success', true);

        $orderId = $accept->json('data.order_id');
        $order = Order::findOrFail($orderId);
        $this->assertTrue((bool) $order->is_custom);
        $this->assertEquals(45000000.0, (float) $order->total_amount);
        $this->assertEquals(22500000.0, (float) $order->dp_amount);

        // 4. API /api/orders mengembalikan is_custom = true
        $ordersRes = $this->getJson('/api/orders?email=' . $customer->email);
        $ordersRes->assertOk()
            ->assertJsonPath('data.0.is_custom', true);

        // 5. Admin dashboard orders menampilkan label Custom Order
        $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Custom Order');
    }

    public function test_customer_can_reject_quoted_custom_order(): void
    {
        $customer = Customer::create([
            'customer_code' => 'CUST-RFQ02',
            'name' => 'Siti',
            'email' => 'siti@example.com',
            'phone' => '081299998888',
            'company' => 'UD Kakao',
            'address' => 'Jember',
        ]);

        $co = CustomOrder::create([
            'rfq_code' => 'RFQ-TEST-0002',
            'customer_id' => $customer->id,
            'machine_name' => 'Mesin Pulper',
            'desired_capacity' => '500 kg/jam',
            'power_source' => 'Diesel',
            'quoted_price' => 80000000,
            'status' => CustomOrder::STATUS_QUOTED,
        ]);

        $res = $this->postJson("/api/custom-orders/{$co->id}/reject", [
            'reason' => 'Harga belum sesuai budget kami.',
        ]);
        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'rejected');
    }
}
