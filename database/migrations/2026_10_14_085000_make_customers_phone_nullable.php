<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jadikan kolom phone pada tabel customers nullable dan lepas batasan unik tunggal.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE customers ALTER COLUMN phone DROP NOT NULL');
            DB::statement('ALTER TABLE customers DROP CONSTRAINT IF EXISTS customers_phone_unique');
            DB::statement("UPDATE customers SET phone = NULL WHERE phone = '-'");
        } elseif (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $indexes = DB::select("SHOW INDEX FROM customers WHERE Key_name = 'customers_phone_unique'");
            if (! empty($indexes)) {
                DB::statement('ALTER TABLE customers DROP INDEX customers_phone_unique');
            }
            DB::statement('ALTER TABLE customers MODIFY phone VARCHAR(50) NULL');
            DB::statement("UPDATE customers SET phone = NULL WHERE phone = '-'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("UPDATE customers SET phone = '-' WHERE phone IS NULL");
            DB::statement('ALTER TABLE customers ALTER COLUMN phone SET NOT NULL');
            DB::statement('ALTER TABLE customers ADD CONSTRAINT customers_phone_unique UNIQUE (phone)');
        }
    }
};
