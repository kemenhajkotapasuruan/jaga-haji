<x-filament-panels::page>
    <div class="space-y-6">
        <form wire:submit="runCommit" class="space-y-4">
            {{ $this->form }}

            <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                <x-filament::button
                    type="button"
                    color="warning"
                    icon="heroicon-o-eye"
                    wire:click="runPreview"
                    wire:loading.attr="disabled"
                >
                    Simulasi (Preview Anomali)
                </x-filament::button>

                <x-filament::button
                    type="submit"
                    color="primary"
                    icon="heroicon-o-cloud-arrow-up"
                    wire:loading.attr="disabled"
                >
                    Jalankan Import & Simpan ke Database
                </x-filament::button>
            </div>
        </form>

        @if (! empty($this->lastResults))
            <x-filament::section heading="Ringkasan Hasil Proses Terakhir">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left divide-y divide-gray-200 dark:divide-gray-700">
                        <thead>
                            <tr class="text-xs uppercase text-gray-500">
                                <th class="py-2 px-3">Sumber / Sheet</th>
                                <th class="py-2 px-3">Status</th>
                                <th class="py-2 px-3 text-right">Total Baris</th>
                                <th class="py-2 px-3 text-right">Baru</th>
                                <th class="py-2 px-3 text-right">Update</th>
                                <th class="py-2 px-3 text-right">Anomali</th>
                                <th class="py-2 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($this->lastResults as $res)
                                <tr>
                                    <td class="py-2 px-3 font-medium">
                                        {{ $res['source_type'] }}
                                        <div class="text-xs text-gray-500">{{ $res['file_name'] }}</div>
                                    </td>
                                    <td class="py-2 px-3">
                                        <x-filament::badge :color="$res['status'] === 'COMPLETED' ? 'success' : 'warning'">
                                            {{ $res['status'] }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="py-2 px-3 text-right">{{ number_format($res['total_rows']) }}</td>
                                    <td class="py-2 px-3 text-right text-emerald-600 font-semibold">{{ number_format($res['inserted_rows']) }}</td>
                                    <td class="py-2 px-3 text-right text-sky-600 font-semibold">{{ number_format($res['updated_rows']) }}</td>
                                    <td class="py-2 px-3 text-right font-semibold {{ $res['anomaly_rows'] > 0 ? 'text-rose-600' : 'text-gray-500' }}">
                                        {{ number_format($res['anomaly_rows']) }}
                                    </td>
                                    <td class="py-2 px-3 text-right">
                                        <a href="{{ \App\Filament\Resources\ImportBatchResource::getUrl('view', ['record' => $res['id']]) }}"
                                           class="text-primary-600 hover:underline font-medium">
                                            Lihat Detail & Anomali →
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
