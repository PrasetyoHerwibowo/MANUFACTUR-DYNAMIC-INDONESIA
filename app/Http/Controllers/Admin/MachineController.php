<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Machine;
use App\Support\ImageUploader;
use App\Support\Site;
use App\Support\Slug;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MachineController extends Controller
{
    /** Batas panjang teks setiap kolom formulir. */
    private const LENGTHS = [
        'name'             => 100,
        'model_code'       => 50,
        'function'         => 375,
        // Nilai di bawah adalah panjang string gabungan yang digenerate, bukan input langsung.
        // capacity:  "99999999 kg/999 jam" = 20 char  → 30 aman
        // power:     "9999.99 kW / 99 phase" = 22 char → 30 aman
        // dimension: "9999.9 x 9999.9 x 9999.9 cm" = 28 char → 40 aman
        // weight:    "999999.9 kg" = 11 char → 15 aman
        'capacity'         => 40,
        'power'            => 40,
        'dimension'        => 50,
        'weight'           => 25,
        'material'         => 200,
        'specifications'   => 500,
        'description'      => 1000,
    ];

    /**
     * Hanya 2 jenis mesin resmi: MD-Coffee Series & MD-Cocoa Series.
     */
    private function officialCategories()
    {
        return Category::query()
            ->whereIn('slug', ['md-coffee-series', 'md-cocoa-series'])
            ->ordered()
            ->get();
    }

    /**
     * Daftar model mesin.
     */
    public function index(Request $request): View
    {
        try {
            $machines = Machine::query()
                ->with(['category', 'images'])
                ->when($request->filled('kategori'), fn ($query) => $query->where('category_id', (string) $request->input('kategori')))
                ->when($request->filled('q'), function ($query) use ($request) {
                    $keyword = '%'.$request->string('q').'%';
                    $query->where(function ($sub) use ($keyword) {
                        $sub->where('name', 'like', $keyword)
                            ->orWhere('model_code', 'like', $keyword)
                            ->orWhere('function', 'like', $keyword);
                    });
                })
                ->orderBy('sort_order')
                ->latest('id')
                ->paginate(10)
                ->withQueryString();

            $categories = $this->officialCategories();

            return view('admin.machines.index', compact('machines', 'categories'));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('MachineController@index error: ' . $e->getMessage());

            $machines = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10);
            $categories = collect();

            return view('admin.machines.index', compact('machines', 'categories'))->with('error', 'Gagal memuat daftar model mesin.');
        }
    }

    public function create(): View
    {
        return view('admin.machines.form', [
            'machine' => new Machine(),
            'categories' => $this->officialCategories(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        $uploadedImage = null;
        try {
            $validated['slug'] = Slug::make(Machine::class, $validated['name']);

            if ($request->hasFile('main_image')) {
                $uploadedImage = ImageUploader::store($request->file('main_image'), 'machines');
                $validated['main_image'] = $uploadedImage;
            }

            // Urutan tampil dan status tampil tidak lagi diatur dari form: data
            // baru langsung tampil di website dan diletakkan paling belakang.
            $validated['sort_order'] = (int) Machine::query()->max('sort_order') + 1;
            $validated['is_active'] = true;

            Machine::create($validated);
            Site::flushPublicCache();

            return redirect()
                ->route('admin.machines.index')
                ->with('success', 'Model mesin berhasil ditambahkan.');
        } catch (\Throwable $e) {
            if ($uploadedImage) {
                ImageUploader::delete($uploadedImage);
            }
            \Illuminate\Support\Facades\Log::error('MachineController@store error: ' . $e->getMessage());

            return back()
                ->withInput()
                ->with('error', 'Gagal menambahkan model mesin: '.$e->getMessage());
        }
    }

    public function edit(Machine $machine): View
    {
        return view('admin.machines.form', [
            'machine' => $machine,
            'categories' => $this->officialCategories(),
        ]);
    }

    public function update(Request $request, Machine $machine): RedirectResponse
    {
        $validated = $this->validated($request, $machine);

        $uploadedImage = null;
        try {
            $validated['slug'] = Slug::make(Machine::class, $validated['name'], $machine->id);

            if ($request->hasFile('main_image')) {
                $uploadedImage = ImageUploader::store($request->file('main_image'), 'machines');
                $validated['main_image'] = $uploadedImage;
            }

            // Status tampil tidak lagi diatur dari form: data yang disunting selalu
            // tampil di website. Urutan tampil dan penandaan unggulan dibiarkan.
            $validated['is_active'] = true;

            $oldImage = $machine->main_image;
            $machine->update($validated);

            if ($uploadedImage && $oldImage && $oldImage !== $uploadedImage) {
                ImageUploader::delete($oldImage);
            }

            Site::flushPublicCache();

            return redirect()
                ->route('admin.machines.index')
                ->with('success', 'Model mesin berhasil diperbarui.');
        } catch (\Throwable $e) {
            if ($uploadedImage) {
                ImageUploader::delete($uploadedImage);
            }
            \Illuminate\Support\Facades\Log::error('MachineController@update error: ' . $e->getMessage());

            return back()
                ->withInput()
                ->with('error', 'Gagal memperbarui model mesin: '.$e->getMessage());
        }
    }

    public function destroy(Machine $machine): RedirectResponse
    {
        try {
            ImageUploader::delete($machine->main_image);

            foreach ($machine->images as $image) {
                ImageUploader::delete($image->path);
            }

            $machine->delete();
            Site::flushPublicCache();

            return redirect()
                ->route('admin.machines.index')
                ->with('success', 'Model mesin berhasil dihapus.');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('MachineController@destroy error: ' . $e->getMessage());

            return back()
                ->with('error', 'Gagal menghapus model mesin: '.$e->getMessage());
        }
    }

    /**
     * Rapikan input, lalu validasi sesuai aturan pengisian form.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Machine $machine = null): array
    {
        $capacityAmount = $this->trimmed($request->input('capacity_amount'));
        $capacityUnit = $this->trimmed($request->input('capacity_unit')) ?? 'jam';

        $powerKw = $this->trimmed($request->input('power_kw'));
        $powerPhase = $this->trimmed($request->input('power_phase'));

        $dimensionLength = $this->trimmed($request->input('dimension_length'));
        $dimensionWidth = $this->trimmed($request->input('dimension_width'));
        $dimensionHeight = $this->trimmed($request->input('dimension_height'));

        $weightAmount = $this->trimmed($request->input('weight_amount'));
        $material = \App\Support\InputSanitizer::cleanText($request->input('material'));
        $rawPrice = $this->trimmed($request->input('price'));

        // Format Kapasitas: "20 kemasan/menit" atau "20 kemasan/jam"
        $capacity = null;
        if ($capacityAmount !== null && $capacityAmount !== '') {
            $unit = in_array($capacityUnit, ['menit', 'jam'], true) ? $capacityUnit : 'jam';
            $capacity = $capacityAmount . ' kemasan/' . $unit;
        }

        // Format Daya: konversi titik (.) -> koma (,) untuk tampilan Indonesia: "1,5 kW, 1 phase"
        $power = null;
        if ($powerKw !== null && $powerKw !== '') {
            $kwDisplay = \App\Support\InputSanitizer::decimalToComma($powerKw);
            if ($powerPhase !== null && $powerPhase !== '') {
                $power = $kwDisplay . ' kW, ' . $powerPhase . ' phase';
            } else {
                $power = $kwDisplay . ' kW';
            }
        }

        // Format Dimensi: "80 x 60 x 90 cm" (titik dikonversi ke koma saat tampil)
        $dimension = null;
        if ($dimensionLength !== null && $dimensionWidth !== null && $dimensionHeight !== null) {
            $p = \App\Support\InputSanitizer::decimalToComma($dimensionLength);
            $l = \App\Support\InputSanitizer::decimalToComma($dimensionWidth);
            $t = \App\Support\InputSanitizer::decimalToComma($dimensionHeight);
            $dimension = $p . ' x ' . $l . ' x ' . $t . ' cm';
        }

        // Format Bobot: "110 kg" (titik dikonversi ke koma saat tampil)
        $weight = null;
        if ($weightAmount !== null && $weightAmount !== '') {
            $weight = \App\Support\InputSanitizer::decimalToComma($weightAmount) . ' kg';
        }

        $request->merge([
            'name' => \App\Support\InputSanitizer::cleanText($request->input('name')),
            'model_code' => \App\Support\InputSanitizer::cleanText($request->input('model_code')),
            'price' => $rawPrice,
            'function' => \App\Support\InputSanitizer::cleanText($request->input('function')),
            'capacity_amount' => $capacityAmount,
            'capacity_unit' => $capacityUnit,
            'capacity' => $capacity,
            'power_kw' => $powerKw,
            'power_phase' => $powerPhase,
            'power' => $power,
            'dimension_length' => $dimensionLength,
            'dimension_width' => $dimensionWidth,
            'dimension_height' => $dimensionHeight,
            'dimension' => $dimension,
            'weight_amount' => $weightAmount,
            'weight' => $weight,
            'material' => $material,
            'specifications' => \App\Support\InputSanitizer::cleanText($request->input('specifications'), true),
            'description' => \App\Support\InputSanitizer::cleanText($request->input('description'), true),
        ]);

        $categoryId = (string) $request->input('category_id', '');

        $validated = $request->validate([
            'category_id' => ['required', 'string', 'exists:categories,id'],
            'name' => array_merge(
                ['required', 'string', 'max:'.self::LENGTHS['name'], 'regex:'.\App\Support\InputSanitizer::STRICT_TEXT_REGEX],
                $this->uniqueRules('name', $categoryId, $machine, $request->input('name')),
            ),
            'model_code' => array_merge(
                ['required', 'string', 'max:'.self::LENGTHS['model_code'], 'regex:/^[A-Za-z0-9\-\/\s]+$/'],
                $this->uniqueRules('model_code', $categoryId, $machine, $request->input('model_code')),
            ),
            'price' => ['required', 'regex:'.\App\Support\InputSanitizer::DIGITS_REGEX, 'numeric', 'min:1', 'max:999999999999'],
            'function' => ['required', 'string', 'max:'.self::LENGTHS['function'], 'regex:'.\App\Support\InputSanitizer::STRICT_TEXT_REGEX],
            'capacity_amount' => ['required', 'regex:'.\App\Support\InputSanitizer::DIGITS_REGEX, 'integer', 'min:1', 'max:99999999'],
            'capacity_unit' => ['required', 'in:menit,jam'],
            'capacity' => ['nullable', 'string', 'max:'.self::LENGTHS['capacity']],
            'power_kw' => ['required', 'regex:'.\App\Support\InputSanitizer::DECIMAL_REGEX, 'numeric', 'min:0.1', 'max:9999.99'],
            'power_phase' => ['required', 'regex:'.\App\Support\InputSanitizer::DIGITS_REGEX, 'integer', 'min:1', 'max:99'],
            'power' => ['nullable', 'string', 'max:'.self::LENGTHS['power']],
            'dimension_length' => ['required', 'regex:'.\App\Support\InputSanitizer::DECIMAL_REGEX, 'numeric', 'min:1', 'max:99999'],
            'dimension_width' => ['required', 'regex:'.\App\Support\InputSanitizer::DECIMAL_REGEX, 'numeric', 'min:1', 'max:99999'],
            'dimension_height' => ['required', 'regex:'.\App\Support\InputSanitizer::DECIMAL_REGEX, 'numeric', 'min:1', 'max:99999'],
            'dimension' => ['nullable', 'string', 'max:'.self::LENGTHS['dimension']],
            'weight_amount' => ['required', 'regex:'.\App\Support\InputSanitizer::DECIMAL_REGEX, 'numeric', 'min:1', 'max:999999'],
            'weight' => ['nullable', 'string', 'max:'.self::LENGTHS['weight']],
            'material' => ['required', 'string', 'max:'.self::LENGTHS['material'], 'regex:'.\App\Support\InputSanitizer::STRICT_TEXT_REGEX],
            'specifications' => ['required', 'string', 'max:'.self::LENGTHS['specifications'], 'regex:'.\App\Support\InputSanitizer::STRICT_TEXT_REGEX],
            'description' => ['required', 'string', 'max:'.self::LENGTHS['description'], 'regex:'.\App\Support\InputSanitizer::STRICT_TEXT_REGEX],
            'main_image' => [$machine === null ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
        ], $this->messages());

        // Seri produk otomatis mengikuti Jenis Mesin (MD-Coffee Series / MD-Cocoa Series)
        $cat = Category::find($categoryId);
        $validated['series'] = $cat?->series ?: 'coffee';

        return $validated;
    }

    /**
     * Aturan nama/kode model tidak boleh sama dengan model mesin lain pada
     * jenis mesin (kategori) yang sama.
     *
     * Saat menyunting, pemeriksaan dilewati bila admin tidak mengubah nama,
     * kode, maupun jenis mesinnya. Dengan begitu baris yang sudah kadung
     * duplikat (mis. input sebelum aturan ini ada) tetap dapat diperbaiki,
     * misalnya untuk memendekkan teks yang melebihi batas baru.
     *
     * @return array<int, mixed>
     */
    private function uniqueRules(string $column, string $categoryId, ?Machine $machine, ?string $value): array
    {
        if ($machine !== null
            && (string) $machine->getAttribute('category_id') === $categoryId
            && (string) $machine->getAttribute($column) === (string) $value) {
            return [];
        }

        $rule = Rule::unique('machines', $column)->where('category_id', $categoryId);

        return [$machine === null ? $rule : $rule->ignore($machine->getKey())];
    }

    /** Rapikan spasi di ujung teks dan ubah teks kosong menjadi null. */
    private function trimmed(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_numeric($value) || is_string($value)) {
            $value = trim((string) $value);

            return $value === '' ? null : $value;
        }

        return null;
    }

    /**
     * Pesan validasi berbahasa Indonesia agar admin tahu aturan pengisian.
     *
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'category_id.required' => 'Jenis mesin wajib dipilih.',
            'category_id.exists' => 'Jenis mesin yang dipilih tidak ditemukan.',
            'name.required' => 'Nama model mesin wajib diisi.',
            'name.max' => 'Nama model mesin maksimal '.self::LENGTHS['name'].' karakter.',
            'name.unique' => 'Model mesin dengan nama ini sudah ada pada jenis mesin yang sama.',
            'model_code.required' => 'Kode / tipe model wajib diisi.',
            'model_code.max' => 'Kode / tipe model maksimal '.self::LENGTHS['model_code'].' karakter.',
            'model_code.unique' => 'Kode model ":input" sudah dipakai model mesin lain pada jenis mesin yang sama.',
            'price.required' => 'Harga PO mesin wajib diisi.',
            'price.min' => 'Harga PO mesin harus lebih dari 0.',
            'function.required' => 'Fungsi mesin wajib diisi.',
            'function.max' => 'Fungsi mesin maksimal '.self::LENGTHS['function'].' karakter.',
            'capacity_amount.required' => 'Kapasitas produksi wajib diisi.',
            'capacity_amount.numeric' => 'Kapasitas produksi harus berupa angka.',
            'capacity_amount.min' => 'Kapasitas produksi minimal 1.',
            'capacity_amount.max' => 'Kapasitas produksi maksimal 99.999.999.',
            'capacity_unit.required' => 'Satuan waktu kapasitas wajib dipilih.',
            'capacity_time.integer' => 'Waktu (jam) harus berupa angka bulat.',
            'capacity_time.min' => 'Waktu (jam) minimal 1 jam.',
            'capacity_time.max' => 'Waktu (jam) maksimal 999 jam.',
            'capacity.max' => 'Kapasitas maksimal '.self::LENGTHS['capacity'].' karakter.',
            'power_kw.required' => 'Daya listrik (kW) wajib diisi.',
            'power_kw.numeric' => 'Daya (kW) harus berupa angka.',
            'power_kw.min' => 'Daya (kW) minimal 0.1 kW.',
            'power_kw.max' => 'Daya (kW) maksimal 9.999,99 kW.',
            'power_phase.required' => 'Phase listrik wajib diisi.',
            'power_phase.integer' => 'Phase listrik harus berupa angka.',
            'power_phase.min' => 'Phase listrik minimal 1 phase.',
            'power_phase.max' => 'Phase listrik maksimal 99 phase.',
            'power.max' => 'Daya maksimal '.self::LENGTHS['power'].' karakter.',
            'dimension_length.required' => 'Panjang dimensi (cm) wajib diisi.',
            'dimension_length.numeric' => 'Panjang dimensi (cm) harus berupa angka.',
            'dimension_length.min' => 'Panjang dimensi (cm) minimal 1 cm.',
            'dimension_length.max' => 'Panjang dimensi (cm) maksimal 99.999 cm.',
            'dimension_width.required' => 'Lebar dimensi (cm) wajib diisi.',
            'dimension_width.numeric' => 'Lebar dimensi (cm) harus berupa angka.',
            'dimension_width.min' => 'Lebar dimensi (cm) minimal 1 cm.',
            'dimension_width.max' => 'Lebar dimensi (cm) maksimal 99.999 cm.',
            'dimension_height.required' => 'Tinggi dimensi (cm) wajib diisi.',
            'dimension_height.numeric' => 'Tinggi dimensi (cm) harus berupa angka.',
            'dimension_height.min' => 'Tinggi dimensi (cm) minimal 1 cm.',
            'dimension_height.max' => 'Tinggi dimensi (cm) maksimal 99.999 cm.',
            'dimension.max' => 'Dimensi maksimal '.self::LENGTHS['dimension'].' karakter.',
            'weight_amount.required' => 'Bobot mesin (kg) wajib diisi.',
            'weight_amount.numeric' => 'Berat (kg) harus berupa angka.',
            'weight_amount.min' => 'Berat (kg) minimal 1 kg.',
            'weight_amount.max' => 'Berat (kg) maksimal 999.999 kg.',
            'weight.max' => 'Berat maksimal '.self::LENGTHS['weight'].' karakter.',
            'material.required' => 'Material kontak produk wajib diisi.',
            'specifications.required' => 'Catatan spesifikasi tambahan wajib diisi.',
            'specifications.max' => 'Spesifikasi tambahan maksimal '.self::LENGTHS['specifications'].' karakter.',
            'description.required' => 'Deskripsi lengkap wajib diisi.',
            'description.max' => 'Deskripsi lengkap maksimal '.self::LENGTHS['description'].' karakter.',
            'main_image.required' => 'Foto utama mesin wajib diunggah.',
            'main_image.image' => 'Foto mesin harus berupa berkas gambar.',
            'main_image.mimes' => 'Foto mesin harus berformat JPG, PNG, atau WEBP.',
            'main_image.max' => 'Ukuran foto mesin maksimal 6 MB.',
        ];
    }
}
