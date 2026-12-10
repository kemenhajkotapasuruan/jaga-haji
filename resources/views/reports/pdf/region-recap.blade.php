@extends('reports.pdf.layout')

@section('content')
<table>
    <thead>
        <tr>
            <th width="4%">No</th>
            <th width="14%">Kecamatan</th>
            <th width="16%">Kelurahan</th>
            <th width="7%">Kode Pos</th>
            <th>Total</th>
            <th>Berangkat</th>
            <th>Tunda</th>
            <th>Batal / Wafat</th>
            <th>Istithaah Memenuhi</th>
            <th>Lunas BPIH</th>
            <th>Paspor &amp; Visa Terima</th>
            <th>Mitigasi Aktif</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $i => $row)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td>{{ $row['district_name'] }}</td>
                <td><strong>{{ $row['subdistrict_name'] }}</strong></td>
                <td class="text-center">{{ $row['postal_code'] }}</td>
                <td class="text-right">{{ number_format($row['total']) }}</td>
                <td class="text-right">{{ number_format($row['berangkat']) }}</td>
                <td class="text-right">{{ number_format($row['tunda']) }}</td>
                <td class="text-right">{{ number_format($row['batal_wafat']) }}</td>
                <td class="text-right">{{ number_format($row['istithaah_memenuhi']) }}</td>
                <td class="text-right">{{ number_format($row['lunas']) }}</td>
                <td class="text-right">{{ number_format($row['visa_terima']) }}</td>
                <td class="text-right">{{ number_format($row['mitigasi_aktif']) }}</td>
            </tr>
        @endforeach
        <tr class="total-row">
            <td colspan="4" class="text-center">TOTAL KESELURUHAN ({{ $rows->count() }} KELURAHAN)</td>
            <td class="text-right">{{ number_format($rows->sum('total')) }}</td>
            <td class="text-right">{{ number_format($rows->sum('berangkat')) }}</td>
            <td class="text-right">{{ number_format($rows->sum('tunda')) }}</td>
            <td class="text-right">{{ number_format($rows->sum('batal_wafat')) }}</td>
            <td class="text-right">{{ number_format($rows->sum('istithaah_memenuhi')) }}</td>
            <td class="text-right">{{ number_format($rows->sum('lunas')) }}</td>
            <td class="text-right">{{ number_format($rows->sum('visa_terima')) }}</td>
            <td class="text-right">{{ number_format($rows->sum('mitigasi_aktif')) }}</td>
        </tr>
    </tbody>
</table>
@endsection
