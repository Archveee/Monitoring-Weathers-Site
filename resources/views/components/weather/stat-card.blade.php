@props([
    'label',
    'value',
    'unit' => '',
    'source' => 'AWOS',
    'subtext' => null,
    'accent' => 'sky',
])

<div class="animate-enter group relative rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-2xs transition-all duration-300 ease-out hover:scale-[1.04] hover:-translate-y-1 hover:z-10 hover:shadow-xl hover:border-{{ $accent }}-300 dark:hover:border-{{ $accent }}-700/80">
    <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $label }}</span>
        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-{{ $accent }}-50 text-{{ $accent }}-700 dark:bg-{{ $accent }}-950 dark:text-{{ $accent }}-300 transition-transform duration-300 group-hover:scale-105">
            <span class="w-1.5 h-1.5 rounded-full bg-{{ $accent }}-500 animate-pulse"></span>
            {{ $source }}
        </span>
    </div>
    <div class="mt-3 flex items-baseline gap-1.5">
        <span class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white transition-transform duration-300 origin-left group-hover:scale-105">{{ $value }}</span>
        @if ($unit)
            <span class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ $unit }}</span>
        @endif
    </div>
    @if ($subtext)
        <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">{{ $subtext }}</p>
    @endif
</div>