<div class="space-y-4">
    <template x-for="table in tables" :key="table.key">
        <section x-show="activeTable === table.key"
                 x-cloak
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="dch-print-card overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/90 shadow-xs transition-shadow duration-300 hover:shadow-md">
            {{-- TABLE HEADER --}}
            <div class="flex flex-col gap-2 border-b border-slate-200 dark:border-slate-800 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="table.title"></h3>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400" x-text="table.description"></p>
                </div>

                <div class="flex items-center gap-2">
                    <span class="rounded-lg bg-sky-50 px-2.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-sky-700 dark:bg-sky-500/10 dark:text-sky-400">
                        UTC
                    </span>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1.5 font-mono text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                          x-text="payload.filter.month_label + ' ' + payload.filter.year"></span>
                </div>
            </div>

            {{-- TABLE BODY --}}
            <div class="max-h-[680px] overflow-auto">
                <table class="w-full min-w-max border-separate border-spacing-0 text-xs">
                    <thead class="sticky top-0 z-20">
                        <tr class="bg-slate-100 dark:bg-slate-800">
                            <th class="sticky left-0 z-30 border-b border-r border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 px-3 py-3 text-left font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                                Tanggal
                            </th>
                            <template x-for="column in table.columns.slice(1)" :key="column.key">
                                <th class="border-b border-slate-200 dark:border-slate-700 px-3 py-3 text-center font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300"
                                    x-text="column.label"></th>
                            </template>
                        </tr>
                    </thead>

                    <tbody>
                        <template x-for="row in payload.days" :key="row.date">
                            <tr class="transition-colors duration-150 hover:bg-sky-50/70 dark:hover:bg-sky-950/30"
                                :class="{
                                    'bg-amber-50/60 dark:bg-amber-950/15': row.is_weekend,
                                    'bg-rose-50/60 dark:bg-rose-950/15': row.is_extreme
                                }">
                                <td class="sticky left-0 z-10 border-b border-r border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-900 px-3 py-2.5 font-semibold text-slate-700 dark:text-slate-200"
                                    :class="{
                                        'bg-amber-50 dark:bg-amber-950/40': row.is_weekend,
                                        'bg-rose-50 dark:bg-rose-950/40': row.is_extreme
                                    }"
                                    x-text="row.day_label"></td>

                                <template x-for="column in table.columns.slice(1)" :key="column.key">
                                    <td class="border-b border-slate-100 dark:border-slate-800 px-3 py-2.5 text-center font-mono tabular-nums text-slate-700 dark:text-slate-300"
                                        x-text="formatCell(readPath(row, column.key), column)"></td>
                                </template>
                            </tr>
                        </template>
                    </tbody>

                    {{-- MONTHLY FOOTER --}}
                    <tfoot class="sticky bottom-0 z-20">
                        <tr class="bg-sky-50 dark:bg-sky-950/50">
                            <td class="sticky left-0 z-30 border-t border-sky-200 dark:border-sky-900 bg-sky-50 dark:bg-sky-950 px-3 py-3 text-left text-[10px] font-extrabold uppercase tracking-wider text-sky-800 dark:text-sky-300">
                                <span x-text="table.footerLabel"></span>
                            </td>
                            <template x-for="column in table.columns.slice(1)" :key="column.key">
                                <td class="border-t border-sky-200 dark:border-sky-900 px-3 py-3 text-center font-mono text-[11px] font-bold text-sky-800 dark:text-sky-300"
                                    x-text="formatCell(
                                        column.footerKey
                                            ? readPath(payload.footer[table.footerGroup], column.footerKey)
                                            : null,
                                        column
                                    )"></td>
                            </template>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="flex flex-col gap-1 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 px-4 py-2.5 text-[10px] text-slate-500 dark:text-slate-400 sm:flex-row sm:items-center sm:justify-between">
                <span>Jumlah tanggal: <strong x-text="payload.days.length"></strong></span>
                <span>
                    <span class="mr-1 inline-block h-2 w-2 rounded-xs bg-amber-300"></span>Akhir pekan
                    <span class="ml-3 mr-1 inline-block h-2 w-2 rounded-xs bg-rose-300"></span>Nilai ekstrem
                </span>
            </div>
        </section>
    </template>
</div>