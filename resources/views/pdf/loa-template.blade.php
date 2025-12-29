<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Letter of Acceptance</title>
    <style>
        @page {
            margin: 2cm;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            line-height: 1.6;
            color: #000;
        }

        .header {
            text-align: left;
            margin-bottom: 20px;
            font-size: 11pt;
        }

        .header table {
            width: 100%;
            border-collapse: collapse;
        }

        .header td {
            padding: 2px 0;
            vertical-align: top;
        }

        .header td:first-child {
            width: 80px;
        }

        .header td:nth-child(2) {
            width: 10px;
            text-align: center;
        }

        .title {
            text-align: center;
            font-weight: bold;
            font-size: 14pt;
            margin: 30px 0 20px 0;
            text-decoration: underline;
        }

        .content {
            text-align: justify;
            margin-bottom: 15px;
        }

        .identity-table {
            margin: 20px 0;
            width: 100%;
        }

        .identity-table td {
            padding: 3px 0;
            vertical-align: top;
        }

        .identity-table td:first-child {
            width: 150px;
        }

        .identity-table td:nth-child(2) {
            width: 10px;
            text-align: center;
        }

        .section-title {
            font-weight: bold;
            margin: 20px 0 10px 0;
        }

        .footer {
            margin-top: 40px;
            text-align: right;
        }

        .signature-area {
            margin-top: 60px;
            text-align: center;
        }

        .signature-image {
            max-width: 150px;
            max-height: 80px;
            margin: 10px 0;
        }

        .underline {
            text-decoration: underline;
            font-weight: bold;
        }

        .date {
            margin-bottom: 80px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <table>
            <tr>
                <td>Nomor</td>
                <td>:</td>
                <td>{{ $nomor_surat }}</td>
            </tr>
            <tr>
                <td>Lampiran</td>
                <td>:</td>
                <td>-</td>
            </tr>
            <tr>
                <td>Hal</td>
                <td>:</td>
                <td>Penerimaan Mahasiswa Peserta Program Studi Independen Bersertifikat (SIB) Mandiri 3 di PT Nurul Fikri Cipta Inovasi.</td>
            </tr>
        </table>
    </div>

    <!-- Title -->
    <div class="title">
        LETTER OF ACCEPTANCE (LoA)
    </div>

    <!-- Opening -->
    <div class="content">
        Saya yang bertanda tangan di bawah ini :
    </div>

    <!-- Admin Identity -->
    <table class="identity-table">
        <tr>
            <td>Nama</td>
            <td>:</td>
            <td>{{ $admin_nama }}</td>
        </tr>
        <tr>
            <td>Jabatan</td>
            <td>:</td>
            <td>{{ $admin_jabatan }}</td>
        </tr>
        <tr>
            <td>Mitra</td>
            <td>:</td>
            <td>NF Academy</td>
        </tr>
        <tr>
            <td>Alamat</td>
            <td>:</td>
            <td>Jl. Lenteng Agung Raya No. 20C Srengseng Sawah Jagakarsa, Jakarta Selatan 12640</td>
        </tr>
    </table>

    <!-- Section 1 -->
    <div class="content">
        Selaku penanggung­jawab Program Studi Independen Bersertifikat (SIB) Mandiri 3.
    </div>

    <!-- Participant Identity -->
    <div class="section-title">
        Nama Lengkap
    </div>
    <table class="identity-table">
        <tr>
            <td>NIM</td>
            <td>:</td>
            <td>{{ $nim }}</td>
        </tr>
        <tr>
            <td>Universitas</td>
            <td>:</td>
            <td>{{ $universitas }}</td>
        </tr>
        <tr>
            <td>Aktivis</td>
            <td>:</td>
            <td>{{ $aktivitas }}</td>
        </tr>
    </table>

    <!-- Section 2 -->
    <div class="content">
        Selaku peserta <strong>Aktif</strong> di Program Studi Independen Bersertifikat (SIB) Mandiri 3.
    </div>

    <!-- Section 3 -->
    <div class="content">
        Selaku penanggungjawab Program Studi Independen Bersertifikat (SIB) Mandiri Angkatan 3,
        dengan ini menyatakan bahwa nama peserta di atas merupakan peserta Aktif terlampir dalam
        Program Studi Independen Bersertifikat (SIB) di PT Nurul Fikri Cipta Inovasi dengan
        pelaksanaan program pada (September 2025 - Januari 2026).
    </div>

    <!-- Section 4 -->
    <div class="content">
        Demikian surat ini kami sampaikan sebagai kelengkapan syarat administrasi Program Studi
        Independen Bersertifikat (SIB) Mandiri Berdampak. Angkatan 3, dan dapat dipergunakan
        sebagaimana mestinya. Atas perhatian dan kerja sama yang baik, kami ucapkan terima kasih.
        Konversi Maksimal 20 SKS ke program studi formal di perguruan tinggi
    </div>

    <!-- Footer with Signature -->
    <div class="footer">
        <div class="date">
            Depok, {{ $tanggal }}
        </div>

        @if($signature_path)
        <div class="signature-area">
            <img src="{{ $signature_path }}" alt="Signature" class="signature-image">
        </div>
        @else
        <div style="margin-top: 80px;"></div>
        @endif

        <div>
            <span class="underline">{{ $admin_nama }}</span>
        </div>
    </div>
</body>
</html>
