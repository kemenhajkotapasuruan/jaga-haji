<x-filament-panels::page>
    @php
        $summary = $this->getSummaryMetrics();
    @endphp

    <div class="space-y-6">
        <div>
            {{ $this->form }}
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            {{-- Card 1: Rekap KBIHU --}}
            <x-filament::section>
                <x-slot name="heading">1. Rekapitulasi per KBIHU</x-slot>
                <x-slot name="description">
                    Ringkasan jumlah jamaah, konfirmasi berangkat/tunda, istithaah, pelunasan BPIH, paspor/BioVisa, dan kasus mitigasi untuk setiap KBIHU.
                </x-slot>
                <div class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-300 mb-4">
                    <span>Cakupan: <strong>{{ $summary['kbihu_rows']->count() }} Entitas KBIHU</strong></span>
                    <span>Total: <strong>{{ number_format($summary['total_jamaah']) }} Jamaah</strong></span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-filament::button tag="a" :href="$this->exportUrl('kbihu', 'excel')" color="success" icon="heroicon-o-table-cells">
                        Unduh Excel (.xlsx)
                    </x-filament::button>
                    <x-filament::button tag="a" :href="$this->exportUrl('kbihu', 'pdf')" color="danger" icon="heroicon-o-document-text">
                        Unduh PDF Resmi
                    </x-filament::button>
                </div>
            </x-filament::section>

            {{-- Card 2: Rekap Wilayah 34 Kelurahan --}}
            <x-filament::section>
                <x-slot name="heading">2. Rekapitulasi Wilayah (34 Kelurahan)</x-slot>
                <x-slot name="description">
                    Sebaran jamaah haji per Kecamatan &amp; Kelurahan (Gadingrejo, Purworejo, Bugul Kidul, Panggungrejo) lengkap dengan kode pos dan progres kesiapan.
                </x-slot>
                <div class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-300 mb-4">
                    <span>Cakupan: <strong>{{ $summary['region_count'] }} Kelurahan</strong></span>
                    <span>Lunas BPIH: <strong>{{ number_format($summary['total_lunas']) }} Jamaah</strong></span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-filament::button tag="a" :href="$this->exportUrl('region', 'excel')" color="success" icon="heroicon-o-table-cells">
                        Unduh Excel (.xlsx)
                    </x-filament::button>
                    <x-filament::button tag="a" :href="$this->exportUrl('region', 'pdf')" color="danger" icon="heroicon-o-document-text">
                        Unduh PDF Resmi
                    </x-filament::button>
                </div>
            </x-filament::section>

            {{-- Card 3: Daftar Prioritas Mitigasi --}}
            <x-filament::section>
                <x-slot name="heading">3. Daftar Prioritas Kasus Mitigasi</x-slot>
                <x-slot name="description">
                    Daftar jamaah berisiko (Tidak Istithaah, Paspor/Visa Ditolak, Belum Lunas, Anomali Data, Lansia) siap dibagikan ke KBIHU &amp; KUA.
                </x-slot>
                <div class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-300 mb-4">
                    <span>Total Kasus: <strong>{{ number_format($summary['total_mitigation']) }} Tiket</strong></span>
                    <span class="text-rose-600 font-semibold">Kritis: {{ number_format($summary['critical_mitigation']) }}</span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-filament::button tag="a" :href="$this->exportUrl('mitigation', 'excel')" color="success" icon="heroicon-o-table-cells">
                        Unduh Excel (.xlsx)
                    </x-filament::button>
                    <x-filament::button tag="a" :href="$this->exportUrl('mitigation', 'pdf')" color="danger" icon="heroicon-o-document-text">
                        Unduh PDF Resmi
                    </x-filament::button>
                </div>
            </x-filament::section>

            {{-- Card 4: Detail Kesiapan 5 Tahap --}}
            <x-filament::section>
                <x-slot name="heading">4. Daftar Detail Kesiapan Jamaah (5 Tahap)</x-slot>
                <x-slot name="description">
                    Ekspor daftar individu jamaah lengkap: Identitas, Wilayah, KBIHU, Konfirmasi, Istithaah, Pelunasan, Paspor/BioVisa, dan Kloter.
                </x-slot>
                <div class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-300 mb-4">
                    <span>Total Baris: <strong>{{ number_format($summary['total_jamaah']) }} Jamaah</strong></span>
                    <span>Format: <strong>Landscape A4 / XLSX</strong></span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-filament::button tag="a" :href="$this->exportUrl('readiness', 'excel')" color="success" icon="heroicon-o-table-cells">
                        Unduh Excel (.xlsx)
                    </x-filament::button>
                    <x-filament::button tag="a" :href="$this->exportUrl('readiness', 'pdf')" color="danger" icon="heroicon-o-document-text">
                        Unduh PDF Resmi
                    </x-filament::button>
                </div>
            </x-filament::section>

            {{-- Card 5: Penggabungan Mahram & Pendampingan --}}
            <x-filament::section>
                <x-slot name="heading">5. Daftar Penggabungan Mahram &amp; Pendampingan Lansia</x-slot>
                <x-slot name="description">
                    Ekspor seluruh usulan penggabungan/pendampingan lengkap dengan Porsi Awal, Porsi Gabung, No. HP/WA, Arah, Status Usulan, Istithaah, Pelunasan, dan Status Pengumpulan Paspor.
                </x-slot>
                <div class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-300 mb-4">
                    <span>Total Usulan: <strong>{{ number_format($summary['total_mergers']) }} Pengajuan</strong></span>
                    <span class="text-emerald-600 font-semibold">Disetujui: {{ number_format($summary['approved_mergers']) }}</span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-filament::button tag="a" :href="$this->exportUrl('mergers', 'excel')" color="success" icon="heroicon-o-table-cells">
                        Unduh Excel (.xlsx)
                    </x-filament::button>
                </div>
            </x-filament::section>

            {{-- Card 6: Daftar Mutasi Keluar & Masuk --}}
            <x-filament::section>
                <x-slot name="heading">6. Daftar Mutasi Jamaah (Keluar &amp; Masuk)</x-slot>
                <x-slot name="description">
                    Ekspor seluruh data mutasi (Antar Kab/Kota &amp; Antar Provinsi) lengkap dengan Kota/Provinsi/Embarkasi Asal &amp; Tujuan, Bank BPS, Alasan, No. Surat, dan Status Mutasi.
                </x-slot>
                <div class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-300 mb-4">
                    <span>Mutasi Keluar: <strong class="text-rose-600">{{ number_format($summary['total_mutations_out']) }}</strong></span>
                    <span>Mutasi Masuk: <strong class="text-emerald-600">{{ number_format($summary['total_mutations_in']) }}</strong></span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-filament::button tag="a" :href="$this->exportUrl('mutations', 'excel')" color="success" icon="heroicon-o-table-cells">
                        Unduh Excel (.xlsx)
                    </x-filament::button>
                </div>
            </x-filament::section>
        </div>

        {{-- Live Preview Rekap KBIHU --}}
        <x-filament::section heading="Pratinjau Langsung: Rekapitulasi per KBIHU">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left divide-y divide-gray-200 dark:divide-gray-700">
                    <thead>
                        <tr class="text-xs uppercase text-gray-500">
                            <th class="py-2 px-3">KBIHU</th>
                            <th class="py-2 px-3 text-right">Total</th>
                            <th class="py-2 px-3 text-right">Berangkat</th>
                            <th class="py-2 px-3 text-right">Tunda</th>
                            <th class="py-2 px-3 text-right">Istithaah</th>
                            <th class="py-2 px-3 text-right">Lunas</th>
                            <th class="py-2 px-3 text-right">Visa Terima</th>
                            <th class="py-2 px-3 text-right">Mitigasi Aktif</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($summary['kbihu_rows'] as $row)
                            <tr>
                                <td class="py-2 px-3 font-medium">{{ $row['label'] }}</td>
                                <td class="py-2 px-3 text-right font-semibold">{{ number_format($row['total']) }}</td>
                                <td class="py-2 px-3 text-right text-emerald-600">{{ number_format($row['berangkat']) }}</td>
                                <td class="py-2 px-3 text-right text-amber-600">{{ number_format($row['tunda']) }}</td>
                                <td class="py-2 px-3 text-right">{{ number_format($row['istithaah_memenuhi']) }}</td>
                                <td class="py-2 px-3 text-right text-emerald-700 font-semibold">{{ number_format($row['lunas']) }}</td>
                                <td class="py-2 px-3 text-right">{{ number_format($row['visa_terima']) }}</td>
                                <td class="py-2 px-3 text-right {{ $row['mitigasi_aktif'] > 0 ? 'text-rose-600 font-semibold' : 'text-gray-400' }}">
                                    {{ number_format($row['mitigasi_aktif']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
