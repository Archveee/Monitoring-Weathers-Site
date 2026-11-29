@props(['initialData'])

<div x-data="{
        matrix: @js($initialData),
        syncing: false,
        modalOpen: false,
        selectedMsg: null,
        toast: { show: false, text: '', error: false },
        showToast(text, error = false) {
            this.toast = { show: true, text, error };
            setTimeout(() => this.toast.show = false, 4000);
        },
        async fetchMatrix() {
            try {
                const res = await fetch('{{ route('app.dashboard.gts-matrix') }}', { headers: { 'Accept': 'application/json' } });
                if (res.ok) this.matrix = await res.json();
            } catch (e) {}
        },
        async syncMatrix() {
            if (this.syncing) return;
            this.syncing = true;
            try {
                const res = await fetch('{{ route('app.dashboard.gts-matrix.sync') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    }
                });
                const json = await res.json();
                if (!res.ok) throw new Error(json.message || 'Gagal sinkronisasi GTS');
                this.matrix = json.data;
                this.showToast(json.message, false);
            } catch (e) {
                this.showToast(e.message, true);
            } finally {
                this.syncing = false;
            }
        },
        openDetail(slot) {
            if (!slot.message) return;
            this.selectedMsg = slot.message;
            this.modalOpen = true;
        }
    }"
    x-init="setInterval(() => fetchMatrix(), 30000)"
    class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 shadow-xs overflow-hidden transition-shadow duration-300 hover:shadow-md">

    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Monitoring Transmisi GTS (24 Jam UTC)</h2>
                <span class="px-2.5 py-0.5 text-[11px] font-mono font-semibold rounded-md bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20" x-text="matrix.date"></span>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Klik sel pesan untuk melihat detail sandi GTS · Auto-refresh 30 detik</p>
        </div>

        <div class="flex flex-wrap items-center gap-4">
            <div class="hidden sm:flex items-center gap-3 text-[11px] text-slate-500 dark:text-slate-400">
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-emerald-500/20 border border-emerald-500/40"></span>Terkirim</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-rose-500/20 border border-rose-500/40"></span>Terlambat/Kosong</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-slate-200 dark:bg-slate-800 border border-slate-300 dark:border-slate-700"></span>Belum Jadwal</span>
            </div>

            <button type="button" @click="syncMatrix()" :disabled="syncing"
                    class="group inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 disabled:opacity-50 transition-all duration-200 active:scale-95 cursor-pointer">
                <svg width="14" height="14" :class="syncing ? 'animate-spin' : 'group-hover:rotate-180'" class="w-3.5 h-3.5 shrink-0 transition-transform duration-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span x-text="syncing ? 'Menyinkronkan...' : 'Refresh'"></span>
            </button>
        </div>
    </div>

    <div x-show="toast.show" x-transition style="display: none;"
         :class="toast.error ? 'bg-rose-500/10 text-rose-600 dark:text-rose-300 border-rose-500/20' : 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-300 border-emerald-500/20'"
         class="px-5 py-2.5 text-xs font-medium border-b">
        <span x-text="toast.text"></span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-xs text-center border-collapse">
            <thead>
                <tr class="bg-slate-100/80 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                    <th class="sticky left-0 z-10 bg-slate-100 dark:bg-slate-800 px-3 py-2.5 text-left font-bold min-w-22 border-r border-slate-200 dark:border-slate-700">
                        Jenis Sandi
                    </th>
                    <template x-for="h in 24" :key="h">
                        <th class="px-0.5 py-2.5 font-mono text-[11px] font-semibold min-w-7 transition-colors"
                            :class="(h - 1) === matrix.current_hour_utc ? 'bg-sky-500/15 text-sky-600 dark:text-sky-400 ring-1 ring-inset ring-sky-500/30 animate-pulse' : ''"
                            x-text="String(h - 1).padStart(2, '0')"></th>
                    </template>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200/80 dark:divide-slate-800/80">
                <template x-for="row in matrix.rows" :key="row.type">
                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/30 transition-colors">
                        <td class="sticky left-0 z-10 bg-white dark:bg-slate-900 px-3 py-2.5 text-left font-bold tracking-wide text-slate-900 dark:text-slate-100 border-r border-slate-200 dark:border-slate-800"
                            x-text="row.type"></td>

                        <template x-for="(slot, idx) in row.slots" :key="idx">
                            <td class="p-0.5" :class="idx === matrix.current_hour_utc ? 'bg-sky-500/5' : ''">
                                <button type="button"
                                        @click="openDetail(slot)"
                                        :disabled="!slot.message"
                                        :class="{
                                            'bg-emerald-500/15 text-emerald-700 border border-emerald-500/30 hover:bg-emerald-500/25 hover:scale-110 hover:z-10 hover:shadow-xs active:scale-95 dark:text-emerald-300 cursor-pointer': slot.status === 'sent',
                                            'bg-rose-500/15 text-rose-700 border border-rose-500/25 hover:bg-rose-500/25 hover:scale-110 hover:z-10 hover:shadow-xs active:scale-95 dark:text-rose-400 cursor-pointer': slot.status === 'failed' || slot.status === 'missing',
                                            'bg-slate-100 text-slate-400 border border-slate-200/80 dark:bg-slate-800/60 dark:text-slate-600 dark:border-slate-800 cursor-default': slot.status === 'pending' || slot.status === 'unscheduled'
                                        }"
                                        class="relative w-full h-7 rounded-md font-mono text-[10px] font-semibold flex items-center justify-center transition-all duration-200"
                                        x-text="slot.display">
                                </button>
                            </td>
                        </template>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <div x-show="modalOpen" x-transition.opacity.duration.200ms style="display: none;" @keydown.escape.window="modalOpen = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs">
        <div x-show="modalOpen"
             x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             @click.outside="modalOpen = false"
             class="w-full max-w-2xl rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                <div class="flex items-center gap-2.5">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Detail Pesan GTS</h3>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-500/15 text-sky-600 dark:text-sky-300"
                          x-text="selectedMsg?.type"></span>
                </div>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-white text-xl leading-none transition-transform hover:rotate-90 duration-200 cursor-pointer">&times;</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/70 dark:border-slate-700/70">
                    <div class="text-slate-500 dark:text-slate-400">Waktu Pengamatan</div>
                    <div class="font-mono font-semibold text-slate-900 dark:text-white mt-1" x-text="selectedMsg?.timestamp_data"></div>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/70 dark:border-slate-700/70">
                    <div class="text-slate-500 dark:text-slate-400">Waktu Pengiriman</div>
                    <div class="font-mono font-semibold text-slate-900 dark:text-white mt-1" x-text="selectedMsg?.timestamp_sent_data || 'Belum terkirim'"></div>
                </div>
            </div>

            <div>
                <div class="text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Isi Sandi GTS</div>
                <pre class="p-4 rounded-xl bg-slate-950 text-emerald-400 font-mono text-xs whitespace-pre-wrap break-all border border-slate-800"
                     x-text="selectedMsg?.sandi_gts"></pre>
            </div>

            <div class="flex justify-end pt-1">
                <button type="button" @click="modalOpen = false"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 dark:text-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 transition-all duration-200 active:scale-95 cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>