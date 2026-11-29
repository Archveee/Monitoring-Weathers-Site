@props(['initialItems'])

<div x-data="{
        items: @js($initialItems),
        collapsed: false,
        async fetchItems() {
            try {
                const res = await fetch('{{ route('app.dashboard.equipment') }}', { headers: { 'Accept': 'application/json' } });
                if (res.ok) {
                    const json = await res.json();
                    this.items = json.items;
                }
            } catch (e) {}
        }
    }"
    x-init="setInterval(() => fetchItems(), 30000)"
    class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 shadow-xs overflow-hidden transition-shadow duration-300 hover:shadow-md">

    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Monitoring Peralatan Operasional</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Threshold offline: 15 menit (Warning) &amp; 60 menit (Critical) · Update WIB</p>
        </div>
        <button type="button" @click="collapsed = !collapsed"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 transition-all duration-200 active:scale-95 cursor-pointer">
            <span x-text="collapsed ? 'Tampilkan' : 'Sembunyikan'"></span>
        </button>
    </div>

    <div x-show="!collapsed"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="p-5">
        <template x-if="items.length === 0">
            <div class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/30 py-8 px-4 text-center">
                <p class="text-xs font-medium text-slate-600 dark:text-slate-300">Belum ada peralatan yang ditandai untuk monitoring aktif.</p>
                <p class="text-[11px] text-slate-400 mt-1">Aktifkan opsi monitoring pada menu Master Peralatan untuk menampilkan kartu status di sini.</p>
            </div>
        </template>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            <template x-for="(item, index) in items" :key="item.id">
                <div :style="`animation-delay: ${index * 60}ms`"
                     class="animate-enter group relative rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/50 p-4 flex flex-col justify-between gap-3 transition-all duration-300 ease-out hover:scale-[1.04] hover:-translate-y-1 hover:z-10 hover:shadow-xl hover:border-sky-300/80 dark:hover:border-sky-700/80 hover:bg-white dark:hover:bg-slate-800/90">
                    <div class="flex items-start gap-3">
                        <div class="w-14 h-14 rounded-lg overflow-hidden shrink-0 border border-slate-200 dark:border-slate-700 bg-slate-200 dark:bg-slate-700">
                            <img :src="item.image_url"
                                 :onerror="'this.onerror=null;this.src=\'' + item.fallback_url + '\''"
                                 loading="lazy"
                                 alt="Foto Alat"
                                 class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-110">
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-bold text-slate-900 dark:text-white truncate transition-colors group-hover:text-sky-600 dark:group-hover:text-sky-400" x-text="item.nama_alat"></div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate" x-text="item.merk_tipe || 'Peralatan Stasiun'"></div>
                            <div class="mt-2">
                                <span :class="{
                                        'bg-emerald-500/15 text-emerald-700 border-emerald-500/30 dark:text-emerald-300': item.tone === 'emerald',
                                        'bg-amber-500/15 text-amber-700 border-amber-500/30 dark:text-amber-300': item.tone === 'amber',
                                        'bg-rose-500/15 text-rose-700 border-rose-500/30 dark:text-rose-400': item.tone === 'rose',
                                        'bg-slate-500/15 text-slate-700 dark:text-slate-300 border-slate-500/30 dark:text-slate-300': item.tone === 'slate'
                                      }"
                                      class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[11px] font-semibold">
                                    <span class="relative flex h-2 w-2">
                                        <span x-show="item.tone === 'emerald' || item.tone === 'rose'"
                                              :class="item.tone === 'emerald' ? 'bg-emerald-400' : 'bg-rose-400'"
                                              class="animate-ping absolute inline-flex h-full w-full rounded-full opacity-75"></span>
                                        <span :class="{
                                                'bg-emerald-500': item.tone === 'emerald',
                                                'bg-amber-500': item.tone === 'amber',
                                                'bg-rose-500': item.tone === 'rose',
                                                'bg-slate-400': item.tone === 'slate'
                                              }" class="relative inline-flex w-2 h-2 rounded-full"></span>
                                    </span>
                                    <span x-text="item.status_label"></span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2.5 border-t border-slate-200/80 dark:border-slate-700/80 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                        <span x-text="item.last_update_wib"></span>
                        <span class="font-semibold text-slate-700 dark:text-slate-300" x-text="item.relative_time"></span>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>