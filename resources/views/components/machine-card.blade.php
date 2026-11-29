@props(['machine'])

@php
    $seriesBadge = match ($machine->series) {
        'cocoa' => 'MD-Cocoa Series',
        'coffee' => 'MD-Coffee Series',
        'both' => 'MD-Coffee & Cocoa',
        default => $machine->category?->name,
    };
@endphp

<a href="{{ route('products.show', $machine) }}" class="machine-card-new group overflow-hidden min-w-0">
    <div class="card-img">
        <img src="{{ $machine->photo }}" alt="{{ $machine->name }}" loading="lazy"
             onerror="this.src='https://images.unsplash.com/photo-1581092160562-40aa08e78837?w=800&auto=format&fit=crop'">

        @if ($seriesBadge)
            <span class="card-badge">
                {{ $seriesBadge }}
            </span>
        @endif
    </div>

    <div class="card-body min-w-0">
        @if ($machine->model_code)
            <div class="card-model break-words">{{ $machine->model_code }}</div>
        @endif

        <h3 class="card-title break-words [overflow-wrap:anywhere]">
            {{ $machine->name }}
        </h3>

        @php $preview = $machine->function; @endphp
        @if ($preview)
            <p class="card-desc break-words">
                {{ \Illuminate\Support\Str::limit(strip_tags($preview), 115) }}
            </p>
        @endif

        <div class="mt-2 text-sm font-extrabold text-stone-900 dark:text-white break-words">
            @if ($machine->price && (float) $machine->price > 0)
                {{ \App\Support\InputSanitizer::formatRupiah($machine->price) }}
            @else
                <span class="text-xs font-semibold text-stone-500 dark:text-zinc-400">Estimasi Harga: Made-to-Order</span>
            @endif
        </div>

        <div class="mt-auto pt-3 border-t border-stone-100 dark:border-slate-800 flex items-center justify-between gap-2 min-w-0">
            @if ($machine->capacity)
                <span class="text-xs text-stone-400 flex items-center gap-1 min-w-0 truncate">
                    <i class="fas fa-weight-hanging text-zinc-600 dark:text-zinc-400 text-[10px] shrink-0"></i>
                    <span class="truncate">{{ \Illuminate\Support\Str::limit($machine->capacity, 20) }}</span>
                </span>
            @else
                <span></span>
            @endif

            <span class="card-link shrink-0">
                Lihat Detail <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i>
            </span>
        </div>
    </div>
</a>
