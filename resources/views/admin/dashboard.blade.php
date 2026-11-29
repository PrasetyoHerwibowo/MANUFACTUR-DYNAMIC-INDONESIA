@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')
@section('page_subtitle', 'Ringkasan penjualan dan operasional ' . $company->name)

@php
    /** Warna industrial monochrome untuk donat chart dan dot list. */
    $categoryColors = ['#09090b', '#52525b', '#71717a', '#3f3f46', '#27272a', '#a1a1aa'];
    $categoryStyles = [
        ['dot' => 'bg-zinc-950', 'tint' => 'bg-zinc-100 text-zinc-900'],
        ['dot' => 'bg-zinc-600', 'tint' => 'bg-zinc-100/80 text-zinc-800'],
        ['dot' => 'bg-zinc-500', 'tint' => 'bg-zinc-50 text-zinc-800'],
        ['dot' => 'bg-zinc-700', 'tint' => 'bg-zinc-50 text-zinc-700'],
    ];
@endphp

@section('content')
    <div class="page active animate-fade-in" id="page-dashboard">
        {{-- Banner Notifikasi Layanan Purna Jual (Booking Servis & Klaim Garansi Masuk) --}}
        @if (($pendingServices ?? 0) > 0 || ($pendingWarranties ?? 0) > 0)
            <div class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                @if (($pendingServices ?? 0) > 0)
                    <div class="flex items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50/80 p-4 shadow-sm">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-600 text-white shadow-sm">
                                <i class="fas fa-wrench text-sm"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-amber-950">{{ $pendingServices }} Booking Servis Menunggu Verifikasi</h3>
                                <p class="text-xs text-amber-800">Pelanggan mengajukan jadwal kunjungan perawatan &amp; teknisi.</p>
                            </div>
                        </div>
                        <a href="{{ route('admin.services.index', ['status' => 'menunggu_verifikasi']) }}"
                           class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-zinc-950 px-3.5 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-zinc-800">
                            Verifikasi <i class="fas fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                @endif

                @if (($pendingWarranties ?? 0) > 0)
                    <div class="flex items-center justify-between gap-3 rounded-2xl border border-red-200 bg-red-50/80 p-4 shadow-sm">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-600 text-white shadow-sm">
                                <i class="fas fa-shield-alt text-sm"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-red-950">{{ $pendingWarranties }} Klaim Garansi Menunggu Pemeriksaan</h3>
                                <p class="text-xs text-red-800">Periksa bukti kerusakan fisik mesin yang diunggah pelanggan.</p>
                            </div>
                        </div>
                        <a href="{{ route('admin.warranties.index', ['status' => 'dalam_peninjauan']) }}"
                           class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-zinc-950 px-3.5 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-zinc-800">
                            Periksa Bukti <i class="fas fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                @endif
            </div>
        @endif

        {{-- Grid Utama Dashboard: Grafik Penjualan (8 kolom) + Distribusi Unit (4 kolom) --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">

            {{-- Kiri: Grafik Penjualan Sederhana (6 Bulan Terakhir) --}}
            <div class="glass-card min-w-0 overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm lg:col-span-8">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-200 px-5 py-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-zinc-950 text-white shadow-sm">
                            <i aria-hidden="true" class="fas fa-chart-line text-xs"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-zinc-950">Grafik Penjualan</h2>
                            <p class="text-xs text-zinc-500">Tren pendapatan dan jumlah pesanan 6 bulan terakhir</p>
                        </div>
                    </div>
                    <a href="{{ route('admin.orders.index') }}"
                       class="text-xs font-semibold text-zinc-700 transition hover:text-zinc-950">
                        Lihat Pesanan &rarr;
                    </a>
                </div>

                {{-- Ringkasan Singkat Penjualan --}}
                <div class="grid grid-cols-1 divide-y divide-zinc-200/80 border-b border-zinc-200 bg-zinc-50/50 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                    <div class="px-5 py-3.5">
                        <span class="text-xs font-medium text-zinc-500">Total Penjualan (6 Bulan)</span>
                        <p class="mt-1 text-lg font-extrabold text-zinc-950 tabular-nums">
                            {{ \App\Support\InputSanitizer::formatRupiah($salesSummary['total_revenue'] ?? 0) }}
                        </p>
                    </div>
                    <div class="px-5 py-3.5">
                        <span class="text-xs font-medium text-zinc-500">Penjualan Bulan Ini</span>
                        <p class="mt-1 text-lg font-extrabold text-zinc-950 tabular-nums">
                            {{ \App\Support\InputSanitizer::formatRupiah($salesSummary['this_month_revenue'] ?? 0) }}
                        </p>
                    </div>
                    <div class="px-5 py-3.5">
                        <span class="text-xs font-medium text-zinc-500">Total Transaksi</span>
                        <p class="mt-1 text-lg font-extrabold text-zinc-950 tabular-nums">
                            {{ number_format($salesSummary['total_orders'] ?? 0, 0, ',', '.') }}
                            <span class="text-xs font-semibold text-zinc-500">({{ $salesSummary['paid_orders'] ?? 0 }} lunas)</span>
                        </p>
                    </div>
                </div>

                {{-- Kanvas Grafik Penjualan --}}
                <div class="p-5">
                    <div class="chart-container relative h-72 w-full">
                        <canvas id="adminSalesChart"
                                data-labels='@json($salesChart['labels'] ?? [])'
                                data-revenues='@json($salesChart['revenues'] ?? [])'
                                data-orders='@json($salesChart['orders'] ?? [])'></canvas>
                    </div>
                </div>
            </div>

            {{-- Kanan: Distribusi Unit per Jenis Mesin --}}
            <div class="glass-card flex min-w-0 flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm lg:col-span-4">
                <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4">
                    <div>
                        <h3 class="text-sm font-bold text-zinc-950">Distribusi Unit Mesin</h3>
                        <p class="text-xs text-zinc-500">Proporsi model per seri produksi</p>
                    </div>
                    <a href="{{ route('admin.machines.index') }}"
                       class="text-xs font-semibold text-zinc-700 transition hover:text-zinc-950">
                        Semua Model &rarr;
                    </a>
                </div>

                <div class="flex flex-1 flex-col justify-center p-5">
                    @if ($categoryChart->sum('machines_count') > 0)
                        <div class="chart-container relative mx-auto h-44 w-44">
                            <canvas id="adminCategoryChart"
                                    data-labels='@json($categoryChart->pluck('name'))'
                                    data-counts='@json($categoryChart->pluck('machines_count'))'
                                    data-colors='@json($categoryColors)'></canvas>
                        </div>

                        <div class="mt-5 space-y-2">
                            @foreach ($categoryChart as $index => $kategori)
                                @php $style = $categoryStyles[$index % count($categoryStyles)]; @endphp
                                <div class="flex items-center justify-between rounded-lg px-3 py-2 {{ $style['tint'] }}">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $style['dot'] }}"></span>
                                        <span class="truncate text-xs font-semibold">{{ $kategori->name }}</span>
                                    </div>
                                    <span class="ml-2 shrink-0 text-xs font-bold tabular-nums">{{ $kategori->machines_count }} unit</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="flex h-44 flex-col items-center justify-center gap-2 rounded-xl bg-zinc-50 text-center">
                            <i aria-hidden="true" class="fas fa-chart-pie text-xl text-zinc-400"></i>
                            <p class="text-xs text-zinc-500">Belum ada model mesin yang tercatat.</p>
                            <a href="{{ route('admin.machines.create') }}" class="text-xs font-semibold text-zinc-900 hover:underline">
                                Tambah model mesin &rarr;
                            </a>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            function formatRupiah(value) {
                const n = Math.round(Number(value) || 0);
                return 'Rp' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            }

            function formatShortRupiah(value) {
                const n = Number(value) || 0;
                if (n >= 1000000000) return 'Rp' + (n / 1000000000).toFixed(1).replace('.', ',') + ' M';
                if (n >= 1000000) return 'Rp' + (n / 1000000).toFixed(0) + ' jt';
                if (n >= 1000) return 'Rp' + (n / 1000).toFixed(0) + ' rb';
                return 'Rp' + n;
            }

            window.initAdminDashboardCharts = function initDashboardCharts() {
                if (typeof Chart === 'undefined') {
                    setTimeout(initDashboardCharts, 50);
                    return;
                }

                // 1. Grafik Penjualan (Line/Area Chart)
                const salesCanvas = document.getElementById('adminSalesChart');

                if (salesCanvas) {
                    const existingSales = Chart.getChart(salesCanvas);
                    if (existingSales) existingSales.destroy();

                    const salesLabels = JSON.parse(salesCanvas.dataset.labels || '[]');
                    const salesRevenues = JSON.parse(salesCanvas.dataset.revenues || '[]');
                    const salesOrders = JSON.parse(salesCanvas.dataset.orders || '[]');
                    const ctx = salesCanvas.getContext('2d');
                    const gradient = ctx.createLinearGradient(0, 0, 0, 260);
                    gradient.addColorStop(0, 'rgba(24, 24, 27, 0.14)');
                    gradient.addColorStop(1, 'rgba(24, 24, 27, 0.00)');

                    new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: salesLabels,
                            datasets: [{
                                label: 'Pendapatan',
                                data: salesRevenues,
                                borderColor: '#18181b',
                                backgroundColor: gradient,
                                borderWidth: 2.5,
                                fill: true,
                                tension: 0.35,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                pointBackgroundColor: '#ffffff',
                                pointBorderColor: '#18181b',
                                pointBorderWidth: 2,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: 'rgba(9, 9, 11, 0.95)',
                                    padding: 12,
                                    cornerRadius: 10,
                                    titleFont: { size: 12, weight: '700', family: 'Plus Jakarta Sans' },
                                    bodyFont: { size: 12, family: 'Plus Jakarta Sans' },
                                    callbacks: {
                                        label: function (ctx) {
                                            const idx = ctx.dataIndex;
                                            const qty = salesOrders[idx] ?? 0;
                                            return [
                                                'Pendapatan: ' + formatRupiah(ctx.parsed.y),
                                                'Pesanan: ' + qty + ' transaksi',
                                            ];
                                        },
                                    },
                                },
                            },
                            scales: {
                                x: {
                                    grid: { display: false },
                                    ticks: {
                                        color: '#52525b',
                                        font: { size: 11, weight: '600', family: 'Plus Jakarta Sans' },
                                    },
                                },
                                y: {
                                    beginAtZero: true,
                                    grid: { color: '#f4f4f5' },
                                    border: { display: false },
                                    ticks: {
                                        color: '#52525b',
                                        font: { size: 11, family: 'Plus Jakarta Sans' },
                                        callback: (val) => formatShortRupiah(val),
                                    },
                                },
                            },
                        },
                    });
                }

                // 2. Grafik Distribusi Unit Mesin (Doughnut)
                const categoryCanvas = document.getElementById('adminCategoryChart');

                if (categoryCanvas) {
                    const existingCat = Chart.getChart(categoryCanvas);
                    if (existingCat) existingCat.destroy();

                    const categoryLabels = JSON.parse(categoryCanvas.dataset.labels || '[]');
                    const categoryCounts = JSON.parse(categoryCanvas.dataset.counts || '[]');
                    const categoryColors = JSON.parse(categoryCanvas.dataset.colors || '[]');

                    if (categoryCounts.length > 0) {
                        new Chart(categoryCanvas.getContext('2d'), {
                            type: 'doughnut',
                            data: {
                                labels: categoryLabels,
                                datasets: [{
                                    data: categoryCounts,
                                    backgroundColor: categoryColors.slice(0, categoryCounts.length),
                                    borderWidth: 0,
                                    hoverOffset: 6,
                                }],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '72%',
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        backgroundColor: 'rgba(9, 9, 11, 0.95)',
                                        padding: 10,
                                        cornerRadius: 8,
                                        titleFont: { size: 11, family: 'Plus Jakarta Sans' },
                                        bodyFont: { size: 11, family: 'Plus Jakarta Sans' },
                                    },
                                },
                            },
                        });
                    }
                }
            };

            window.initAdminDashboardCharts();
        });
    </script>
@endpush
