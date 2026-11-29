@extends('layouts.public')

@section('title', $machine->name.' — '.$company->name)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($machine->function ?: $machine->name), 150))

@section('content')
    @php
        $seriesInfo = match ($machine->series) {
            'cocoa' => ['label' => 'MD-Cocoa Series', 'url' => route('products.cocoa')],
            'coffee' => ['label' => 'MD-Coffee Series', 'url' => route('products.coffee')],
            'both' => ['label' => 'MD-Coffee & MD-Cocoa Series', 'url' => route('products.index')],
            default => (stripos((string) ($machine->name.' '.$machine->category?->name), 'kakao') !== false || stripos((string) ($machine->name.' '.$machine->category?->name), 'cocoa') !== false)
                ? ['label' => 'MD-Cocoa Series', 'url' => route('products.cocoa')]
                : ['label' => 'MD-Coffee Series', 'url' => route('products.coffee')],
        };
        $specLines = $machine->specificationLines();
    @endphp

    <x-page-header
        :title="$machine->name"
        :crumbs="[
            ['label' => 'Beranda', 'url' => route('home')],
            ['label' => 'Produk & Mesin', 'url' => route('products.index')],
            ['label' => $seriesInfo['label'], 'url' => $seriesInfo['url']],
            ['label' => $machine->name],
        ]"
    />

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16 overflow-hidden">
        <div class="grid gap-10 lg:grid-cols-3">
            {{-- Foto Utama + Galeri --}}
            <div class="lg:col-span-2 min-w-0">
                <div class="overflow-hidden rounded-2xl border border-stone-200 dark:border-slate-800 bg-stone-50 dark:bg-slate-800/60 shadow-md">
                    <img src="{{ $machine->photo }}" alt="{{ $machine->name }}" class="aspect-[4/3] w-full object-cover"
                         onerror="this.src='https://images.unsplash.com/photo-1581092160562-40aa08e78837?w=800&auto=format&fit=crop'">
                </div>

                @if ($machine->images->isNotEmpty())
                    <div class="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-4">
                        @foreach ($machine->images as $image)
                            <a href="{{ $image->url() }}" target="_blank" rel="noopener"
                               class="group overflow-hidden rounded-xl border border-stone-200 dark:border-slate-800 bg-stone-50 dark:bg-slate-800 shadow-sm transition hover:border-zinc-900 dark:hover:border-white">
                                <img src="{{ $image->url() }}" alt="{{ $image->caption ?: $machine->name }}" loading="lazy"
                                     class="aspect-[4/3] w-full object-cover transition duration-300 group-hover:scale-105">
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Ringkasan & Spesifikasi Utama --}}
            <aside class="space-y-5 min-w-0">
                <div class="rounded-2xl border border-stone-200 dark:border-slate-800 bg-white dark:bg-slate-800/80 p-6 shadow-sm overflow-hidden min-w-0">
                    <a href="{{ $seriesInfo['url'] }}"
                       class="inline-block rounded-full bg-zinc-100 px-3 py-1 text-xs font-bold uppercase tracking-wider text-zinc-900 dark:bg-zinc-800 dark:text-white">
                        {{ $seriesInfo['label'] }}
                    </a>

                    <h2 class="mt-3 text-2xl font-extrabold text-navy dark:text-white break-words [overflow-wrap:anywhere]">{{ $machine->name }}</h2>

                    @if ($machine->model_code)
                        <p class="mt-1 text-xs font-bold uppercase tracking-wider text-zinc-600 dark:text-zinc-400 break-words">
                            Kode Model: {{ $machine->model_code }}
                        </p>
                    @endif

                    {{-- Estimasi Harga --}}
                    <div class="mt-4 rounded-xl border border-stone-200 dark:border-slate-700 bg-stone-50 dark:bg-slate-900/60 px-4 py-3 min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400 dark:text-gray-400">Harga Mesin</p>
                        @if ($machine->price && (float) $machine->price > 0)
                            <p class="mt-0.5 text-2xl font-extrabold text-stone-900 dark:text-white break-words">
                                {{ \App\Support\InputSanitizer::formatRupiah($machine->price) }}
                            </p>
                        @else
                            <p class="mt-0.5 text-base font-bold text-stone-800 dark:text-white">
                                Hubungi Kami (Made-to-Order)
                            </p>
                        @endif
                    </div>

                    @if ($machine->function)
                        <div class="mt-5 rounded-xl bg-stone-50 dark:bg-gray-800/40 p-4 min-w-0 overflow-hidden">
                            <p class="text-xs font-bold uppercase tracking-wide text-stone-400 dark:text-gray-500">Fungsi Mesin</p>
                            <p class="mt-2 text-sm leading-relaxed text-stone-600 dark:text-gray-300 break-words [overflow-wrap:anywhere]">{{ $machine->function }}</p>
                        </div>
                    @endif

                    {{-- 5 Parameter Spesifikasi Resmi --}}
                    <div class="mt-5 space-y-2.5 text-sm min-w-0">
                        <p class="text-xs font-bold uppercase tracking-wide text-stone-400 dark:text-gray-500">Parameter Spesifikasi Mesin</p>
                        @foreach ([
                            'Kapasitas Produksi' => $machine->capacity ?: '-',
                            'Daya Penggerak / Listrik' => $machine->displayPower() ?: '-',
                            'Dimensi Mesin' => $machine->displayDimension() ?: '-',
                            'Bobot Mesin' => $machine->displayWeight() ?: '-',
                            'Material Kontak Produk' => $machine->material ?: 'Stainless Steel SUS 304 Food Grade',
                        ] as $label => $value)
                            <div class="grid grid-cols-5 gap-3 border-b border-dashed border-stone-200 dark:border-gray-700 pb-2.5 last:border-0 min-w-0">
                                <span class="col-span-2 text-stone-500 dark:text-gray-400 break-words">{{ $label }}</span>
                                <span class="col-span-3 text-right font-semibold text-stone-800 dark:text-white break-words [overflow-wrap:anywhere] min-w-0">{{ $value }}</span>
                            </div>
                        @endforeach
                    </div>

                    @php $wa = preg_replace('/[^0-9]/', '', (string) $company->whatsapp); @endphp
                    @if ($wa)
                        <div class="mt-6">
                            <a href="https://wa.me/{{ $wa }}?text={{ urlencode('Halo Manufactur Dynamic, saya ingin konsultasi mengenai mesin: '.$machine->name.($machine->model_code ? ' ('.$machine->model_code.')' : '')) }}"
                               target="_blank" rel="noopener"
                               class="flex w-full items-center justify-center gap-2 rounded-lg bg-zinc-900 px-5 py-3 text-center text-sm font-bold text-white shadow-md transition hover:bg-zinc-800 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                                <i class="fab fa-whatsapp text-lg"></i>
                                <span>Konsultasi via WhatsApp</span>
                            </a>
                        </div>
                    @endif
                </div>
            </aside>
        </div>

        {{-- Deskripsi & Catatan Spesifikasi Tambahan --}}
        @if ($machine->description || ! empty($specLines))
            <div class="mt-14 grid gap-10 {{ $machine->description && ! empty($specLines) ? 'lg:grid-cols-3' : 'grid-cols-1' }}">
                @if ($machine->description)
                    <div class="{{ ! empty($specLines) ? 'lg:col-span-2' : 'max-w-4xl' }} min-w-0 overflow-hidden">
                        <h3 class="text-xl font-extrabold text-stone-900 dark:text-white">Deskripsi &amp; Keunggulan</h3>

                        <div class="mt-4 space-y-4 text-sm leading-relaxed text-stone-600 dark:text-gray-300">
                            @foreach (preg_split('/\r\n|\r|\n/', $machine->description) as $paragraph)
                                @if (trim($paragraph) !== '')
                                    <p class="break-words [overflow-wrap:anywhere]">{{ trim($paragraph) }}</p>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (! empty($specLines))
                    <div class="{{ $machine->description ? 'rounded-2xl border border-stone-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-6 shadow-sm' : 'max-w-2xl' }} min-w-0 overflow-hidden">
                        <h3 class="text-base font-extrabold text-stone-900 dark:text-white">Catatan Spesifikasi Tambahan</h3>

                        <dl class="mt-4 space-y-3 text-sm">
                            @foreach ($specLines as $label => $value)
                                @if ($value !== '' && $value !== '-')
                                    <div class="grid grid-cols-5 gap-3 border-b border-dashed border-stone-200 dark:border-gray-700 pb-2 last:border-0 min-w-0">
                                        <dt class="col-span-2 text-stone-500 dark:text-gray-400 break-words [overflow-wrap:anywhere]">{{ $label }}</dt>
                                        <dd class="col-span-3 text-right font-semibold text-stone-800 dark:text-white break-words [overflow-wrap:anywhere] min-w-0">{{ $value }}</dd>
                                    </div>
                                @else
                                    <div class="border-b border-dashed border-stone-200 dark:border-gray-700 pb-2 last:border-0 min-w-0">
                                        <dt class="font-medium text-stone-800 dark:text-white break-words [overflow-wrap:anywhere]">{{ $label }}</dt>
                                    </div>
                                @endif
                            @endforeach
                        </dl>
                    </div>
                @endif
            </div>
        @endif

        {{-- Model Serupa --}}
        @if ($related->isNotEmpty())
            <div class="mt-16 border-t border-stone-200 dark:border-slate-800 pt-12">
                <h3 class="text-2xl font-extrabold text-navy dark:text-white">Model Mesin Serupa</h3>
                <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($related as $item)
                        <x-machine-card :machine="$item" />
                    @endforeach
                </div>
            </div>
        @endif
    </section>
@endsection
