@extends('reports.pdf.layout')

@section('content')
<table>
    <thead>
        <tr>
            <th class="danger" width="3%">No</th>
            <th class="danger" width="8%">Prioritas</th>
            <th class="danger" width="10%">No. Porsi</th>
            <th class="danger" width="14%">Nama Jamaah</th>
            <th class="danger" width="11%">KBIHU / Kec.</th>
            <th class="danger" width="9%">No. HP / WA</th>
            <th class="danger" width="15%">Masalah Mitigasi</th>
            <th class="danger" width="22%">Rekomendasi / Keterangan</th>
            <th class="danger" width="8%">Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($cases as $i => $case)
            @php
                $badgeClass = match($case->severity) {
                    'CRITICAL' => 'badge-critical',
                    'HIGH' => 'badge-high',
                    default => 'badge-medium',
                };
            @endphp
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td class="text-center">
                    <span class="badge {{ $badgeClass }}">{{ $case->severity }}</span><br>
                    <small>{{ $case->rule_code }}</small>
                </td>
                <td class="text-center">{{ $case->enrollment?->pilgrim?->no_porsi ?? '-' }}</td>
                <td><strong>{{ $case->enrollment?->pilgrim?->full_name ?? '-' }}</strong></td>
                <td>
                    {{ $case->enrollment?->kbihu?->name ?? '-' }}<br>
                    <small>{{ $case->enrollment?->pilgrim?->district?->name ?? '-' }}</small>
                </td>
                <td>{{ $case->enrollment?->pilgrim?->phone_mobile ?? '-' }}</td>
                <td><strong>{{ $case->title }}</strong></td>
                <td>{{ $case->description ?? '-' }}</td>
                <td class="text-center">{{ $case->status }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="9" class="text-center">Tidak ada kasus mitigasi sesuai filter yang dipilih.</td>
            </tr>
        @endforelse
    </tbody>
</table>
@endsection
