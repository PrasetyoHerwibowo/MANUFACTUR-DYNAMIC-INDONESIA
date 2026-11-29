@extends('layouts.admin')

@section('title', 'Pelanggan')
@section('page_title', 'Pelanggan')
@section('page_subtitle', 'Data pelanggan terdaftar beserta riwayat pesanannya')

@section('content')
    {{-- Ringkasan pelanggan --}}
    <div class="mb-6 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat-card
            label="Total Pelanggan"
            :value="number_format($stats['total'], 0, ',', '.')"
            icon="fas fa-users"
            gradient="stat-card-gradient-1"
            note="Terdaftar di sistem" />

        <x-admin.stat-card
            label="Pelanggan Baru"
            :value="number_format($stats['baru'], 0, ',', '.')"
            icon="fas fa-user-plus"
            gradient="stat-card-gradient-2"
            note="Bulan ini" />

        <x-admin.stat-card
            label="Pelanggan Berpesanan"
            :value="number_format($stats['berpesanan'], 0, ',', '.')"
            icon="fas fa-user-check"
            gradient="stat-card-gradient-4"
            note="Pernah memesan" />

        <x-admin.stat-card
            label="Nilai Pembayaran Lunas"
            :value="\App\Support\InputSanitizer::formatRupiah($stats['nilai_lunas'])"
            icon="fas fa-hand-holding-usd"
            gradient="stat-card-gradient-4"
            note="Seluruh pelanggan" />
    </div>

    {{-- Pencarian & tombol tambah pelanggan --}}
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" action="{{ route('admin.customers.index') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <label for="q" class="mb-1 block text-xs font-semibold text-gray-500 dark:text-gray-400">Cari</label>
                <input type="text" name="q" id="q" value="{{ request('q') }}"
                       placeholder="Nama / email / telepon / kode pelanggan"
                       class="w-72 rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-coffee-500 focus:ring-2 focus:ring-coffee-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
            </div>

            <button type="submit" class="rounded-xl bg-gray-800 px-4 py-2 text-sm font-bold text-white transition hover:bg-gray-700">
                Cari
            </button>

            @if (request()->filled('q'))
                <a href="{{ route('admin.customers.index') }}"
                   class="rounded-xl border border-gray-300 px-4 py-2 text-sm font-bold text-gray-600 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-800">
                    Reset
                </a>
            @endif
        </form>


    </div>

    <div class="glass-card overflow-hidden rounded-2xl shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                <thead class="bg-gray-50 text-left text-xs font-bold uppercase tracking-wide text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                    <tr>
                        <th class="px-5 py-3.5">Nama Pelanggan</th>
                        <th class="px-5 py-3.5">Kontak</th>
                        <th class="hidden px-5 py-3.5 lg:table-cell">Alamat</th>
                        <th class="px-5 py-3.5 text-center">Pesanan</th>
                        <th class="hidden px-5 py-3.5 xl:table-cell">Total Lunas</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @forelse ($customers as $customer)
                        <tr class="align-top transition hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-zinc-900 text-xs font-bold text-white">
                                        {{ $customer->initials() }}
                                    </div>

                                    <div class="min-w-0">
                                        <a href="{{ route('admin.customers.show', $customer) }}"
                                           title="{{ $customer->name }}"
                                           class="block max-w-[220px] truncate font-semibold text-gray-800 transition hover:text-coffee-600 dark:text-gray-100 dark:hover:text-coffee-400">
                                            {{ $customer->name }}
                                        </a>
                                        <span class="block font-mono text-[10px] text-gray-400">{{ $customer->customer_code }}</span>
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-3.5">
                                <p class="max-w-[220px] truncate text-xs font-semibold text-gray-700 dark:text-gray-200" title="{{ $customer->email }}">{{ $customer->email }}</p>
                                <p class="max-w-[220px] truncate text-xs text-gray-500 tabular-nums dark:text-gray-400" title="{{ $customer->phone ?: '—' }}">{{ $customer->phone ?: '—' }}</p>
                            </td>

                            <td class="hidden px-5 py-3.5 text-xs text-gray-600 dark:text-gray-300 lg:table-cell">
                                <p class="max-w-[240px] truncate" title="{{ $customer->fullAddress() }}">{{ $customer->fullAddress() }}</p>

                                @if ($customer->company)
                                    <span class="block max-w-[240px] truncate text-[10px] text-gray-400" title="{{ $customer->company }}">{{ $customer->company }}</span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex min-w-8 items-center justify-center rounded-full bg-coffee-100 px-2.5 py-1 text-xs font-bold text-coffee-700 tabular-nums dark:bg-coffee-500/15 dark:text-coffee-300">
                                    {{ $customer->orders_count }}
                                </span>

                                @if ($customer->last_order_at)
                                    <span class="mt-1 block text-[10px] text-gray-400">Terakhir {{ $customer->last_order_at->format('d M Y') }}</span>
                                @endif
                            </td>

                            <td class="hidden whitespace-nowrap px-5 py-3.5 font-semibold text-gray-800 tabular-nums dark:text-gray-100 xl:table-cell">
                                {{ \App\Support\InputSanitizer::formatRupiah($customer->total_lunas ?? 0) }}
                            </td>

                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <a href="{{ route('admin.customers.show', $customer) }}"
                                       class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-bold text-zinc-700 transition hover:bg-zinc-100">
                                        Detail
                                    </a>

                                    @if ($customer->orders_count === 0)
                                        <form method="POST" action="{{ route('admin.customers.destroy', $customer) }}"
                                              data-confirm="Hapus pelanggan {{ $customer->name }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-bold text-red-600 transition hover:bg-red-50 dark:border-red-500/40 dark:text-red-300 dark:hover:bg-red-500/10">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <i aria-hidden="true" class="fas fa-users mb-3 text-4xl text-gray-300 dark:text-gray-600"></i>
                                <p class="text-sm font-semibold text-gray-600 dark:text-gray-300">Belum ada pelanggan yang sesuai.</p>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    Tambahkan pelanggan terlebih dahulu sebelum membuat pesanan.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($customers->hasPages())
            <div class="border-t border-gray-200 bg-gray-50 px-5 py-4 dark:border-gray-700 dark:bg-gray-800">
                {{ $customers->links() }}
            </div>
        @endif
    </div>

    <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">
        <i aria-hidden="true" class="fas fa-info-circle mr-1 text-coffee-500"></i>
        Pelanggan yang sudah memiliki riwayat pesanan tidak dapat dihapus.
    </p>
@endsection
