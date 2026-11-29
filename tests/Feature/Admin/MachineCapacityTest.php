<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Machine;
use App\Models\User;
use App\Support\ImageUploader;
use App\Support\InputSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MachineCapacityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Category $coffeeCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        config(['app.url' => 'http://localhost']);
        url()->forceRootUrl('http://localhost');

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->coffeeCategory = Category::firstOrCreate(
            ['slug' => 'md-coffee-series'],
            ['name' => 'MD-Coffee Series', 'series' => 'coffee', 'is_active' => true, 'sort_order' => 1]
        );
    }

    public function test_machine_accessors_and_rupiah_format(): void
    {
        $machine = new Machine([
            'price' => 450000000,
            'capacity' => '20 kemasan/menit',
            'power' => '1,5 kW, 1 phase',
            'dimension' => '80,5 x 60 x 90 cm',
            'weight' => '110,5 kg',
            'material' => 'Stainless Steel SUS 304 Food Grade',
        ]);

        $this->assertEquals('Rp450.000.000', $machine->formattedPrice());
        $this->assertEquals('20', $machine->capacity_amount);
        $this->assertEquals('menit', $machine->capacity_unit);
        $this->assertEquals('1.5', $machine->power_kw);
        $this->assertEquals('1', $machine->power_phase);
        $this->assertEquals('80.5', $machine->dimension_length);
        $this->assertEquals('60', $machine->dimension_width);
        $this->assertEquals('90', $machine->dimension_height);
        $this->assertEquals('110.5', $machine->weight_amount);
    }

    public function test_machine_store_formats_all_five_specs_and_converts_dot_to_comma(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/machines', [
            'category_id' => $this->coffeeCategory->id,
            'name' => 'Mesin Pengemas Vakum',
            'model_code' => 'MDI-VP20',
            'price' => '450000000',
            'capacity_amount' => '20',
            'capacity_unit' => 'menit',
            'power_kw' => '1.5',
            'power_phase' => '1',
            'dimension_length' => '80.5',
            'dimension_width' => '60',
            'dimension_height' => '90',
            'weight_amount' => '110.5',
            'material' => 'Stainless Steel SUS 304 Food Grade',
            'specifications' => 'Pompa: Vacuum pump kering 20 m3/jam',
        ]);

        $response->assertRedirect('/admin/machines');
        $this->assertDatabaseHas('machines', [
            'name' => 'Mesin Pengemas Vakum',
            'series' => 'coffee',
            'capacity' => '20 kemasan/menit',
            'power' => '1,5 kW, 1 phase',
            'dimension' => '80,5 x 60 x 90 cm',
            'weight' => '110,5 kg',
            'material' => 'Stainless Steel SUS 304 Food Grade',
        ]);
    }

    public function test_machine_store_rejects_invalid_price_and_weird_characters(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/machines', [
            'category_id' => $this->coffeeCategory->id,
            'name' => 'Mesin <script>alert(1)</script>',
            'price' => '450.000.000',
            'material' => 'SUS 304 @#$^',
        ]);

        $response->assertSessionHasErrors(['price', 'material']);
    }

    public function test_strict_image_uploader_blocks_disguised_svg_as_jpg(): void
    {
        $fakeJpg = UploadedFile::fake()->createWithContent('evil.jpg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $this->expectException(\InvalidArgumentException::class);
        ImageUploader::validateStrictImage($fakeJpg);
    }

    public function test_input_sanitizer_rupiah_helper(): void
    {
        $this->assertEquals('Rp450.000.000', InputSanitizer::formatRupiah(450000000));
        $this->assertEquals('Rp7.500.000', InputSanitizer::formatRupiah('7500000'));
    }
}
