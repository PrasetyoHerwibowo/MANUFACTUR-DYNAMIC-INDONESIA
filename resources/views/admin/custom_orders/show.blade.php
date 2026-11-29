@extends('layouts.admin')

@section('title', 'Detail Custom Order ' . $customOrder->rfq_code)
@section('page_title', 'Detail Custom Order')
@section('page_subtitle', 'Review spesifikasi permintaan custom dan tetapkan harga penawaran final')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.custom_orders.index') }}"
           class="inline-flex items-center gap-2 text-xs font-bold text-gray-600 hover:text-coffee-600 dark:text-gray-300">
            <i class="fas fa-arrow-left"></i> Kembali ke Daftar Custom Order
        </a>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200">
            {{ session('status') }}
        </div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800 dark:border-red-800 dark:bg-red-900/30 dark:text-red-200">
            {{ session('error') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Kiri: Detail Permintaan Customer --}}
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-4 dark:border-gray-700">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="font-mono text-xl font-extrabold text-gray-900 dark:text-white">{{ $customOrder->rfq_code }}</h2>
                            <span class="rounded-md bg-purple-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-purple-800 dark:bg-purple-900/40 dark:text-purple-300">
                                Custom Order
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Diajukan pada {{ $customOrder->created_at->format('d M Y, H:i') }} WIB</p>
                    </div>
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-bold text-gray-800 dark:bg-gray-700 dark:text-gray-200">
                        {{ $customOrder->statusLabel() }}
                    </span>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="rounded-xl bg-gray-50 p-3.5 dark:bg-gray-900/40">
                        <p class="text-[11px] font-bold uppercase text-gray-400">Jenis / Mesin Dasar</p>
                        <p class="mt-1 font-bold text-gray-900 dark:text-white">{{ $customOrder->machine_name }}</p>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-3.5 dark:bg-gray-900/40">
                        <p class="text-[11px] font-bold uppercase text-gray-400">Jumlah Unit</p>
                        <p class="mt-1 font-bold text-gray-900 dark:text-white">{{ $customOrder->quantity }} Unit</p>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-3.5 dark:bg-gray-900/40">
                        <p class="text-[11px] font-bold uppercase text-gray-400">Kapasitas yang Diinginkan</p>
                        <p class="mt-1 font-bold text-gray-900 dark:text-white">{{ $customOrder->desired_capacity }}</p>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-3.5 dark:bg-gray-900/40">
                        <p class="text-[11px] font-bold uppercase text-gray-400">Ukuran / Dimensi Mesin</p>
                        <p class="mt-1 font-bold text-gray-900 dark:text-white">{{ $customOrder->desired_dimension ?: 'Menyesuaikan rekomendasi pabrik' }}</p>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-3.5 dark:bg-gray-900/40">
                        <p class="text-[11px] font-bold uppercase text-gray-400">Sumber Daya</p>
                        <p class="mt-1 font-bold text-gray-900 dark:text-white">{{ $customOrder->power_source }}</p>
                    </div>
                    <div class="min-w-0 rounded-xl bg-gray-50 p-3.5 dark:bg-gray-900/40">
                        <p class="text-[11px] font-bold uppercase text-gray-400">Pelanggan</p>
                        <p class="mt-1 break-words font-bold text-gray-900 dark:text-white">{{ $customOrder->customer?->company ?? 'Mitra Pelanggan' }}</p>
                        <p class="break-words text-xs text-gray-500">{{ $customOrder->customer?->name ?? '-' }} · {{ $customOrder->customer?->phone ?? '-' }}</p>
                    </div>
                </div>

                @if ($customOrder->delivery_address)
                    <div class="mt-4 min-w-0 rounded-xl bg-gray-50 p-3.5 dark:bg-gray-900/40">
                        <p class="text-[11px] font-bold uppercase text-gray-400">Alamat Pengiriman / Workshop</p>
                        <p class="mt-1 break-words text-sm text-gray-800 dark:text-gray-200">{{ $customOrder->delivery_address }}</p>
                    </div>
                @endif

                <div class="mt-4 min-w-0 rounded-xl bg-gray-50 p-3.5 dark:bg-gray-900/40">
                    <p class="text-[11px] font-bold uppercase text-gray-400">Catatan Tambahan Customer</p>
                    <p class="mt-1 break-words whitespace-pre-line text-sm text-gray-800 dark:text-gray-200">{{ $customOrder->notes ?: '-' }}</p>
                </div>

                @if ($customOrder->admin_notes)
                    <div class="mt-4 rounded-xl border border-purple-200 bg-purple-50/70 p-3.5 dark:border-purple-800 dark:bg-purple-900/20">
                        <p class="text-[11px] font-bold uppercase text-purple-700 dark:text-purple-300">
                            <i class="fas fa-tools mr-1"></i> Catatan Teknis / Rincian Penawaran Admin
                        </p>
                        <p class="mt-1 whitespace-pre-line text-sm text-gray-800 dark:text-gray-100">{{ $customOrder->admin_notes }}</p>
                    </div>
                @endif

                @if ($customOrder->attachment_path)
                    <div class="mt-4 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                        <p class="mb-2 text-xs font-bold uppercase text-gray-500">Lampiran Sketsa / Referensi Customer</p>
                        @if (str_ends_with(strtolower($customOrder->attachment_path), '.pdf'))
                            <a href="{{ $customOrder->attachment_path }}" target="_blank"
                               class="inline-flex items-center gap-2 rounded-lg bg-red-50 px-3 py-2 text-xs font-bold text-red-700 hover:bg-red-100">
                                <i class="fas fa-file-pdf"></i> Buka Dokumen Lampiran PDF
                            </a>
                        @else
                            <a href="{{ $customOrder->attachment_path }}" target="_blank">
                                <img src="{{ $customOrder->attachment_path }}" alt="Lampiran Custom Order"
                                     class="max-h-72 rounded-xl border border-gray-200 object-contain">
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- Kanan: Form Penetapan Harga oleh Admin --}}
        <div class="space-y-5">
            @if ($customOrder->order)
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 dark:border-emerald-800 dark:bg-emerald-900/20">
                    <h3 class="text-sm font-extrabold text-emerald-900 dark:text-emerald-200">
                        <i class="fas fa-check-circle mr-1"></i> Sudah Menjadi Pesanan (PO)
                    </h3>
                    <p class="mt-1 text-xs text-emerald-700 dark:text-emerald-300">
                        Customer menyetujui penawaran <strong class="tabular-nums">{{ \App\Support\InputSanitizer::formatRupiah($customOrder->quoted_price) }}</strong>.
                    </p>
                    <a href="{{ route('admin.orders.show', $customOrder->order) }}"
                       class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-700">
                        <i class="fas fa-file-invoice-dollar"></i> Buka Pesanan {{ $customOrder->order->order_code }}
                    </a>
                </div>
            @else
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-700 dark:bg-gray-800">
                    <h3 class="text-sm font-extrabold text-gray-900 dark:text-white">
                        <i class="fas fa-tags mr-1 text-coffee-600"></i> Tetapkan Harga Penawaran
                    </h3>
                    <p class="mt-1 text-xs text-gray-500">
                        Harga penawaran ini akan tampil di aplikasi mobile customer. Jika customer setuju, sistem otomatis membuat PO dengan DP 50%.
                    </p>

                    <form method="POST" action="{{ route('admin.custom_orders.quote', $customOrder) }}" class="mt-4 space-y-4">
                        @csrf
                        @method('PUT')
                        <div data-input-warning-host>
                            <label for="quoted_price" class="mb-1 block text-xs font-bold text-gray-700 dark:text-gray-300">
                                Harga Penawaran Total (Rp)
                            </label>
                            <input type="text" name="quoted_price" id="quoted_price" inputmode="numeric" maxlength="15" required
                                   data-input-filter="digits"
                                   data-rupiah-preview="quotePreview"
                                   value="{{ old('quoted_price', $customOrder->quoted_price ? number_format((float) $customOrder->quoted_price, 0, '', '') : '') }}"
                                   placeholder="Contoh: 45000000"
                                   class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm font-bold tabular-nums outline-none focus:border-coffee-500 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                            <p class="mt-1.5 text-xs font-medium text-zinc-600">
                                Pratinjau penawaran:
                                <span id="quotePreview" class="font-mono font-bold text-zinc-950 tabular-nums">
                                    {{ $customOrder->quoted_price ? \App\Support\InputSanitizer::formatRupiah($customOrder->quoted_price) : '—' }}
                                </span>
                            </p>
                            @error('quoted_price')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="admin_notes" class="mb-1 block text-xs font-bold text-gray-700 dark:text-gray-300">
                                Catatan Teknis / Rincian Penawaran (Opsional)
                            </label>
                            <textarea name="admin_notes" id="admin_notes" rows="4" maxlength="1000"
                                      data-input-filter="strict_text"
                                      placeholder="Contoh: Material SUS 304 2mm, motor 3HP, estimasi pengerjaan 21 hari kerja, garansi 2 tahun."
                                      class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-coffee-500 dark:border-gray-600 dark:bg-gray-900 dark:text-white">{{ old('admin_notes', $customOrder->admin_notes) }}</textarea>
                        </div>

                        <button type="submit"
                                class="w-full rounded-xl bg-coffee-600 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-coffee-700">
                            <i class="fas fa-paper-plane mr-1"></i>
                            {{ $customOrder->quoted_price ? 'Perbarui Harga Penawaran' : 'Kirim Harga Penawaran ke Customer' }}
                        </button>
                    </form>
                </div>

                <div class="rounded-2xl border border-red-200 bg-white p-5 dark:border-red-900/40 dark:bg-gray-800">
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-red-600">Tolak Pengajuan</h4>
                    <form method="POST" action="{{ route('admin.custom_orders.reject', $customOrder) }}" class="mt-3 space-y-3">
                        @csrf
                        @method('PUT')
                        <textarea name="admin_notes" rows="2" maxlength="500" required
                                  data-input-filter="strict_text"
                                  placeholder="Tulis alasan penolakan untuk customer..."
                                  class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs outline-none focus:border-red-500 dark:border-gray-600 dark:bg-gray-900 dark:text-white"></textarea>
                        <button type="submit"
                                class="w-full rounded-xl border border-red-300 bg-red-50 py-2 text-xs font-bold text-red-700 hover:bg-red-100 dark:border-red-800 dark:bg-red-950/40 dark:text-red-300">
                            Tolak Custom Order
                        </button>
                    </form>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.custom_orders.destroy', $customOrder) }}"
                  onsubmit="return confirm('Hapus arsip custom order ini?')">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="w-full rounded-xl border border-gray-300 py-2 text-xs font-bold text-gray-500 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-400">
                    <i class="fas fa-trash-alt mr-1"></i> Hapus Arsip
                </button>
            </form>
        </div>
    </div>
@endsection
