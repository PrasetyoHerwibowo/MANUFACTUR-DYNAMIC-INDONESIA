@extends('layouts.admin')

@php $isEdit = $machine->exists; @endphp

@section('title', $isEdit ? 'Edit Model Mesin' : 'Tambah Model Mesin')
@section('page_title', $isEdit ? 'Edit Model Mesin' : 'Tambah Model Mesin')
@section('page_subtitle', $isEdit ? 'Perbarui data model mesin' : 'Lengkapi data model mesin baru')

@section('content')
    <div class="max-w-4xl">
        <form method="POST"
              action="{{ $isEdit ? route('admin.machines.update', $machine) : route('admin.machines.store') }}"
              enctype="multipart/form-data"
              class="space-y-6">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            {{-- Data utama --}}
            <div class="space-y-5 rounded-2xl border border-zinc-200 bg-white p-6 shadow-xs sm:p-7 dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-base font-extrabold text-zinc-900 dark:text-white">Data utama</h2>

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin.select name="category_id" label="Jenis mesin" :options="$categories->pluck('name', 'id')"
                                    :selected="$machine->category_id" placeholder="— Pilih jenis mesin —" required />

                    <div data-input-warning-host>
                        <x-admin.input name="price" label="Harga PO Mesin (Rp)" required
                                       :value="$machine->price ? number_format((float) $machine->price, 0, '', '') : ''"
                                       type="text" inputmode="numeric" maxlength="15"
                                       data-input-filter="digits"
                                       data-rupiah-preview="pricePreview"
                                       placeholder="450000000"
                                       hint="Masukkan nominal harga dalam Rupiah. Nilai DP 50% dihitung otomatis." />
                        <p class="mt-1.5 text-xs font-medium text-zinc-600">
                            Pratinjau tampilan:
                            <span id="pricePreview" class="font-mono font-bold text-zinc-950 tabular-nums">
                                {{ $machine->price ? \App\Support\InputSanitizer::formatRupiah($machine->price) : '—' }}
                            </span>
                        </p>
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin.input name="name" label="Nama model mesin" :value="$machine->name" required
                                   maxlength="100"
                                   data-input-filter="strict_text"
                                   placeholder="Contoh: Mesin Pulper Kopi Basah"
                                   hint="Maksimal 100 karakter. Tidak boleh sama dengan model mesin lain pada jenis mesin yang sama." />

                    <x-admin.input name="model_code" label="Kode / tipe model" :value="$machine->model_code" required
                                   maxlength="50"
                                   data-input-filter="model_code"
                                   placeholder="Contoh: MDI-PL200"
                                   hint="Maksimal 50 karakter. Hanya huruf, angka, spasi, -, dan /." />
                </div>

                <x-admin.textarea name="function" label="Fungsi mesin" :value="$machine->function" :rows="3" required
                                  maxlength="375"
                                  data-input-filter="strict_text"
                                  hint="Maksimal 375 karakter. Jelaskan kegunaan mesin ini dalam proses pengolahan." />
            </div>

            {{-- Parameter Spesifikasi Mesin --}}
            <div class="space-y-5 rounded-2xl border border-zinc-200 bg-white p-6 shadow-xs sm:p-7 dark:border-slate-800 dark:bg-slate-900">
                <div>
                    <h2 class="text-base font-extrabold text-zinc-900 dark:text-white">Parameter Spesifikasi Mesin</h2>
                    <p class="mt-0.5 text-xs text-zinc-500">Data ini ditampilkan langsung sebagai 5 spesifikasi utama pada halaman detail produk.</p>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    {{-- 1. Kapasitas Produksi --}}
                    <div data-input-warning-host>
                        <label for="capacity_amount" class="mb-1.5 block text-sm font-semibold text-zinc-700 dark:text-gray-300">
                            Kapasitas Produksi <span class="text-red-500">*</span>
                        </label>
                        <div class="flex items-stretch gap-2">
                            <div class="flex flex-1 overflow-hidden rounded-xl border border-zinc-300 bg-white shadow-xs focus-within:border-zinc-900 focus-within:ring-2 focus-within:ring-zinc-200">
                                <input type="text" name="capacity_amount" id="capacity_amount" required
                                       inputmode="numeric" maxlength="10"
                                       data-input-filter="digits"
                                       value="{{ old('capacity_amount', $machine->capacity_amount) }}"
                                       placeholder="Contoh: 60"
                                       class="w-full min-w-0 border-0 bg-transparent px-3.5 py-2.5 text-sm text-zinc-900 outline-none placeholder:text-zinc-400 tabular-nums">
                                <span class="flex shrink-0 items-center border-l border-zinc-200 bg-zinc-50 px-3 text-xs font-semibold text-zinc-600">
                                    kemasan
                                </span>
                            </div>
                            <select name="capacity_unit" id="capacity_unit" aria-label="Satuan waktu kapasitas" required
                                    class="w-28 shrink-0 rounded-xl border border-zinc-300 bg-white px-3 py-2.5 text-sm font-semibold text-zinc-800 shadow-xs outline-none focus:border-zinc-900 focus:ring-2 focus:ring-zinc-200">
                                <option value="menit" @selected(old('capacity_unit', $machine->capacity_unit ?: 'jam') === 'menit')>/menit</option>
                                <option value="jam" @selected(old('capacity_unit', $machine->capacity_unit ?: 'jam') === 'jam')>/jam</option>
                            </select>
                        </div>
                        @error('capacity_amount') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                        @error('capacity_unit') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                        <p class="mt-1.5 text-xs text-zinc-500">Contoh hasil: 60 kemasan/menit atau 200 kemasan/jam.</p>
                    </div>

                    {{-- 2. Daya Penggerak / Listrik --}}
                    <div data-input-warning-host>
                        <label for="power_kw" class="mb-1.5 block text-sm font-semibold text-zinc-700 dark:text-gray-300">
                            Daya Penggerak / Listrik <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <div class="flex overflow-hidden rounded-xl border border-zinc-300 bg-white shadow-xs focus-within:border-zinc-900 focus-within:ring-2 focus-within:ring-zinc-200">
                                <input type="text" name="power_kw" id="power_kw" required
                                       inputmode="decimal" maxlength="8"
                                       data-input-filter="decimal"
                                       value="{{ old('power_kw', $machine->power_kw) }}"
                                       placeholder="1.5"
                                       class="w-full min-w-0 border-0 bg-transparent px-3 py-2.5 text-sm text-zinc-900 outline-none placeholder:text-zinc-400 tabular-nums">
                                <span class="flex shrink-0 items-center border-l border-zinc-200 bg-zinc-50 px-2.5 text-xs font-semibold text-zinc-600">
                                    kW
                                </span>
                            </div>
                            <div class="flex overflow-hidden rounded-xl border border-zinc-300 bg-white shadow-xs focus-within:border-zinc-900 focus-within:ring-2 focus-within:ring-zinc-200">
                                <input type="text" name="power_phase" id="power_phase" required
                                       inputmode="numeric" maxlength="2"
                                       data-input-filter="digits"
                                       value="{{ old('power_phase', $machine->power_phase) }}"
                                       placeholder="1"
                                       class="w-full min-w-0 border-0 bg-transparent px-3 py-2.5 text-sm text-zinc-900 outline-none placeholder:text-zinc-400 tabular-nums">
                                <span class="flex shrink-0 items-center border-l border-zinc-200 bg-zinc-50 px-2.5 text-xs font-semibold text-zinc-600">
                                    phase
                                </span>
                            </div>
                        </div>
                        @error('power_kw') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                        @error('power_phase') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                        <p class="mt-1.5 text-xs text-zinc-500">Gunakan titik (.) untuk angka desimal, misalnya 1.5 untuk 1,5 kW.</p>
                    </div>
                </div>

                {{-- 3. Dimensi Mesin (P × L × T) --}}
                <div data-input-warning-host>
                    <label class="mb-1.5 block text-sm font-semibold text-zinc-700 dark:text-gray-300">
                        Dimensi Mesin (P &times; L &times; T) <span class="text-red-500">*</span>
                    </label>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div class="flex overflow-hidden rounded-xl border border-zinc-300 bg-white shadow-xs focus-within:border-zinc-900 focus-within:ring-2 focus-within:ring-zinc-200">
                            <span class="flex shrink-0 items-center border-r border-zinc-200 bg-zinc-50 px-3 text-xs font-bold text-zinc-500">P</span>
                            <input type="text" name="dimension_length" id="dimension_length" required
                                   inputmode="decimal" maxlength="8"
                                   data-input-filter="decimal"
                                   value="{{ old('dimension_length', $machine->dimension_length) }}"
                                   placeholder="120"
                                   class="w-full min-w-0 border-0 bg-transparent px-3 py-2.5 text-sm text-zinc-900 outline-none placeholder:text-zinc-400 tabular-nums">
                            <span class="flex shrink-0 items-center border-l border-zinc-200 bg-zinc-50 px-2.5 text-xs font-semibold text-zinc-600">cm</span>
                        </div>

                        <div class="flex overflow-hidden rounded-xl border border-zinc-300 bg-white shadow-xs focus-within:border-zinc-900 focus-within:ring-2 focus-within:ring-zinc-200">
                            <span class="flex shrink-0 items-center border-r border-zinc-200 bg-zinc-50 px-3 text-xs font-bold text-zinc-500">L</span>
                            <input type="text" name="dimension_width" id="dimension_width" required
                                   inputmode="decimal" maxlength="8"
                                   data-input-filter="decimal"
                                   value="{{ old('dimension_width', $machine->dimension_width) }}"
                                   placeholder="80"
                                   class="w-full min-w-0 border-0 bg-transparent px-3 py-2.5 text-sm text-zinc-900 outline-none placeholder:text-zinc-400 tabular-nums">
                            <span class="flex shrink-0 items-center border-l border-zinc-200 bg-zinc-50 px-2.5 text-xs font-semibold text-zinc-600">cm</span>
                        </div>

                        <div class="flex overflow-hidden rounded-xl border border-zinc-300 bg-white shadow-xs focus-within:border-zinc-900 focus-within:ring-2 focus-within:ring-zinc-200">
                            <span class="flex shrink-0 items-center border-r border-zinc-200 bg-zinc-50 px-3 text-xs font-bold text-zinc-500">T</span>
                            <input type="text" name="dimension_height" id="dimension_height" required
                                   inputmode="decimal" maxlength="8"
                                   data-input-filter="decimal"
                                   value="{{ old('dimension_height', $machine->dimension_height) }}"
                                   placeholder="150"
                                   class="w-full min-w-0 border-0 bg-transparent px-3 py-2.5 text-sm text-zinc-900 outline-none placeholder:text-zinc-400 tabular-nums">
                            <span class="flex shrink-0 items-center border-l border-zinc-200 bg-zinc-50 px-2.5 text-xs font-semibold text-zinc-600">cm</span>
                        </div>
                    </div>
                    @error('dimension_length') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    @error('dimension_width') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    @error('dimension_height') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    {{-- 4. Bobot Mesin --}}
                    <div data-input-warning-host>
                        <label for="weight_amount" class="mb-1.5 block text-sm font-semibold text-zinc-700 dark:text-gray-300">
                            Bobot Mesin <span class="text-red-500">*</span>
                        </label>
                        <div class="flex overflow-hidden rounded-xl border border-zinc-300 bg-white shadow-xs focus-within:border-zinc-900 focus-within:ring-2 focus-within:ring-zinc-200">
                            <input type="text" name="weight_amount" id="weight_amount" required
                                   inputmode="decimal" maxlength="10"
                                   data-input-filter="decimal"
                                   value="{{ old('weight_amount', $machine->weight_amount) }}"
                                   placeholder="Contoh: 250"
                                   class="w-full min-w-0 border-0 bg-transparent px-3.5 py-2.5 text-sm text-zinc-900 outline-none placeholder:text-zinc-400 tabular-nums">
                            <span class="flex shrink-0 items-center border-l border-zinc-200 bg-zinc-50 px-3 text-xs font-semibold text-zinc-600">
                                kg
                            </span>
                        </div>
                        @error('weight_amount') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- 5. Material Kontak Produk --}}
                    <x-admin.input name="material" label="Material Kontak Produk" required
                                   :value="$machine->material"
                                   maxlength="200"
                                   data-input-filter="strict_text"
                                   placeholder="Contoh: Stainless Steel SUS 304 Food Grade" />
                </div>
            </div>

            {{-- Spesifikasi & deskripsi lengkap --}}
            <div class="space-y-5 rounded-2xl border border-zinc-200 bg-white p-6 shadow-xs sm:p-7 dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-base font-extrabold text-zinc-900 dark:text-white">Deskripsi &amp; Catatan Spesifikasi Tambahan</h2>

                <div class="grid gap-6 md:grid-cols-2">
                    <x-admin.textarea name="description" label="Deskripsi lengkap" :value="$machine->description" :rows="7" required
                                      maxlength="500"
                                      data-input-filter="strict_text"
                                      placeholder="Tuliskan deskripsi lengkap mengenai keunggulan, material, dan detail mesin..."
                                      hint="Maksimal 500 karakter. Satu baris kosong memisahkan paragraf pada halaman detail produk." />

                    <x-admin.textarea name="specifications" label="Catatan spesifikasi tambahan" :value="$machine->specifications" :rows="7" required
                                      maxlength="375"
                                      data-input-filter="strict_text"
                                      placeholder="Jumlah sekat: 3 tingkat&#10;Pembalikan: Manual&#10;Drainase: Lubang bawah dengan kasa"
                                      hint="Maksimal 375 karakter. Satu baris satu spesifikasi, format: Label: Nilai." />
                </div>
            </div>

            {{-- Foto utama --}}
            <div class="space-y-5 rounded-2xl border border-stone-200 bg-white p-6 shadow-sm sm:p-7  dark:border-slate-700 dark:bg-slate-900">
                <h2 class="text-base font-extrabold text-stone-900 dark:text-white">Foto mesin</h2>

                <x-admin.file name="main_image" label="Foto utama mesin" :current="$machine->mainImageUrl()" :required="!$isEdit"
                              hint="Format JPG, PNG, atau WEBP. Maksimal 6 MB. Disarankan rasio 4:3." />

                <p class="text-xs text-stone-500 dark:text-gray-400">
                    Model mesin yang disimpan langsung tampil di website dan diurutkan otomatis paling belakang.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit"
                        class="rounded-xl bg-brand-700 px-6 py-2.5 text-sm font-bold text-white transition hover:bg-brand-800">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Model Mesin' }}
                </button>

                <a href="{{ route('admin.machines.index') }}"
                   class="rounded-xl border border-stone-300 px-5 py-2.5 text-sm font-bold text-stone-600 transition hover:bg-stone-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                    Batal
                </a>

                @if ($isEdit)
                    <a href="{{ route('products.show', $machine) }}" target="_blank"
                       class="text-sm font-bold text-brand-700 hover:text-brand-900">
                        Lihat di website &rarr;
                    </a>
                @endif
            </div>
        </form>
    </div>
@endsection