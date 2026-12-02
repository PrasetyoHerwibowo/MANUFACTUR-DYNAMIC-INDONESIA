<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('machines', function (Blueprint $table) {
            if (! Schema::hasColumn('machines', 'material')) {
                $table->string('material', 200)->nullable()->after('weight');
            }
        });

        // Konsolidasi kategori menjadi tepat 2 seri resmi: MD-Coffee Series & MD-Cocoa Series
        if (Schema::hasTable('categories')) {
            $now = now();

            $coffee = DB::table('categories')->where('slug', 'md-coffee-series')->first();
            if (! $coffee) {
                $coffeeId = (string) Str::uuid();
                DB::table('categories')->insert([
                    'id' => $coffeeId,
                    'name' => 'MD-Coffee Series',
                    'slug' => 'md-coffee-series',
                    'series' => 'coffee',
                    'tagline' => 'Lini Mesin Pengolahan Kopi Industri',
                    'description' => 'Rangkaian mesin pengolahan kopi dari hulu hingga hilir berstandar industri food-grade.',
                    'is_active' => true,
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $coffeeId = $coffee->id;
                DB::table('categories')->where('id', $coffeeId)->update([
                    'name' => 'MD-Coffee Series',
                    'series' => 'coffee',
                    'is_active' => true,
                    'sort_order' => 1,
                    'updated_at' => $now,
                ]);
            }

            $cocoa = DB::table('categories')->where('slug', 'md-cocoa-series')->first();
            if (! $cocoa) {
                $cocoaId = (string) Str::uuid();
                DB::table('categories')->insert([
                    'id' => $cocoaId,
                    'name' => 'MD-Cocoa Series',
                    'slug' => 'md-cocoa-series',
                    'series' => 'cocoa',
                    'tagline' => 'Lini Mesin Pengolahan Kakao Industri',
                    'description' => 'Rangkaian mesin pengolahan biji kakao dari fermentasi hingga pengemasan berstandar food-grade.',
                    'is_active' => true,
                    'sort_order' => 2,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $cocoaId = $cocoa->id;
                DB::table('categories')->where('id', $cocoaId)->update([
                    'name' => 'MD-Cocoa Series',
                    'series' => 'cocoa',
                    'is_active' => true,
                    'sort_order' => 2,
                    'updated_at' => $now,
                ]);
            }

            // Pindahkan semua mesin yang ada ke salah satu dari 2 kategori resmi
            $machines = DB::table('machines')->get(['id', 'name', 'function', 'series', 'category_id']);
            foreach ($machines as $m) {
                $haystack = strtolower(($m->name ?? '') . ' ' . ($m->function ?? ''));
                $isCocoa = $m->series === 'cocoa'
                    || str_contains($haystack, 'kakao')
                    || str_contains($haystack, 'cocoa')
                    || str_contains($haystack, 'cokelat');

                DB::table('machines')->where('id', $m->id)->update([
                    'category_id' => $isCocoa ? $cocoaId : $coffeeId,
                    'series' => $isCocoa ? 'cocoa' : 'coffee',
                ]);
            }

            // Hapus kategori lama yang redundan selain 2 seri resmi
            DB::table('categories')->whereNotIn('id', [$coffeeId, $cocoaId])->delete();
        }
    }

    public function down(): void
    {
        Schema::table('machines', function (Blueprint $table) {
            if (Schema::hasColumn('machines', 'material')) {
                $table->dropColumn('material');
            }
        });
    }
};
