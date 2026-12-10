@extends('reports.pdf.layout')

@section('content')
<table>
    <thead>
        <tr>
            <th width="3%">No</th>
            <th width="10%">No. Porsi</th>
            <th width="15%">Nama Jamaah</th>
            <th width="12%">Wilayah</th>
            <th width="11%">KBIHU</th>
            <th width="8%">Kategori</th>
            <th width="8%">Konfirmasi</th>
            <th width="10%">Istithaah</th>
            <th width="7%">Pelunasan</th>
            <th width="9%">Paspor / Visa</th>
            <th width="7%">Risiko</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($enrollments as $i => $e)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td class="text-center">{{ $e->pilgrim?->no_porsi ?? '-' }}</td>
                <td><strong>{{ $e->pilgrim?->full_name ?? '-' }}</strong></td>
                <td>{{ $e->pilgrim?->district?->name ?? '-' }} / {{ $e->pilgrim?->subdistrict?->name ?? '-' }}</td>
                <td>{{ $e->kbihu?->name ?? '-' }}</td>
                <td class="text-center">{{ $e->quota_category }}</td>
                <td class="text-center">{{ $e->departure_status }}</td>
                <td class="text-center">{{ $e->healthRecord?->istithaah_status ?? 'BELUM_PERIKSA' }}</td>
                <td class="text-center">{{ $e->payment?->payment_status ?? 'BELUM_LUNAS' }}</td>
                <td class="text-center">
                    {{ $e->document?->verification_status ?? 'BELUM_PASPOR' }}
                    @if ($e->document?->passport_no)
                        <br><small>{{ $e->document->passport_no }}</small>
                    @endif
                </td>
                <td class="text-center">{{ $e->open_mitigation_cases_count ?? 0 }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="11" class="text-center">Tidak ada data jamaah sesuai filter.</td>
            </tr>
        @endforelse
    </tbody>
</table>
@endsection
