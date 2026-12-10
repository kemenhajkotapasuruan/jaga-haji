@extends('reports.pdf.layout')

@section('content')
<table>
    <thead>
        <tr>
            <th width="4%">No</th>
            <th width="20%">Nama KBIHU</th>
            <th>Total</th>
            <th>Berangkat</th>
            <th>Tunda</th>
            <th>Batal / Wafat</th>
            <th>Belum Konf.</th>
            <th>Istithaah Memenuhi</th>
            <th>Tidak Istithaah</th>
            <th>Lunas BPIH</th>
            <th>Paspor &amp; Visa Terima</th>
            <th>Visa Tolak / Perbaiki</th>
            <th>Mitigasi Aktif</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $i => $row)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td><strong>{{ $row['label'] }}</strong></td>
                <td class="text-right">{{ number_format($row['total']) }}</td>
                <td class="text-right">{{ number_format($row['berangkat']) }}</td>
                <td class="text-right">{{ number_format($row['tunda']) }}</td>
                <td class="text-right">{{ number_format($row['batal_wafat']) }}</td>
                <td class="text-right">{{ number_format($row['belum_konfirmasi']) }}</td>
                <td class="text-right">{{ number_format($row['istithaah_memenuhi']) }}</td>
                <td class="text-right">{{ number_format($row['istithaah_tidak']) }}</td>
                <td class="text-right">{{ number_format($row['lunas']) }}</td>
                <td class="text-right">{{ number_format($row['visa_terima']) }}</td>
                <td class="text-right">{{ number_format($row['visa_tolak_perbaiki']) }}</td>
                <td class="text-right">{{ number_format($row['mitigasi_aktif']) }}</td>
            </tr>
        @endforeach
        <tr class="total-row">
            <td colspan="2" class="text-center">TOTAL KESELURUHAN</td>
            <td class="text-right">{{ number_format($rows->sum('total')) }}</td>
            <td class="text-right">{{ number_format($rows->sum('berangkat')) }}</td>
            <td class="text-right">{{ number_format($rows->sum('tunda')) }}</td>
            <td class="text-right">{{ number_format($rows->sum('batal_wafat')) }}</td>
            <td class="text-right">{{ number_format($rows->sum('belum_konfirmasi')) }}</td>
            <td class="text-right">{{ number_format($rows->sum('istithaah_memenuhi')) }}</td>
            <td class="text-right">{{ number_format($rows->sum('istithaah_tidak')) }}</td>
            <td class="text-right">{{ number_format($rows->sum('lunas')) }}</td>
            <td class="text-right">{{ number_format($rows->sum('visa_terima')) }}</td>
            <td class="text-right">{{ number_format($rows->sum('visa_tolak_perbaiki')) }}</td>
            <td class="text-right">{{ number_format($rows->sum('mitigasi_aktif')) }}</td>
        </tr>
    </tbody>
</table>
@endsection
