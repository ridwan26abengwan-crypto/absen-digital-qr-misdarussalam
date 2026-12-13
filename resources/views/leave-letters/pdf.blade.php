<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $letterTitle }} - {{ $student->full_name }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 16mm 20mm 16mm 20mm;
        }
        body {
            font-family: DejaVu Serif, Georgia, serif;
            font-size: 11pt;
            color: #111827;
            line-height: 1.55;
            margin: 0;
            padding: 0;
        }
        .kop-table { width: 100%; border-collapse: collapse; }
        .kop-logo { width: 22mm; text-align: center; vertical-align: middle; }
        .kop-logo img { width: 18mm; height: 18mm; object-fit: contain; }
        .kop-text { text-align: center; vertical-align: middle; line-height: 1.25; }
        .yayasan { font-size: 10pt; font-weight: bold; color: #087F5B; margin: 0; text-transform: uppercase; letter-spacing: 0.8px; }
        .sekolah { font-size: 14pt; font-weight: bold; color: #17365D; margin: 1.5px 0; text-transform: uppercase; }
        .level { font-size: 10.5pt; font-weight: bold; color: #17365D; margin: 0 0 2px 0; text-transform: uppercase; }
        .alamat { font-size: 8.5pt; color: #334155; margin: 0; }
        .kop-line-top { border-top: 2.5px solid #17365D; margin-top: 6px; }
        .kop-line-bottom { border-top: 1px solid #17365D; margin-top: 2px; margin-bottom: 16px; }
        .judul { text-align: center; margin-bottom: 16px; }
        .judul h2 { font-size: 12.5pt; text-transform: uppercase; text-decoration: underline; margin: 0 0 3px 0; }
        .judul p { font-size: 10pt; margin: 0; }
        .indent { text-indent: 10mm; text-align: justify; margin: 0 0 10px 0; }
        table.bio { width: 100%; margin: 8px 0 12px 0; border-collapse: collapse; }
        table.bio td { padding: 2.5px 2px; vertical-align: top; font-size: 11pt; }
        table.ttd { width: 100%; margin-top: 28px; border-collapse: collapse; }
        table.ttd td { width: 50%; text-align: center; vertical-align: top; font-size: 10.5pt; }
        .arsip { margin-top: 34px; border-top: 1px solid #cbd5e1; padding-top: 4px; font-size: 8pt; color: #64748b; }
    </style>
</head>
<body>
    @if(file_exists(public_path('images/kop-surat-resmi.png')))
        <div style="margin-bottom: 14px;">
            <img src="{{ public_path('images/kop-surat-resmi.png') }}" alt="Kop Surat Resmi" style="width: 100%; height: auto;">
        </div>
    @else
        <table class="kop-table">
            <tr>
                <td class="kop-logo">
                    @if($school->logo_path && file_exists(storage_path('app/public/' . $school->logo_path)))
                        <img src="{{ storage_path('app/public/' . $school->logo_path) }}" alt="Logo">
                    @else
                        <div style="width:17mm;height:17mm;border:2px solid #087F5B;border-radius:4px;line-height:17mm;font-weight:bold;color:#17365D;margin:0 auto;font-family:DejaVu Sans, sans-serif;">MI</div>
                    @endif
                </td>
                <td class="kop-text">
                    <p class="yayasan">{{ $school->foundation_name }}</p>
                    <p class="sekolah">{{ $school->school_name }}</p>
                    <p class="level">{{ $school->madrasah_level }}</p>
                    <p class="alamat">{{ $school->address }}</p>
                </td>
                <td style="width:22mm;"></td>
            </tr>
        </table>
        <div class="kop-line-top"></div>
        <div class="kop-line-bottom"></div>
    @endif

    <div class="judul">
        <h2>{{ $letterTitle }}</h2>
        <p>Nomor : {{ $letterNumber }}</p>
    </div>

    <p style="font-style:italic; margin: 0 0 10px 0;">Assalamu'alaikum Warahmatullahi Wabarakatuh.</p>

    <p class="indent">
        Yang bertanda tangan di bawah ini, Pihak Madrasah {{ $school->school_name }} bersama Orang Tua/Wali peserta didik, menerangkan bahwa peserta didik berikut:
    </p>

    <table class="bio">
        <tr><td style="width:48mm;">Nama Lengkap</td><td style="width:4mm;">:</td><td><strong>{{ $student->full_name }}</strong></td></tr>
        <tr><td>NIS / NISN</td><td>:</td><td>{{ $student->nis }} / {{ $student->nisn ?? '-' }}</td></tr>
        <tr><td>Kelas / Rombel</td><td>:</td><td>{{ $classroom?->name ?? '-' }} (Tahun Pelajaran {{ $activeYear?->label ?? '-' }})</td></tr>
        <tr><td>Nama Orang Tua / Wali</td><td>:</td><td>{{ $parentName }}</td></tr>
        <tr><td>Nomor Telepon / HP</td><td>:</td><td>{{ $parentPhone }}</td></tr>
        <tr>
            <td>Hari / Tanggal Izin</td><td>:</td>
            <td><strong>
                {{ $startDate->translatedFormat('l, d F Y') }}
                @if($endDate->ne($startDate))
                    s.d. {{ $endDate->translatedFormat('l, d F Y') }}
                @endif
                @if($leaveTime)
                    (Pukul {{ $leaveTime }} WIB)
                @endif
            </strong></td>
        </tr>
        <tr><td>Alasan / Keperluan</td><td>:</td><td>{{ $reason }}</td></tr>
    </table>

    <p class="indent">
        @if($letterType === 'izin_pulang_awal')
            Dengan ini diberikan izin meninggalkan kegiatan belajar mengajar lebih awal sesuai jadwal yang tertera di atas, dengan tetap memperhatikan tanggung jawab tugas pembelajaran yang diberikan oleh guru kelas.
        @elseif($letterType === 'dispensasi')
            Dengan ini diberikan dispensasi tidak mengikuti kegiatan belajar mengajar di kelas pada waktu tersebut guna mengikuti kegiatan resmi yang dimaksud.
        @elseif($letterType === 'izin_sakit')
            Berdasarkan keterangan dari orang tua/wali, peserta didik tersebut berhalangan mengikuti kegiatan belajar mengajar dikarenakan sakit, dan status kehadirannya dicatat sebagai izin sakit pada sistem absensi madrasah.
        @else
            Berdasarkan permohonan izin dari orang tua/wali, peserta didik tersebut diberikan izin tidak mengikuti kegiatan belajar mengajar pada tanggal tersebut di atas.
        @endif
    </p>

    <p class="indent">
        Demikian surat izin ini dibuat dengan sebenar-benarnya untuk dapat dipergunakan sebagaimana mestinya. Atas perhatian dan kerja sama Bapak/Ibu, kami ucapkan terima kasih.
    </p>

    <p style="font-style:italic; margin: 0;">Wassalamu'alaikum Warahmatullahi Wabarakatuh.</p>

    <table class="ttd">
        <tr>
            <td>
                <p style="margin:0;">&nbsp;</p>
                <p style="margin:0;">Orang Tua / Wali Peserta Didik,</p>
                <br><br><br><br>
                <p style="margin:0;"><strong><u>{{ $parentName }}</u></strong></p>
            </td>
            <td>
                <p style="margin:0;">Pinangsari, {{ $printedAt->translatedFormat('d F Y') }}</p>
                <p style="margin:0;">Mengetahui, Kepala Madrasah / Wali Kelas</p>
                <br><br><br><br>
                <p style="margin:0;"><strong><u>{{ $school->headmaster_name ?? 'Kepala Madrasah' }}</u></strong></p>
                @if($school->headmaster_nip)
                    <p style="margin:2px 0 0 0; font-size:9.5pt;">NIP. {{ $school->headmaster_nip }}</p>
                @endif
            </td>
        </tr>
    </table>

    <table class="arsip" style="width:100%; border-collapse:collapse;">
        <tr>
            <td>Arsip Sistem Absensi Digital {{ $school->card_header_title }}</td>
            <td style="text-align:right;">Dicetak: {{ $printedAt->translatedFormat('d/m/Y H:i') }} WIB</td>
        </tr>
    </table>
</body>
</html>
