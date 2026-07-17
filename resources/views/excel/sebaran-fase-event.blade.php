<table>
    <thead>
        <tr>
            <th colspan="7" style="text-align: center; font-weight: bold; font-size: 14pt;">YAYASAN SANTO YAKOBUS</th>
        </tr>
        <tr>
            <th colspan="7" style="text-align: center; font-weight: bold; font-size: 12pt;">SEBARAN FASE EVENT</th>
        </tr>
        <tr>
            <th colspan="7" style="text-align: center; font-weight: bold;">UNIT: {{ $orgName }}</th>
        </tr>
        <tr></tr>
        <tr>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">No</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Unit / Divisi</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Nama Event</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Fase Saat Ini</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Skor Desain</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Skor Perencanaan</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Skor Persiapan</th>
        </tr>
    </thead>
    <tbody>
        @foreach($events as $index => $event)
        <tr>
            <td style="border: 1px solid #000000; text-align: center;">{{ $index + 1 }}</td>
            <td style="border: 1px solid #000000;">{{ $event['unit'] }}</td>
            <td style="border: 1px solid #000000;">{{ $event['nama_event'] }}</td>
            <td style="border: 1px solid #000000; text-align: center; font-weight: bold;">{{ $event['fase'] }}</td>
            <td style="border: 1px solid #000000; text-align: center;">{{ $event['skor_desain'] }}</td>
            <td style="border: 1px solid #000000; text-align: center;">{{ $event['skor_perencanaan'] }}</td>
            <td style="border: 1px solid #000000; text-align: center;">{{ $event['skor_persiapan'] }}</td>
        </tr>
        @endforeach
        <tr></tr>

        {{-- RINGKASAN PER UNIT --}}
        <tr>
            <td colspan="7" style="font-weight: bold; font-size: 12pt; border-top: 2px solid #000000;">RINGKASAN JUMLAH EVENT PER UNIT</td>
        </tr>
        <tr>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Unit / Divisi</th>
            @foreach($faseUrut as $fase)
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">{{ $fase }}</th>
            @endforeach
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Total</th>
        </tr>
        @foreach($perOrgSummaryRows as $row)
        @php $rowTotal = array_sum(array_slice($row, 1, 5)); @endphp
        <tr>
            <td style="border: 1px solid #000000;">{{ $row['unit'] }}</td>
            @foreach($faseUrut as $fase)
            <td style="border: 1px solid #000000; text-align: center;">{{ $row[$fase] }}</td>
            @endforeach
            <td style="border: 1px solid #000000; text-align: center; font-weight: bold;">{{ $rowTotal }}</td>
        </tr>
        @endforeach
        <tr></tr>

        {{-- RINGKASAN KESELURUHAN --}}
        <tr>
            <td colspan="7" style="font-weight: bold; font-size: 12pt; border-top: 2px solid #000000;">RINGKASAN JUMLAH EVENT PER FASE (KESELURUHAN)</td>
        </tr>
        <tr>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Fase</th>
            <th colspan="6" style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Jumlah Event</th>
        </tr>
        @foreach($counts as $fase => $jumlah)
        <tr>
            <td style="border: 1px solid #000000; text-align: center;">{{ $fase }}</td>
            <td colspan="6" style="border: 1px solid #000000; text-align: center; font-weight: bold;">{{ $jumlah }}</td>
        </tr>
        @endforeach
        <tr>
            <td style="border: 1px solid #000000; text-align: center; font-weight: bold;">TOTAL</td>
            <td colspan="6" style="border: 1px solid #000000; text-align: center; font-weight: bold;">{{ array_sum($counts) }}</td>
        </tr>
    </tbody>
</table>
