@extends('reports.pdf.layout')

@section('content')
<div style="margin-bottom: 8px; font-size: 9px;">
    <strong>Kloter:</strong> {{ $kloter->code }} ({{ $kloter->embarkation_code }}) |
    <strong>Penerbangan:</strong> {{ $kloter->flight_no ?? '-' }} |
    <strong>Jadwal Berangkat:</strong> {{ $kloter->departure_at?->format('d/m/Y H:i') ?? '-' }} |
    <strong>TPHI:</strong> {{ $kloter->lead_officer_name ?? '-' }} |
    <strong>TKHI:</strong> {{ $kloter->medical_officer_name ?? '-' }} |
    <strong>Terisi:</strong> {{ $enrollments->count() }} / {{ $kloter->capacity }} Jamaah
</div>

<table>
    <thead>
        <tr>
            <th width="3%">No</th>
            <th width="6%">Romb / Regu</th>
            <th width="10%">No. Porsi</th>
            <th width="16%">Nama Jamaah</th>
            <th width="10%">No. Paspor</th>
            <th width="5%">JK / Usia</th>
            <th width="12%">KBIHU</th>
            <th width="11%">Medis / Tag</th>
            <th width="6%">Koper</th>
            <th width="6%">Seragam</th>
            <th width="6%">Gelang</th>
            <th width="9%">Buku Manasik</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($enrollments as $i => $e)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td class="text-center">R{{ $e->rombongan ?? '-' }} / G{{ $e->regu ?? '-' }}</td>
                <td class="text-center">{{ $e->pilgrim?->no_porsi ?? '-' }}</td>
                <td><strong>{{ $e->pilgrim?->full_name ?? '-' }}</strong></td>
                <td class="text-center">{{ $e->document?->passport_no ?? '-' }}</td>
                <td class="text-center">{{ $e->pilgrim?->gender ?? '-' }} / {{ $e->pilgrim?->age ?? '-' }}</td>
                <td>{{ $e->kbihu?->name ?? '-' }}</td>
                <td>
                    {{ $e->healthRecord?->needs_companion ? 'Pendampingan' : 'Mandiri' }}
                    @if ($e->operationalTags->isNotEmpty())
                        <br><small>{{ $e->operationalTags->pluck('name')->implode(', ') }}</small>
                    @endif
                </td>
                <td class="text-center">{{ $e->has_suitcase ? '✓' : '-' }}</td>
                <td class="text-center">{{ $e->has_uniform ? '✓' : '-' }}</td>
                <td class="text-center">{{ $e->has_bracelet ? '✓' : '-' }}</td>
                <td class="text-center">{{ $e->has_manasik_book ? '✓' : '-' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="12" class="text-center">Belum ada jamaah ditempatkan pada kloter ini.</td>
            </tr>
        @endforelse
    </tbody>
</table>
@endsection
