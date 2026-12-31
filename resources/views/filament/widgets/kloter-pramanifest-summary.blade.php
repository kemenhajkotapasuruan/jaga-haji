<x-filament-widgets::widget>
    @php
        $data = $this->getReportData();
        $kloter = $data['kloter'] ?? null;
        $report = $data['report'] ?? null;
    @endphp

    @if ($kloter && $report)
        <x-filament::section>
            <x-slot name="heading">
                Audit Kepatuhan &amp; Peta Struktur Pramanifest — SE-3/PL/2026 ({{ $kloter->code }})
            </x-slot>

            <x-slot name="description">
                {{ $kloter->embarkation_name ?: $kloter->embarkation_code }}
                @if ($kloter->airline) &bull; {{ $kloter->airline }} @endif
                &bull; Kapasitas Pesawat: {{ $report['capacity'] }} seat ({{ $kloter->total_kafilah }} Kafilah / {{ $kloter->total_rombongan }} Rombongan)
                @if ($kloter->is_last_kloter) &bull; <strong>KLOTER TERAKHIR (Prioritas Mutasi Masuk &amp; Tertunda)</strong> @endif
            </x-slot>

            <x-slot name="headerEnd">
                @if ($kloter->isPramanifestFinal())
                    <x-filament::badge color="success" icon="heroicon-m-lock-closed">
                        FINAL REQUEST VISA (TERKUNCI — E.7.d)
                    </x-filament::badge>
                @elseif ($kloter->pramanifest_status === 'REVIEW_KANWIL')
                    <x-filament::badge color="warning" icon="heroicon-m-clipboard-document-check">
                        REVIEW KANWIL
                    </x-filament::badge>
                @else
                    <x-filament::badge color="gray" icon="heroicon-m-pencil-square">
                        DRAFT PENYUSUNAN
                    </x-filament::badge>
                @endif
            </x-slot>

            {{-- 4 Ringkasan KPI Utama --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.85rem; margin-bottom: 1.15rem;">
                <div style="padding: 0.9rem 1rem; border-radius: 0.85rem; border: 1px solid rgba(184, 148, 30, 0.25); background: rgba(250, 247, 238, 0.65);">
                    <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #78716c;">
                        Seat Pramanifest (E.7.f)
                    </div>
                    <div style="font-size: 1.45rem; font-weight: 700; margin-top: 0.2rem; color: {{ $report['filled_pilgrims'] > $report['max_pilgrim_seats'] ? '#dc2626' : '#0f6938' }};">
                        {{ $report['filled_pilgrims'] }} / {{ $report['max_pilgrim_seats'] }}
                    </div>
                    <div style="font-size: 0.74rem; color: #57534e; margin-top: 0.2rem;">
                        Load Factor: <strong>{{ $report['load_factor'] }}%</strong> ({{ $report['officer_seats'] }} petugas + {{ $report['tphd_seats'] }} TPHD) &bull; Sisa: {{ $report['remaining_pilgrim_seats'] }}
                    </div>
                </div>

                <div style="padding: 0.9rem 1rem; border-radius: 0.85rem; border: 1px solid {{ $report['is_compliant'] ? 'rgba(15, 105, 56, 0.28)' : 'rgba(220, 38, 38, 0.35)' }}; background: {{ $report['is_compliant'] ? 'rgba(15, 105, 56, 0.06)' : 'rgba(220, 38, 38, 0.06)' }};">
                    <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #78716c;">
                        Kepatuhan SE-3/PL/2026
                    </div>
                    <div style="font-size: 1.35rem; font-weight: 700; margin-top: 0.2rem; color: {{ $report['is_compliant'] ? '#0f6938' : '#dc2626' }};">
                        {{ $report['is_compliant'] ? 'MEMENUHI' : count($report['hard_violations']) . ' PELANGGARAN' }}
                    </div>
                    <div style="font-size: 0.74rem; color: #57534e; margin-top: 0.2rem;">
                        Kafilah &le;94 &bull; Romb &le;45 (1 Karom) &bull; Regu &le;11 (1 Karu)
                    </div>
                </div>

                <div style="padding: 0.9rem 1rem; border-radius: 0.85rem; border: 1px solid rgba(184, 148, 30, 0.25); background: rgba(250, 247, 238, 0.65);">
                    <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #78716c;">
                        Prioritas Kelas Bisnis (E.6)
                    </div>
                    <div style="font-size: 1.45rem; font-weight: 700; margin-top: 0.2rem; color: #9e7c16;">
                        {{ $report['business_class']['total'] }} Jemaah
                    </div>
                    <div style="font-size: 0.74rem; color: #57534e; margin-top: 0.2rem;">
                        Lansia: {{ $report['business_class']['LANSIA'] }} &bull; Disab: {{ $report['business_class']['DISABILITAS'] }} &bull; Resti: {{ $report['business_class']['RESTI'] }} &bull; Pendamping: {{ $report['business_class']['PENDAMPING'] }}
                    </div>
                </div>

                <div style="padding: 0.9rem 1rem; border-radius: 0.85rem; border: 1px solid rgba(184, 148, 30, 0.25); background: rgba(250, 247, 238, 0.65);">
                    <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #78716c;">
                        Kartu Nusuk Masar (OSS — E.7.c)
                    </div>
                    <div style="font-size: 1.45rem; font-weight: 700; margin-top: 0.2rem; color: #0f6938;">
                        {{ $report['nusuk_counts']['DIDISTRIBUSIKAN_OSS'] }} / {{ $report['filled_pilgrims'] }}
                    </div>
                    <div style="font-size: 0.74rem; color: #57534e; margin-top: 0.2rem;">
                        Terbit: {{ $report['nusuk_counts']['TERBIT'] }} &bull; Belum: {{ $report['nusuk_counts']['BELUM'] }} &bull; Batal-Ganti: {{ $report['replacements_count'] }}
                    </div>
                </div>
            </div>

            {{-- Peringatan & Pelanggaran --}}
            @if (! empty($report['hard_violations']))
                <div style="margin-bottom: 0.85rem; padding: 0.75rem 1rem; border-radius: 0.75rem; background: rgba(220, 38, 38, 0.08); border: 1px solid rgba(220, 38, 38, 0.35); color: #991b1b; font-size: 0.82rem;">
                    <strong>Pelanggaran Wajib Diperbaiki Sebelum Finalisasi Request Visa:</strong>
                    <ul style="margin: 0.35rem 0 0 1.1rem; list-style: disc;">
                        @foreach ($report['hard_violations'] as $v)
                            <li>{{ $v }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (! empty($report['warnings']))
                <div style="margin-bottom: 1rem; padding: 0.7rem 1rem; border-radius: 0.75rem; background: rgba(217, 119, 6, 0.08); border: 1px solid rgba(217, 119, 6, 0.32); color: #92400e; font-size: 0.8rem;">
                    <strong>Catatan Pemeriksaan Pramanifest:</strong>
                    <ul style="margin: 0.3rem 0 0 1.1rem; list-style: disc;">
                        @foreach ($report['warnings'] as $w)
                            <li>{{ $w }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Tabel Peta Struktur Kafilah / Group & Rombongan (SE-3/PL/2026 E.3, E.4, E.8) --}}
            <div style="overflow-x: auto; border: 1px solid rgba(168, 134, 44, 0.22); border-radius: 0.85rem;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem;">
                    <thead>
                        <tr style="background: rgba(250, 245, 232, 0.9); border-bottom: 1px solid rgba(168, 134, 44, 0.22); text-align: left;">
                            <th style="padding: 0.6rem 0.75rem; font-weight: 700;">Kafilah / Group (Maks. 94)</th>
                            <th style="padding: 0.6rem 0.75rem; font-weight: 700;">Pemimpin Kafilah (E.8)</th>
                            <th style="padding: 0.6rem 0.75rem; font-weight: 700;">Rombongan (Maks. 45)</th>
                            <th style="padding: 0.6rem 0.75rem; font-weight: 700;">Ketua Rombongan (Karom)</th>
                            <th style="padding: 0.6rem 0.75rem; font-weight: 700;">Sebaran Regu (Maks. 11 / Regu)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['kafilah_summary'] as $kaf)
                            @php
                                $rombList = array_values($kaf['rombongans']);
                                $rowspan = max(1, count($rombList));
                            @endphp
                            @foreach ($rombList as $idx => $romb)
                                <tr style="border-bottom: 1px solid rgba(168, 134, 44, 0.14);">
                                    @if ($idx === 0)
                                        <td rowspan="{{ $rowspan }}" style="padding: 0.55rem 0.75rem; vertical-align: middle; border-right: 1px solid rgba(168, 134, 44, 0.14); font-weight: 700;">
                                            {{ $kaf['label'] }}
                                            <div style="margin-top: 0.2rem; font-size: 0.72rem; font-weight: 600; color: {{ $kaf['is_valid'] ? '#0f6938' : '#dc2626' }};">
                                                {{ $kaf['count'] }} / 94 Jemaah
                                            </div>
                                        </td>
                                        <td rowspan="{{ $rowspan }}" style="padding: 0.55rem 0.75rem; vertical-align: middle; border-right: 1px solid rgba(168, 134, 44, 0.14);">
                                            <div style="font-weight: 600;">{{ $kaf['role_title'] }}</div>
                                            <div style="font-size: 0.74rem; color: #78716c;">{{ $kaf['officer_name'] ?: 'Belum diisi' }}</div>
                                        </td>
                                    @endif
                                    <td style="padding: 0.5rem 0.75rem;">
                                        <strong>Romb. {{ $romb['rombongan'] }}</strong>
                                        <span style="margin-left: 0.35rem; font-size: 0.74rem; font-weight: 600; color: {{ $romb['is_valid'] ? ($romb['count'] > 0 ? '#0f6938' : '#a8a29e') : '#dc2626' }};">
                                            ({{ $romb['count'] }} / 45)
                                        </span>
                                    </td>
                                    <td style="padding: 0.5rem 0.75rem;">
                                        {{ $romb['karom_name'] ?: ($romb['count'] > 0 ? 'Belum ditunjuk' : '-') }}
                                    </td>
                                    <td style="padding: 0.5rem 0.75rem;">
                                        @if (! empty($romb['regus']))
                                            <div style="display: flex; flex-wrap: wrap; gap: 0.3rem;">
                                                @foreach ($romb['regus'] as $rg)
                                                    <span style="display: inline-block; padding: 0.12rem 0.48rem; border-radius: 9999px; font-size: 0.71rem; font-weight: 600; border: 1px solid {{ $rg['is_valid'] ? 'rgba(15, 105, 56, 0.28)' : 'rgba(220, 38, 38, 0.4)' }}; background: {{ $rg['is_valid'] ? 'rgba(15, 105, 56, 0.08)' : 'rgba(220, 38, 38, 0.10)' }}; color: {{ $rg['is_valid'] ? '#0f6938' : '#b91c1c' }};">
                                                        Regu {{ $rg['regu'] }}: {{ $rg['count'] }}/11{{ $rg['karu_name'] ? ' ✓' : '' }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span style="color: #a8a29e;">Kosong</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endif
</x-filament-widgets::widget>
