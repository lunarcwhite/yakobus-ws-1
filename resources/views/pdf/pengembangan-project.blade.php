<!DOCTYPE html>
<html>
<head>
    <style>
        body {
            font-family: sans-serif;
            font-size: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table,
        th,
        td {
            border: 1px solid black;
        }

        th,
        td {
            padding: 8px;
            text-align: left;
        }

fea        th {
            background-color: #f2f2f2;
        }

    </style>
</head>
<body>
    <table>
        <thead>
            <tr>
                <th style="width: 5%">No</th>
                <th>Nama Project</th>
                <th>Unit</th>
                <th>PIC</th>
            </tr>
        </thead>
        <tbody>
            @foreach($records as $index => $record)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $record->nama_program_kerja }}</td>
                <td>{{ $record->organization->nama_organization }}</td>
                <td>{{ \App\Utils\ProgramKerjaPicPicker::getPicAktor($record)->employee->nama }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

</body>
</html>
