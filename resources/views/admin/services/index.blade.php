@extends('layouts.admin')

@section('title', 'Booking Servis Mesin')
@section('page_title', 'Booking Servis Mesin')
@section('page_subtitle', 'Verifikasi pengajuan servis customer dan penugasan teknisi pabrik')

@section('content')
    {{-- Ringkasan statistik booking servis --}}
    <div class="mb-6 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat-card
            label="Total Booking Servis"
            :value="number_format($stats['total'], 0, ',', '.')"
            icon="fas fa-wrench"
            gradient="stat-card-gradient-1"
            :note="$stats['selesai'].' servis selesai'" />

        <x-admin.stat-card
            label="Pending"
            :value="number_format($stats['menunggu'], 0, ',', '.')"
            icon="fas fa-hourglass-half"
            gradient="stat-card-gradient-2"
            note="Perlu konfirmasi" />

        <x-admin.stat-card
            label="Confirmed"
            :value="number_format($stats['berjalan'], 0, ',', '.')"
            icon="fas fa-calendar-check"
            gradient="stat-card-gradient-3"
            note="Teknisi ditugaskan" />

        <x-admin.stat-card
            label="Servis Selesai"
            :value="number_format($stats['selesai'], 0, ',', '.')"
            icon="fas fa-check-double"
            gradient="stat-card-gradient-4"
            note="Maintenance tuntas" />
    </div>

    {{-- Panel Atur Jadwal Booking Servis (Maks. 3 Servis / Hari, Sinkron Real-Time ke Mobile App) --}}
    <div class="glass-card mb-6 overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-200 px-5 py-4">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-zinc-950 text-white">
                    <i class="fas fa-calendar-alt text-xs"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-zinc-950">Atur Jadwal Booking Servis</h2>
                    <p class="text-xs text-zinc-500">Atur status buka/tutup, teknisi standby, dan kuota harian (maks. 3 servis/hari) &middot; langsung sinkron ke aplikasi mobile.</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-700">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                14 Hari Ke Depan
            </span>
        </div>

        <div class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-3 md:grid-cols-5 lg:grid-cols-7">
            @foreach (($schedules ?? []) as $day)
                @php
                    $isOpen = (bool) ($day['is_open'] ?? false);
                    $isFull = (bool) ($day['is_full'] ?? false);
                    $booked = (int) ($day['booked_count'] ?? 0);
                    $maxQ = (int) ($day['max_quota'] ?? 0);
                    $tech = (int) ($day['technician_standby_count'] ?? 0);
                    $statusClass = ! $isOpen
                        ? 'bg-zinc-200 text-zinc-700'
                        : ($isFull ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700');
                    $statusLabel = ! $isOpen ? 'Tutup' : ($isFull ? 'Penuh' : 'Buka');
                @endphp
                <div class="flex flex-col justify-between rounded-xl border {{ $isOpen ? 'border-zinc-200 bg-white' : 'border-zinc-200/80 bg-zinc-50' }} p-3 transition hover:border-zinc-400">
                    <div>
                        <div class="flex items-center justify-between gap-1">
                            <span class="truncate text-[11px] font-semibold text-zinc-500">{{ $day['day_name'] }}</span>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold {{ $statusClass }}">{{ $statusLabel }}</span>
                        </div>
                        <p class="mt-0.5 text-sm font-extrabold text-zinc-950 tabular-nums">{{ $day['short_date'] }}</p>

                        <div class="mt-2 space-y-0.5 text-[11px] text-zinc-600 tabular-nums">
                            <p>Kuota: <strong class="text-zinc-900">{{ $booked }}/{{ $maxQ }}</strong></p>
                            <p>Teknisi: <strong class="text-zinc-900">{{ $tech }} org</strong></p>
                        </div>
                    </div>

                    <button type="button"
                            onclick='openScheduleModal(@json($day["date"]), @json($day["day_name"] . ", " . $day["formatted_date"]), @json($isOpen), {{ $maxQ }}, {{ $tech }}, @json($day["notes"] ?? ""), {{ $booked }})'
                            class="mt-3 w-full rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 py-1.5 text-[11px] font-bold text-zinc-800 transition hover:border-zinc-900 hover:bg-zinc-950 hover:text-white">
                        <i class="fas fa-sliders-h mr-1 text-[10px]"></i> Atur
                    </button>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Filter & pencarian --}}
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" action="{{ route('admin.services.index') }}" class="flex flex-wrap items-end gap-2" data-auto-filter>
            <div>
                <label for="q" class="mb-1 block text-xs font-semibold text-gray-500 dark:text-gray-400">Cari</label>
                <input type="text" name="q" id="q" value="{{ request('q') }}"
                       placeholder="Kode tiket / no seri / model / customer"
                       class="w-72 rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-coffee-500 focus:ring-2 focus:ring-coffee-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
            </div>

            <div>
                <label for="status" class="mb-1 block text-xs font-semibold text-gray-500 dark:text-gray-400">Status Servis</label>
                <select name="status" id="status"
                        class="w-56 rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-coffee-500 focus:ring-2 focus:ring-coffee-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
                    <option value="">Semua status</option>
                    @foreach ($statusLabels as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="dari" class="mb-1 block text-xs font-semibold text-gray-500 dark:text-gray-400">Tanggal Servis Dari</label>
                <input type="date" name="dari" id="dari" value="{{ request('dari') }}"
                       class="rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-coffee-500 focus:ring-2 focus:ring-coffee-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
            </div>

            <div>
                <label for="sampai" class="mb-1 block text-xs font-semibold text-gray-500 dark:text-gray-400">Sampai</label>
                <input type="date" name="sampai" id="sampai" value="{{ request('sampai') }}"
                       class="rounded-xl border border-gray-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-coffee-500 focus:ring-2 focus:ring-coffee-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
            </div>

            @if (request()->filled('q') || request()->filled('status') || request()->filled('dari') || request()->filled('sampai'))
                <a href="{{ route('admin.services.index') }}" class="rounded-xl border border-gray-300 px-4 py-2 text-sm font-bold text-gray-600 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-800">
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- Tabel Daftar Booking Servis Customer --}}
    <div class="glass-card overflow-hidden rounded-2xl shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                <thead class="bg-gray-50 text-left text-xs font-bold uppercase tracking-wide text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                    <tr>
                        <th class="px-5 py-3.5">Kode Tiket</th>
                        <th class="px-5 py-3.5">Pelanggan & Perusahaan</th>
                        <th class="px-5 py-3.5">Model Mesin & No Seri</th>
                        <th class="px-5 py-3.5">Jenis Servis</th>
                        <th class="px-5 py-3.5">Tanggal Servis</th>
                        <th class="px-5 py-3.5">Teknisi Bertugas</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white dark:divide-gray-700/60 dark:bg-gray-800">
                    @forelse ($bookings as $booking)
                        <tr class="transition hover:bg-gray-50/80 dark:hover:bg-gray-700/40">
                            <td class="whitespace-nowrap px-5 py-4 font-mono font-bold text-coffee-600 dark:text-coffee-400">
                                {{ $booking->booking_code }}
                                @if ($booking->order)
                                    <span class="block text-[11px] font-normal text-gray-400">PO: {{ $booking->order->order_code }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <p class="max-w-[220px] truncate font-semibold text-gray-800 dark:text-gray-100" title="{{ $booking->customer?->name ?? ($booking->user?->name ?? 'Pelanggan') }}">{{ $booking->customer?->name ?? ($booking->user?->name ?? 'Pelanggan') }}</p>
                                <p class="max-w-[220px] truncate text-xs text-gray-500 dark:text-gray-400" title="{{ $booking->company_name ?? ($booking->customer?->company ?? 'PT Kopi Nusantara') }}">{{ $booking->company_name ?? ($booking->customer?->company ?? 'PT Kopi Nusantara') }}</p>
                                <p class="max-w-[220px] truncate text-[11px] text-gray-400 tabular-nums" title="{{ $booking->customer?->phone ?? ($booking->user?->phone ?? '-') }}">{{ $booking->customer?->phone ?? ($booking->user?->phone ?? '-') }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="max-w-[220px] truncate font-medium text-gray-800 dark:text-gray-200" title="{{ $booking->machine_model }}">{{ $booking->machine_model }}</p>
                                <p class="max-w-[220px] truncate font-mono text-xs text-coffee-600 dark:text-coffee-400" title="{{ $booking->serial_number }}">{{ $booking->serial_number }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                    <i class="fas fa-tools text-coffee-500"></i>
                                    {{ $booking->serviceTypeLabel() }}
                                </span>
                                @if ($booking->photo_path)
                                    <a href="{{ route('admin.services.show', $booking) }}"
                                       class="mt-1 flex w-fit items-center gap-1 rounded bg-rose-50 px-2 py-0.5 text-[10.5px] font-bold text-rose-700 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-300 dark:hover:bg-rose-900/60"
                                       title="Lihat foto kerusakan mesin dari customer">
                                        <i class="fas fa-camera text-rose-600"></i> Ada Foto
                                    </a>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <p class="font-semibold text-gray-800 dark:text-gray-200">
                                    <i class="far fa-calendar-alt mr-1 text-coffee-500"></i>
                                    {{ $booking->scheduled_date ? $booking->scheduled_date->locale('id')->isoFormat('D MMMM Y') : '-' }}
                                </p>
                            </td>
                            <td class="px-5 py-4">
                                @if ($booking->technician_name)
                                    <div class="flex items-center gap-2">
                                        <div class="flex h-7 w-7 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">
                                            <i class="fas fa-user-check text-xs"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs font-bold text-gray-800 dark:text-gray-200">{{ $booking->technician_name }}</p>
                                            <p class="text-[11px] font-mono text-gray-500 dark:text-gray-400">{{ $booking->technician_phone ?? '-' }}</p>
                                        </div>
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                                        <i class="fas fa-user-clock text-[9px]"></i> Belum Ditugaskan
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                @php
                                    $statusClasses = match (true) {
                                        $booking->isPending() => 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-900/40 dark:text-amber-300',
                                        $booking->isConfirmed() => 'bg-blue-100 text-blue-800 border-blue-300 dark:bg-blue-900/40 dark:text-blue-300',
                                        in_array($booking->status, [\App\Models\ServiceBooking::STATUS_TEKNISI_OTW, \App\Models\ServiceBooking::STATUS_DALAM_PENGERJAAN], true) => 'bg-purple-100 text-purple-800 border-purple-300 dark:bg-purple-900/40 dark:text-purple-300',
                                        $booking->status === \App\Models\ServiceBooking::STATUS_SELESAI => 'bg-emerald-100 text-emerald-800 border-emerald-300 dark:bg-emerald-900/40 dark:text-emerald-300',
                                        default => 'bg-gray-100 text-gray-700 border-gray-300 dark:bg-gray-700 dark:text-gray-300',
                                    };
                                @endphp
                                <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-bold {{ $statusClasses }}">
                                    {{ $booking->statusLabel() }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    {{-- Tombol Konfirmasi & Tugaskan Teknisi --}}
                                    @if ($booking->isPending())
                                        <button type="button"
                                                onclick="openAssignModal('{{ $booking->id }}', '{{ $booking->booking_code }}', '{{ addslashes($booking->technician_name ?? '') }}', '{{ addslashes($booking->technician_phone ?? '') }}', true)"
                                                class="inline-flex items-center gap-1 rounded-xl bg-blue-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-blue-700">
                                            <i class="fas fa-user-check"></i> Konfirmasi & Tugaskan
                                        </button>
                                    @elseif ($booking->status !== \App\Models\ServiceBooking::STATUS_SELESAI)
                                        <button type="button"
                                                onclick="openAssignModal('{{ $booking->id }}', '{{ $booking->booking_code }}', '{{ addslashes($booking->technician_name ?? '') }}', '{{ addslashes($booking->technician_phone ?? '') }}', false)"
                                                class="inline-flex items-center gap-1 rounded-xl bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-800 transition hover:bg-amber-100 dark:bg-amber-950/40 dark:text-amber-300 dark:hover:bg-amber-900/60"
                                                title="Ubah Teknisi Bertugas">
                                            <i class="fas fa-user-cog"></i> Ubah Teknisi
                                        </button>

                                        <form method="POST" action="{{ route('admin.services.complete', $booking) }}" class="inline"
                                              onsubmit="return confirm('Verifikasi bahwa pengerjaan servis untuk tiket {{ $booking->booking_code }} telah selesai?')">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1 rounded-xl bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100 dark:bg-emerald-950/40 dark:text-emerald-300 dark:hover:bg-emerald-900/60"
                                                    title="Verifikasi Servis Selesai">
                                                <i class="fas fa-check-circle"></i> Selesai
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('admin.services.show', $booking) }}"
                                       class="inline-flex items-center gap-1 rounded-xl bg-coffee-50 px-3 py-1.5 text-xs font-bold text-coffee-700 transition hover:bg-coffee-100 dark:bg-coffee-900/40 dark:text-coffee-300 dark:hover:bg-coffee-900/60">
                                        <i class="fas fa-eye"></i> Detail
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-gray-400">
                                <i class="fas fa-wrench mb-3 text-3xl text-gray-300 dark:text-gray-600"></i>
                                <p class="text-sm font-semibold">Belum ada data booking servis.</p>
                                <p class="text-xs text-gray-400">Pengajuan booking servis dari aplikasi mobile customer akan masuk ke sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($bookings->hasPages())
            <div class="border-t border-gray-200 p-4 dark:border-gray-700">
                {{ $bookings->links() }}
            </div>
        @endif
    </div>

    {{-- MODAL: VERIFIKASI & TUGASKAN TEKNISI --}}
    <div id="assign-modal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/60 p-4 backdrop-blur-sm">
        <div class="flex min-h-full items-center justify-center">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-800">
                <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-700">
                    <div>
                        <h3 id="modal-assign-title" class="text-base font-bold text-gray-800 dark:text-white">Konfirmasi & Tugaskan Teknisi</h3>
                        <p class="text-xs text-gray-400">Tiket: <span id="modal-booking-code" class="font-mono font-bold text-coffee-600"></span></p>
                    </div>
                    <button type="button" onclick="closeAssignModal()" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form id="assign-form" method="POST" action="" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="assign_technician_name" class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Nama Teknisi yang Datang <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="technician_name" id="assign_technician_name" required maxlength="150"
                               data-input-filter="name"
                               placeholder="Contoh: Budi Santoso"
                               class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-coffee-500 focus:ring-2 focus:ring-coffee-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                    </div>

                    <div>
                        <label for="assign_technician_phone" class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Nomor Kontak / WhatsApp Teknisi <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="technician_phone" id="assign_technician_phone" required maxlength="20"
                               inputmode="numeric" data-input-filter="phone"
                               placeholder="Contoh: 081234567890"
                               class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-coffee-500 focus:ring-2 focus:ring-coffee-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                        <p class="mt-1 text-[11px] text-gray-400">Nomor ini langsung muncul di tombol <strong>Hubungi</strong> pada mobile app customer agar customer bisa langsung chat WA teknisi.</p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" onclick="closeAssignModal()"
                                class="rounded-xl border border-gray-300 px-4 py-2.5 text-xs font-bold text-gray-600 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                            Batal
                        </button>
                        <button type="submit"
                                class="rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-bold text-white shadow-md transition hover:bg-blue-700 focus:ring-4 focus:ring-blue-300">
                            <i class="fas fa-check-circle mr-1"></i> Konfirmasi & Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL: ATUR JADWAL BOOKING SERVIS HARIAN --}}
    <div id="schedule-modal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/60 p-4 backdrop-blur-sm">
        <div class="flex min-h-full items-center justify-center">
            <div class="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-6 shadow-2xl">
                <div class="mb-4 flex items-center justify-between border-b border-zinc-100 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-zinc-950">Atur Jadwal Servis</h3>
                        <p id="schedule-modal-date-label" class="text-xs font-medium text-zinc-500"></p>
                    </div>
                    <button type="button" onclick="closeScheduleModal()" class="rounded-lg p-1.5 text-zinc-500 hover:bg-zinc-100">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form id="schedule-form" method="POST" action="{{ route('admin.services.schedule.update') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="date" id="sched_date">

                    <div id="sched_booked_info" class="hidden rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900"></div>

                    <div>
                        <label for="sched_is_available" class="mb-1 block text-xs font-semibold text-zinc-700">
                            Status Hari Layanan
                        </label>
                        <select name="is_available" id="sched_is_available" onchange="toggleScheduleFields()"
                                class="w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm font-medium text-zinc-900 outline-none focus:border-zinc-900 focus:ring-2 focus:ring-zinc-200">
                            <option value="1">Buka — Menerima Booking Servis</option>
                            <option value="0">Tutup / Libur — Tidak Menerima Booking</option>
                        </select>
                    </div>

                    <div id="sched_open_fields" class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="sched_max_quota" class="mb-1 block text-xs font-semibold text-zinc-700">
                                Kuota Harian (Maks. 3)
                            </label>
                            <select name="max_quota" id="sched_max_quota"
                                    class="w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-zinc-900 outline-none focus:border-zinc-900 focus:ring-2 focus:ring-zinc-200">
                                <option value="1">1 servis / hari</option>
                                <option value="2">2 servis / hari</option>
                                <option value="3">3 servis / hari (Maks.)</option>
                            </select>
                        </div>

                        <div>
                            <label for="sched_tech_count" class="mb-1 block text-xs font-semibold text-zinc-700">
                                Teknisi Standby
                            </label>
                            <input type="number" name="technician_standby_count" id="sched_tech_count" min="0" max="10" value="2"
                                   class="w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-zinc-900 outline-none focus:border-zinc-900 focus:ring-2 focus:ring-zinc-200 tabular-nums">
                        </div>
                    </div>

                    <div>
                        <label for="sched_notes" class="mb-1 block text-xs font-semibold text-zinc-700">
                            Catatan Jadwal (Opsional)
                        </label>
                        <input type="text" name="notes" id="sched_notes" maxlength="255"
                               data-input-filter="strict_text"
                               placeholder="Misalnya: Libur Nasional / Khusus area Jawa Timur"
                               class="w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-900 outline-none focus:border-zinc-900 focus:ring-2 focus:ring-zinc-200">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" onclick="closeScheduleModal()"
                                class="rounded-xl border border-zinc-300 px-4 py-2.5 text-xs font-bold text-zinc-700 transition hover:bg-zinc-50">
                            Batal
                        </button>
                        <button type="submit"
                                class="rounded-xl bg-zinc-950 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-zinc-800">
                            <i class="fas fa-save mr-1"></i> Simpan Jadwal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openScheduleModal(date, label, isOpen, maxQuota, techCount, notes, bookedCount) {
            document.getElementById('sched_date').value = date;
            document.getElementById('schedule-modal-date-label').textContent = label;
            document.getElementById('sched_is_available').value = isOpen ? '1' : '0';
            document.getElementById('sched_max_quota').value = String(Math.min(3, Math.max(1, maxQuota || 3)));
            document.getElementById('sched_tech_count').value = String(techCount > 0 ? techCount : 2);
            const cleanNotes = (notes && !notes.startsWith('Tersedia ') && notes !== 'Tutup / Libur' && notes !== 'Penuh') ? notes : '';
            document.getElementById('sched_notes').value = cleanNotes;

            const bookedBox = document.getElementById('sched_booked_info');
            if (bookedCount > 0) {
                bookedBox.textContent = 'Sudah ada ' + bookedCount + ' booking servis aktif pada tanggal ini.';
                bookedBox.classList.remove('hidden');
            } else {
                bookedBox.classList.add('hidden');
            }

            toggleScheduleFields();
            document.getElementById('schedule-modal').classList.remove('hidden');
        }

        function toggleScheduleFields() {
            const isOpen = document.getElementById('sched_is_available').value === '1';
            const openFields = document.getElementById('sched_open_fields');
            openFields.classList.toggle('opacity-50', !isOpen);
            document.getElementById('sched_max_quota').disabled = !isOpen;
            document.getElementById('sched_tech_count').disabled = !isOpen;
            if (!isOpen) {
                // Pastikan tetap kirim nilai 0 saat ditutup
                document.getElementById('sched_max_quota').disabled = false;
                document.getElementById('sched_tech_count').disabled = false;
                document.getElementById('sched_tech_count').value = '0';
            }
        }

        function closeScheduleModal() {
            document.getElementById('schedule-modal').classList.add('hidden');
        }

        function openAssignModal(id, code, name, phone, isFirstVerify) {
            document.getElementById('modal-booking-code').textContent = code;
            document.getElementById('assign-form').action = '/admin/servis/' + id + '/tugaskan-teknisi';
            document.getElementById('assign_technician_name').value = name || '';
            document.getElementById('assign_technician_phone').value = phone || '';
            document.getElementById('modal-assign-title').textContent = isFirstVerify
                ? 'Konfirmasi Booking & Tugaskan Teknisi'
                : 'Ubah Data Teknisi Servis';
            document.getElementById('assign-modal').classList.remove('hidden');
        }

        function closeAssignModal() {
            document.getElementById('assign-modal').classList.add('hidden');
        }
    </script>
@endsection
