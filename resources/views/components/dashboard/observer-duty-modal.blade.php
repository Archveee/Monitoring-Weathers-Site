@props(['initialState'])

<div x-data="{
        state: @js($initialState),
        modalOpen: false,
        selectedObserver: '',
        submitting: false,
        toastMessage: '',
        async submitObserver() {
            if (!this.selectedObserver || this.submitting) return;
            this.submitting = true;
            try {
                const res = await fetch('{{ route('app.observer-duty.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify({ observer_id: this.selectedObserver })
                });
                const json = await res.json();
                if (!res.ok) throw new Error(json.message || 'Gagal menyimpan observer.');
                this.state = json.state;
                this.modalOpen = false;
                this.toastMessage = json.message;
                setTimeout(() => this.toastMessage = '', 4500);
            } catch (e) {
                alert(e.message);
            } finally {
                this.submitting = false;
            }
        }
    }"
    class="flex flex-wrap items-center gap-3">

    {{-- Kartu Status Observer Hari Ini --}}
    <div class="inline-flex items-center gap-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 px-3.5 py-2 text-xs shadow-2xs transition-all duration-200 hover:border-sky-300 dark:hover:border-sky-700/80 hover:shadow-sm">
        <div class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400">
            <svg width="15" height="15" class="w-3.5 h-3.5 text-sky-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <span class="font-medium">Observer:</span>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[11px]">
                <span class="text-slate-400">P1:</span>
                <strong class="font-semibold text-slate-800 dark:text-slate-100" x-text="state.observer_1_name || '-'"></strong>
            </span>
            <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[11px]">
                <span class="text-slate-400">P2:</span>
                <strong class="font-semibold text-slate-800 dark:text-slate-100" x-text="state.observer_2_name || '-'"></strong>
            </span>
        </div>
    </div>

    {{-- Tombol Input Observer --}}
    <template x-if="state.needs_input">
        <button type="button" @click="modalOpen = true"
                class="relative inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-emerald-600/30 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md active:scale-95 cursor-pointer">
            <span class="relative flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-white"></span>
            </span>
            <span>Siapa Observer on Duty?</span>
        </button>
    </template>

    {{-- Toast Sukses --}}
    <div x-show="toastMessage"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-4"
         style="display: none;"
         class="fixed bottom-5 right-5 z-50 flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-xs font-semibold text-white shadow-lg">
        <svg width="16" height="16" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        <span x-text="toastMessage"></span>
    </div>

    {{-- Modal Input Observer --}}
    <div x-show="modalOpen" x-transition.opacity.duration.200ms style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs">
        <div x-show="modalOpen"
             x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="w-full max-w-lg rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-2xl space-y-5">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-4">
                <span class="inline-flex items-center rounded-full bg-emerald-500/10 border border-emerald-500/20 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 mb-2"
                      x-text="state.period_label"></span>
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Nama Observer</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Nama observer saat ini (bukan berdasar jadwal dinas)
                </p>
            </div>

            <form @submit.prevent="submitObserver" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Pilih Observer On Duty <span class="text-rose-500">*</span>
                    </label>
                    <select x-model="selectedObserver" required
                            class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white transition-all focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-hidden">
                        <option value="">-- Pilih Nama Observer --</option>
                        <template x-for="(name, id) in state.observers" :key="id">
                            <option :value="id" x-text="name"></option>
                        </template>
                    </select>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" :disabled="submitting || !selectedObserver"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 active:scale-95 cursor-pointer">
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>