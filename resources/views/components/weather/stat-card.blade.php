@props([
    'label',
    'value',
    'unit' => '',
    'source' => 'AWOS',
    'subtext' => null,
    'accent' => 'sky',
])

<div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-2xs">
    <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $label }}</span>
        <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-{{ $accent }}-50 text-{{ $accent }}-700 dark:bg-{{ $accent }}-950 dark:text-{{ $accent }}-300">
            {{ $source }}
        </span>
    </div>
    <div class="mt-3 flex items-baseline gap-1.5">
        <span class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $value }}</span>
        @if ($unit)
            <span class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ $unit }}</span>
        @endif
    </div>
    @if ($subtext)
        <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">{{ $subtext }}</p>
    @endif
</div>