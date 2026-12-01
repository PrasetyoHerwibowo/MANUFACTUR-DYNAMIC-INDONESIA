<?php

namespace Tests\Feature;

use App\Mail\AccountActivationMail;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthRegisterDuplicateEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_email_can_register_successfully(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'Password123',
            'company' => 'PT Kopi Nusantara',
            'phone' => '081234567890',
            'address' => 'Jl Industri No 1',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('needs_activation', true);

        Mail::assertSent(AccountActivationMail::class, 1);

        $this->assertDatabaseHas('users', [
            'email' => 'budi@example.com',
            'name' => 'Budi Santoso',
        ]);
        $this->assertDatabaseHas('customers', [
            'email' => 'budi@example.com',
            'name' => 'Budi Santoso',
        ]);
    }

    public function test_duplicate_unactivated_user_email_is_rejected_and_does_not_overwrite_data(): void
    {
        Mail::fake();

        $user = User::create([
            'name' => 'Nama Asli',
            'email' => 'budi@example.com',
            'phone' => '081111111111',
            'password' => Hash::make('Secret123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => false,
            'email_verified_at' => null,
            'activation_code' => 'ABCDE12345',
            'activation_code_expires_at' => now()->addMinutes(15),
            'auth_provider' => 'email',
        ]);

        $customer = Customer::create([
            'customer_code' => 'CUST-ASLI01',
            'name' => 'Nama Asli',
            'email' => 'budi@example.com',
            'phone' => '081111111111',
            'company' => 'PT Asli Jaya',
            'address' => 'Jl Asli No 1',
        ]);

        $response = $this->postJson('/api/register', [
            'name' => 'Nama Pengganti',
            'email' => 'Budi@Example.COM',
            'password' => 'NewPass123',
            'company' => 'PT Pengganti',
            'phone' => '089999999999',
            'address' => 'Jl Pengganti No 9',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['email']]);

        Mail::assertNothingSent();

        $user->refresh();
        $customer->refresh();

        $this->assertSame('Nama Asli', $user->name);
        $this->assertSame('ABCDE12345', $user->activation_code);
        $this->assertSame('Nama Asli', $customer->name);
        $this->assertSame('PT Asli Jaya', $customer->company);
    }

    public function test_duplicate_active_user_without_email_verified_at_is_rejected_and_not_overwritten(): void
    {
        Mail::fake();

        $user = User::create([
            'name' => 'Pelanggan Lama',
            'email' => 'lama@example.com',
            'phone' => '082222222222',
            'password' => Hash::make('Secret123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
            'email_verified_at' => null,
            'auth_provider' => 'email',
        ]);

        $customer = Customer::create([
            'customer_code' => 'CUST-LAMA01',
            'name' => 'Pelanggan Lama',
            'email' => 'lama@example.com',
            'phone' => '082222222222',
            'company' => 'PT Lama',
            'address' => 'Jl Lama No 2',
        ]);

        $response = $this->postJson('/api/register', [
            'name' => 'Penyusup Baru',
            'email' => 'lama@example.com',
            'password' => 'Hacker123',
            'company' => 'PT Penyusup',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);

        Mail::assertNothingSent();

        $this->assertSame('Pelanggan Lama', $user->fresh()->name);
        $this->assertTrue((bool) $user->fresh()->is_active);
        $this->assertSame('Pelanggan Lama', $customer->fresh()->name);
    }

    public function test_duplicate_customer_email_without_user_record_is_rejected_and_not_overwritten(): void
    {
        Mail::fake();

        $customer = Customer::create([
            'customer_code' => 'CUST-ONLY01',
            'name' => 'Pelanggan B2B Asli',
            'email' => 'ExistingCustomer@Example.com',
            'phone' => '083333333333',
            'company' => 'PT B2B Asli',
            'address' => 'Jl B2B No 3',
        ]);

        $response = $this->postJson('/api/register', [
            'name' => 'Nama Baru',
            'email' => 'existingcustomer@example.com',
            'password' => 'Password123',
            'company' => 'PT Baru',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);

        Mail::assertNothingSent();

        $this->assertSame('Pelanggan B2B Asli', $customer->fresh()->name);
        $this->assertDatabaseMissing('users', ['email' => 'existingcustomer@example.com']);
    }
}
