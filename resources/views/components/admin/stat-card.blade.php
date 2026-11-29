@props([
    'label',
    'value',
    'icon' => 'fas fa-chart-line',
    'gradient' => 'stat-card-gradient-1',
    'note' => null,
])

@php
    $accent = match ($gradient) {
        'stat-card-gradient-2' => [
            'icon' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200/70',
            'note' => 'bg-amber-50 text-amber-800 border border-amber-200/70',
        ],
        'stat-card-gradient-3' => [
            'icon' => 'bg-sky-50 text-sky-700 ring-1 ring-sky-200/70',
            'note' => 'bg-sky-50 text-sky-800 border border-sky-200/70',
        ],
        'stat-card-gradient-4' => [
            'icon' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/70',
            'note' => 'bg-emerald-50 text-emerald-800 border border-emerald-200/70',
        ],
        'stat-card-gradient-5' => [
            'icon' => 'bg-red-50 text-red-700 ring-1 ring-red-200/70',
            'note' => 'bg-red-50 text-red-800 border border-red-200/70',
        ],
        default => [
            'icon' => 'bg-zinc-100 text-zinc-900 ring-1 ring-zinc-200/80',
            'note' => 'bg-zinc-100 text-zinc-700 border border-zinc-200/80',
        ],
    };
@endphp

<div class="{{ $gradient }} flex h-full flex-col justify-between rounded-2xl bg-white p-5 text-zinc-900 transition-all duration-200 hover:border-zinc-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:text-white">
    <div class="mb-4 flex items-center justify-between gap-2.5">
        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $accent['icon'] }}">
            <i aria-hidden="true" class="{{ $icon }} text-sm"></i>
        </div>

        @if ($note)
            <span title="{{ $note }}"
                  class="inline-flex h-6 max-w-full items-center truncate whitespace-nowrap rounded-full px-2.5 text-[11px] font-semibold leading-none tabular-nums {{ $accent['note'] }}">
                {{ $note }}
            </span>
        @endif
    </div>

    <div class="min-w-0">
        <p class="truncate text-2xl font-extrabold tracking-tight text-zinc-950 tabular-nums dark:text-white" title="{{ $value }}">{{ $value }}</p>
        <p class="mt-0.5 truncate text-xs font-medium text-zinc-500 dark:text-slate-400" title="{{ $label }}">{{ $label }}</p>
    </div>
</div>
