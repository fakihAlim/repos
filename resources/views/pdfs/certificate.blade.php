<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #0f172a;
            margin: 36px 42px;
            line-height: 1.55;
        }
        .header {
            border-bottom: 3px solid #1e3a8a;
            padding-bottom: 12px;
            margin-bottom: 24px;
        }
        .campus {
            font-size: 16px;
            font-weight: bold;
            color: #1e3a8a;
            text-transform: uppercase;
        }
        .unit {
            font-size: 12px;
            color: #334155;
        }
        .title-block {
            text-align: center;
            margin-bottom: 22px;
        }
        .title-block h1 {
            font-size: 15px;
            margin: 0 0 4px 0;
            text-decoration: underline;
            color: #0f172a;
        }
        .title-block .number {
            font-size: 12px;
            color: #334155;
        }
        table.meta {
            width: 100%;
            border-collapse: collapse;
            margin: 16px 0 20px 0;
        }
        table.meta td {
            padding: 5px 4px;
            vertical-align: top;
        }
        table.meta td.label {
            width: 150px;
            color: #334155;
        }
        table.meta td.colon {
            width: 14px;
        }
        .footer-grid {
            width: 100%;
            margin-top: 34px;
        }
        .footer-grid td {
            vertical-align: top;
        }
        .qr-box {
            width: 150px;
        }
        .qr-caption {
            font-size: 9px;
            color: #475569;
            margin-top: 4px;
        }
        .signature {
            text-align: left;
            padding-left: 110px;
        }
    </style>
</head>
<body>
    <div class="header">
        @if (file_exists(public_path('images/logo-uvers-blue.png')))
            <img src="{{ public_path('images/logo-uvers-blue.png') }}" alt="Logo UVERS" style="height: 36px; margin-bottom: 6px;">
        @endif
        <div class="campus">{{ $campusName }}</div>
        <div class="unit">Unit Pelaksana Teknis Perpustakaan — Repository Ilmiah Kampus</div>
    </div>

    <div class="title-block">
        <h1>SURAT KETERANGAN UNGGAH KARYA ILMIAH</h1>
        <div class="number">Nomor: {{ $certificateNumber }}</div>
    </div>

    <p>
        Kepala Perpustakaan {{ $campusName }} menerangkan bahwa mahasiswa di bawah ini telah mengunggah dan memenuhi validasi naskah tugas akhir pada sistem Repository Kampus:
    </p>

    <table class="meta">
        <tr>
            <td class="label">Nama Mahasiswa</td>
            <td class="colon">:</td>
            <td><strong>{{ $author->name }}</strong></td>
        </tr>
        <tr>
            <td class="label">NIM</td>
            <td class="colon">:</td>
            <td>{{ $author->nim_nidn }}</td>
        </tr>
        <tr>
            <td class="label">Program Studi</td>
            <td class="colon">:</td>
            <td>{{ $author->prodi ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Fakultas</td>
            <td class="colon">:</td>
            <td>{{ $author->fakultas ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Judul Skripsi</td>
            <td class="colon">:</td>
            <td>{{ $submission->title }}</td>
        </tr>
        <tr>
            <td class="label">Tahun</td>
            <td class="colon">:</td>
            <td>{{ $submission->year }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Validasi</td>
            <td class="colon">:</td>
            <td>{{ $issuedAt->format('d F Y') }}</td>
        </tr>
    </table>

    <p>
        Demikian surat keterangan ini diterbitkan secara otomatis sebagai bukti sah penyimpanan karya ilmiah pada Repository Kampus.
    </p>

    <table class="footer-grid">
        <tr>
            <td class="qr-box">
                <img src="{{ $qrBase64 }}" width="115" height="115" alt="QR Verifikasi">
                <div class="qr-caption">Kode Verifikasi:<br>{{ $uuid }}</div>
            </td>
            <td class="signature">
                Diterbitkan pada {{ $issuedAt->format('d F Y') }}<br>
                {{ $signerName }}<br><br><br><br>
                <strong>NIP. {{ $signerNip }}</strong>
            </td>
        </tr>
    </table>
</body>
</html>
