@extends('reports.pdf.layout')

@section('content')
@php
    $statusLabel = match ($kloter->pramanifest_status) {
        'REQUEST_VISA_FINAL' => 'FINAL REQUEST VISA (TERKUNCI — SE-3/PL/2026 E.7.d)',
        'REVIEW_KANWIL' => 'REVIEW KANWIL',
        default => 'DRAFT PENYUSUNAN',
    };
@endphp

<div style="margin-bottom: 8px; padding: 6px 8px; border: 1px solid #c9a961; background: #faf7ee; font-size: 8.5px; line-height: 1.45;">
    <strong>Dasar Regulasi:</strong> SE Dirjen Pelayanan Haji Kemenhaj RI No. <strong>SE-3/PL/2026</strong> tentang Mekanisme Pengkloteran dan Penyusunan Pramanifest<br>
    <strong>Kloter:</strong> {{ $kloter->code }} ({{ $kloter->embarkation_name ?: $kloter->embarkation_code }}) |
    <strong>Maskapai / Flight:</strong> {{ $kloter->airline ?? '-' }} / {{ $kloter->flight_no ?? '-' }} |
    <strong>Jadwal Berangkat:</strong> {{ $kloter->departure_at?->format('d/m/Y H:i') ?? '-' }} |
    <strong>Status:</strong> {{ $statusLabel }}
    @if ($kloter->spma_number) | <strong>No. SPMA:</strong> {{ $kloter->spma_number }} @endif
    <br>
    <strong>Kapasitas Pesawat:</strong> {{ $report['capacity'] }} seat |
    <strong>Petugas Kloter:</strong> {{ $report['officer_seats'] }} |
    <strong>TPHD:</strong> {{ $report['tphd_seats'] }} |
    <strong>Jemaah Pramanifest (E.7.f):</strong> {{ $report['filled_pilgrims'] }} / {{ $report['max_pilgrim_seats'] }} |
    <strong>Load Factor:</strong> {{ $report['load_factor'] }}% |
    <strong>Prioritas Kelas Bisnis (E.6):</strong> {{ $report['business_class']['total'] }} |
    <strong>Kartu Nusuk OSS:</strong> {{ $report['nusuk_counts']['DIDISTRIBUSIKAN_OSS'] }}/{{ $report['filled_pilgrims'] }}
</div>

{{-- Tabel 1: Struktur Kafilah & Distribusi Pemimpin Kafilah (SE-3/PL/2026 E.3, E.4, E.8) --}}
<div style="font-size: 9px; font-weight: bold; margin: 6px 0 4px;">A. Struktur Organisasi Kloter &amp; Distribusi Pemimpin Kafilah/Group (SE-3/PL/2026 E.3, E.4, E.8)</div>
<table style="margin-bottom: 10px;">
    <thead>
        <tr>
            <th width="14%">Kafilah / Group</th>
            <th width="22%">Pemimpin Kafilah (E.8)</th>
            <th width="16%">Nama Petugas</th>
            <th width="10%">Jemaah Kafilah</th>
            <th width="11%">Rombongan</th>
            <th width="15%">Ketua Rombongan</th>
            <th width="12%">Jml Regu</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($report['kafilah_summary'] as $kaf)
            @php $rombs = array_values($kaf['rombongans']); $rs = max(1, count($rombs)); @endphp
            @foreach ($rombs as $idx => $romb)
                <tr>
                    @if ($idx === 0)
                        <td rowspan="{{ $rs }}" class="text-center"><strong>{{ $kaf['label'] }}</strong></td>
                        <td rowspan="{{ $rs }}">{{ $kaf['role_title'] }}</td>
                        <td rowspan="{{ $rs }}">{{ $kaf['officer_name'] ?: '-' }}</td>
                        <td rowspan="{{ $rs }}" class="text-center">{{ $kaf['count'] }} / 94</td>
                    @endif
                    <td class="text-center">Romb. {{ $romb['rombongan'] }} ({{ $romb['count'] }}/45)</td>
                    <td>{{ $romb['karom_name'] ?: '-' }}</td>
                    <td class="text-center">{{ $romb['regu_count'] }} Regu</td>
                </tr>
            @endforeach
        @endforeach
    </tbody>
</table>

{{-- Tabel 2: Daftar Jemaah Pramanifest --}}
<div style="font-size: 9px; font-weight: bold; margin: 6px 0 4px;">B. Daftar Jemaah Pramanifest Request Visa</div>
<table>
    <thead>
        <tr>
            <th width="3%">No</th>
            <th width="8%">Kaf / Romb / Regu</th>
            <th width="7%">Peran</th>
            <th width="9%">No. Porsi</th>
            <th width="15%">Nama Jemaah</th>
            <th width="9%">No. Paspor</th>
            <th width="5%">JK/Usia</th>
            <th width="11%">Wilayah (Kec/Kel)</th>
            <th width="10%">KBIHU</th>
            <th width="10%">Kelas Bisnis (E.6)</th>
            <th width="7%">Kartu Nusuk</th>
            <th width="6%">Lunas</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($enrollments as $i => $e)
            @php
                $roleShort = match ($e->kloter_role) {
                    'KAROM' => 'KAROM',
                    'KARU' => 'KARU',
                    default => 'Jemaah',
                };
                $bizShort = match ($e->business_class_priority) {
                    'LANSIA' => 'Lansia',
                    'DISABILITAS' => 'Disabilitas',
                    'RESTI' => 'Resti',
                    'PENDAMPING' => 'Pendamping',
                    default => '-',
                };
                $nusukShort = match ($e->nusuk_card_status) {
                    'DIDISTRIBUSIKAN_OSS' => 'OSS ✓',
                    'TERBIT' => 'Terbit',
                    default => 'Belum',
                };
            @endphp
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td class="text-center">K{{ $e->kafilah ?? '-' }} / R{{ $e->rombongan ?? '-' }} / {{ $e->kloter_role === 'KAROM' ? 'KRM' : 'G' . ($e->regu ?? '-') }}</td>
                <td class="text-center"><strong>{{ $roleShort }}</strong></td>
                <td class="text-center">{{ $e->pilgrim?->no_porsi ?? '-' }}</td>
                <td>
                    <strong>{{ $e->pilgrim?->full_name ?? '-' }}</strong>
                    @if ($e->pilgrim?->familyGroup?->group_code)
                        <br><small>Kel: {{ $e->pilgrim->familyGroup->group_code }}</small>
                    @endif
                </td>
                <td class="text-center">{{ $e->document?->passport_no ?? '-' }}</td>
                <td class="text-center">{{ $e->pilgrim?->gender ?? '-' }}/{{ $e->pilgrim?->age ?? '-' }}</td>
                <td>{{ $e->pilgrim?->district?->name ?? '-' }}<br><small>{{ $e->pilgrim?->subdistrict?->name ?? '' }}</small></td>
                <td>{{ $e->kbihu?->name ?? '-' }}</td>
                <td class="text-center">{{ $bizShort }}</td>
                <td class="text-center">{{ $nusukShort }}</td>
                <td class="text-center">{{ $e->payment?->payment_status === 'LUNAS' ? 'Lunas' : 'Belum' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="12" class="text-center">Belum ada jemaah ditempatkan pada kloter ini.</td>
            </tr>
        @endforelse
    </tbody>
</table>

@if (isset($replacements) && $replacements->isNotEmpty())
    <div style="font-size: 9px; font-weight: bold; margin: 10px 0 4px;">C. Riwayat Mekanisme Batal-Ganti (SE-3/PL/2026 E.7.e)</div>
    <table>
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="12%">Tanggal</th>
                <th width="12%">Posisi</th>
                <th width="22%">Jemaah Diganti</th>
                <th width="12%">Alasan</th>
                <th width="22%">Jemaah Pengganti</th>
                <th width="16%">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($replacements as $idx => $rep)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center">{{ $rep->replaced_at?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td class="text-center">K{{ $rep->kafilah }}/R{{ $rep->rombongan }}/{{ $rep->regu ? 'G' . $rep->regu : 'KRM' }}</td>
                    <td>{{ $rep->replacedEnrollment?->pilgrim?->no_porsi }} — {{ $rep->replacedEnrollment?->pilgrim?->full_name }}</td>
                    <td class="text-center">{{ $rep->reason === 'MENINGGAL_DUNIA' ? 'Meninggal Dunia' : 'Sakit' }}</td>
                    <td>{{ $rep->replacementEnrollment?->pilgrim?->no_porsi }} — {{ $rep->replacementEnrollment?->pilgrim?->full_name }}</td>
                    <td>{{ $rep->reason_notes ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
@endsection
