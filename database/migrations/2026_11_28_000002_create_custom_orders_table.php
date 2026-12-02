<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('custom_orders')) {
            Schema::create('custom_orders', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('rfq_code', 50)->unique();
                $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignUuid('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $table->foreignUuid('machine_id')->nullable()->constrained('machines')->nullOnDelete();
                $table->string('machine_name', 150);
                $table->string('desired_capacity', 150);
                $table->string('desired_dimension', 200)->nullable();
                $table->string('power_source', 100)->default('Listrik 1 Phase');
                $table->unsignedInteger('quantity')->default(1);
                $table->text('delivery_address')->nullable();
                $table->text('notes')->nullable();
                $table->text('attachment_path')->nullable();
                $table->decimal('quoted_price', 15, 2)->nullable();
                $table->text('admin_notes')->nullable();
                $table->string('status', 30)->default('pending'); // pending, quoted, accepted, rejected
                $table->foreignUuid('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $table->timestamps();
            });
        }

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'is_custom')) {
                $table->boolean('is_custom')->default(false)->after('order_code');
            }
            if (! Schema::hasColumn('orders', 'custom_order_id')) {
                $table->uuid('custom_order_id')->nullable()->after('is_custom');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'custom_order_id')) {
                $table->dropColumn('custom_order_id');
            }
            if (Schema::hasColumn('orders', 'is_custom')) {
                $table->dropColumn('is_custom');
            }
        });

        Schema::dropIfExists('custom_orders');
    }
};
