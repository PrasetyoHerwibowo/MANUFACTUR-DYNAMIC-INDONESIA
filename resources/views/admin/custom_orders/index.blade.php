@extends('layouts.admin')

@section('title', 'Custom Order (RFQ)')
@section('page_title', 'Custom Order (RFQ)')
@section('page_subtitle', 'Kelola permintaan mesin custom dari customer & tetapkan harga penawaran resmi')

@section('content')
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 p-5 text-white shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-white/80">Total Pengajuan</p>
            <p class="mt-2 text-3xl font-extrabold">{{ $stats['total'] }}</p>
            <p class="mt-1 text-xs text-white/80">Semua permintaan custom</p>
        </div>
        <div class="rounded-2xl bg-gradient-to-br from-sky-500 to-blue-600 p-5 text-white shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-white/80">Penawaran Dikirim</p>
            <p class="mt-2 text-3xl font-extrabold">{{ $stats['quoted'] }}</p>
            <p class="mt-1 text-xs text-white/80">Menunggu persetujuan customer</p>
        </div>
        <div class="rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 p-5 text-white shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-white/80">Disetujui (Jadi PO)</p>
            <p class="mt-2 text-3xl font-extrabold">{{ $stats['accepted'] }}</p>
            <p class="mt-1 text-xs text-white/80">Masuk ke pesanan DP 50%</p>
        </div>
    </div>

    <div class="mb-5 rounded-2xl border border-gray-200 bg-white p-4 shadow-xs dark:border-gray-700 dark:bg-gray-800">
        <form method="GET" action="{{ route('admin.custom_orders.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-3">
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="Cari kode RFQ / jenis mesin / kapasitas / customer..."
                   class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-coffee-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
            <select name="status"
                    class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-coffee-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                <option value="">Semua Status</option>
                @foreach ($statusLabels as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit"
                        class="flex-1 rounded-xl bg-coffee-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-coffee-700">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
                @if (request()->hasAny(['q', 'status']))
                    <a href="{{ route('admin.custom_orders.index') }}"
                       class="rounded-xl border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xs dark:border-gray-700 dark:bg-gray-800">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-900/50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase text-gray-500">Kode RFQ</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase text-gray-500">Pelanggan</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase text-gray-500">Spesifikasi Custom</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase text-gray-500">Harga Penawaran</th>
                        <th class="px-4 py-3 text-left text-xs font-bold uppercase text-gray-500">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-bold uppercase text-gray-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($customOrders as $co)
                        @php
                            $badge = match ($co->status) {
                                'pending' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
                                'quoted' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
                                'accepted' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
                                'rejected' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
                                default => 'bg-gray-100 text-gray-800',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-3.5">
                                <div class="flex flex-col gap-1">
                                    <span class="font-mono font-bold text-gray-900 dark:text-white">{{ $co->rfq_code }}</span>
                                    <span class="inline-flex w-fit items-center rounded-md bg-purple-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-purple-800 dark:bg-purple-900/40 dark:text-purple-300">
                                        Custom Order
                                    </span>
                                    <span class="text-[11px] text-gray-400">{{ $co->created_at->format('d M Y H:i') }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-gray-900 dark:text-white">{{ $co->customer?->company ?? 'Mitra Pelanggan' }}</p>
                                <p class="text-xs text-gray-500">{{ $co->customer?->name ?? '-' }} · {{ $co->customer?->phone ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-gray-900 dark:text-white">{{ $co->machine_name }} ({{ $co->quantity }} unit)</p>
                                <p class="text-xs text-gray-500">Kapasitas: <strong>{{ $co->desired_capacity }}</strong> · Daya: {{ $co->power_source }}</p>
                                @if ($co->desired_dimension)
                                    <p class="text-xs text-gray-500">Ukuran: {{ $co->desired_dimension }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                @if ($co->quoted_price)
                                    <span class="font-bold text-emerald-700 dark:text-emerald-400">
                                        Rp {{ number_format((float) $co->quoted_price, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-xs italic text-amber-600 dark:text-amber-400">Belum ditetapkan</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $badge }}">
                                    {{ $co->statusLabel() }}
                                </span>
                                @if ($co->order)
                                    <div class="mt-1">
                                        <a href="{{ route('admin.orders.show', $co->order) }}" class="font-mono text-[11px] font-semibold text-coffee-600 hover:underline">
                                            PO: {{ $co->order->order_code }}
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <a href="{{ route('admin.custom_orders.show', $co) }}"
                                   class="inline-flex items-center gap-1.5 rounded-lg bg-coffee-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-coffee-700">
                                    <i class="fas fa-eye"></i> Detail & Harga
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                Belum ada pengajuan Custom Order dari customer.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($customOrders->hasPages())
            <div class="border-t border-gray-200 px-4 py-3 dark:border-gray-700">
                {{ $customOrders->links() }}
            </div>
        @endif
    </div>
@endsection
