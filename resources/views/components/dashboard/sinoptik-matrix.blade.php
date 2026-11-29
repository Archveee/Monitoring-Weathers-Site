@props(['initialData'])

<div x-data="{
        data: @js($initialData),
        syncing: false,
        toast: { show: false, text: '', error: false },
        showToast(text, error = false) {
            this.toast = { show: true, text, error };
            setTimeout(() => this.toast.show = false, 4000);
        },
        async fetchMatrix() {
            try {
                const res = await fetch('{{ route('app.dashboard.sinoptik-matrix') }}', { headers: { 'Accept': 'application/json' } });
                if (res.ok) this.data = await res.json();
            } catch (e) {}
        },
        async syncMatrix() {
            if (this.syncing) return;
            this.syncing = true;
            try {
                const res = await fetch('{{ route('app.dashboard.sinoptik-matrix.sync') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    }
                });
                const json = await res.json();
                if (!res.ok) throw new Error(json.message || 'Gagal sinkronisasi Sinoptik');
                this.data = json.data;
                this.showToast(json.message, false);
            } catch (e) {
                this.showToast(e.message, true);
            } finally {
                this.syncing = false;
            }
        }
    }"
    x-init="setInterval(() => fetchMatrix(), 30000)"
    class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 shadow-xs overflow-hidden transition-shadow duration-300 hover:shadow-md">

    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Monitoring Kelengkapan Data Sinoptik</h2>
                <span class="px-2.5 py-0.5 text-[11px] font-mono font-semibold rounded-md bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20" x-text="data.periode"></span>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Kelengkapan penerimaan data sinoptik per jam UTC · Auto-refresh 30 detik</p>
        </div>

        <button type="button" @click="syncMatrix()" :disabled="syncing"
                class="group inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white shadow-sm shadow-sky-600/20 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md active:scale-95 cursor-pointer">
            <svg width="14" height="14" :class="syncing ? 'animate-spin' : 'group-hover:rotate-180'" class="w-3.5 h-3.5 shrink-0 transition-transform duration-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            <span x-text="syncing ? 'Sinkronisasi...' : 'Sinkronisasi Matriks'"></span>
        </button>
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
                    <template x-for="slot in data.slots" :key="slot.hour">
                        <th class="px-0.5 py-2.5 font-mono text-[11px] font-semibold min-w-7" x-text="slot.hour"></th>
                    </template>
                    <th class="sticky right-0 z-10 bg-slate-100 dark:bg-slate-800 px-3 py-2.5 font-bold min-w-24 border-l border-slate-200 dark:border-slate-700">
                        Capaian (%)
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr class="bg-white dark:bg-slate-900">
                    <template x-for="slot in data.slots" :key="slot.hour">
                        <td class="py-3 px-0.5">
                            <template x-if="slot.status === 'present'">
                                <span class="inline-flex items-center justify-center text-emerald-500 transition-transform duration-200 hover:scale-125 cursor-default" title="Data diterima">
                                    <svg width="18" height="18" class="w-4.5 h-4.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/></svg>
                                </span>
                            </template>
                            <template x-if="slot.status === 'missing'">
                                <span class="inline-flex items-center justify-center text-rose-500 animate-pulse transition-transform duration-200 hover:scale-125 cursor-default" title="Data kosong / terlambat">
                                    <svg width="18" height="18" class="w-4.5 h-4.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd"/></svg>
                                </span>
                            </template>
                            <template x-if="slot.status === 'upcoming'">
                                <span class="inline-flex items-center justify-center text-slate-400 dark:text-slate-600 transition-transform duration-200 hover:scale-125 cursor-default" title="Belum jatuh tempo">
                                    <svg width="18" height="18" class="w-4.5 h-4.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM6.75 9.25a.75.75 0 000 1.5h6.5a.75.75 0 000-1.5h-6.5z" clip-rule="evenodd"/></svg>
                                </span>
                            </template>
                        </td>
                    </template>

                    <td class="sticky right-0 z-10 bg-white dark:bg-slate-900 px-3 py-3 border-l border-slate-200 dark:border-slate-800">
                        <span :class="{
                                'bg-emerald-500/15 text-emerald-700 border-emerald-500/30 dark:text-emerald-300': data.badge_tone === 'emerald',
                                'bg-sky-500/15 text-sky-700 border-sky-500/30 dark:text-sky-300': data.badge_tone === 'sky',
                                'bg-amber-500/15 text-amber-700 border-amber-500/30 dark:text-amber-300': data.badge_tone === 'amber',
                                'bg-rose-500/15 text-rose-700 border-rose-500/30 dark:text-rose-400': data.badge_tone === 'rose'
                              }"
                              class="inline-flex items-center px-2.5 py-0.5 rounded-full border font-mono font-bold text-xs transition-transform duration-200 hover:scale-110"
                              x-text="data.progress + '%'"></span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>