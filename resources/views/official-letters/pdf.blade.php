<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $letter->category_label }} - {{ $letter->letter_number }}</title>
    <style>
        @page { size: A4 portrait; margin: 14mm 22mm 16mm 22mm; }
        body {
            font-family: DejaVu Serif, Georgia, serif;
            font-size: 11pt;
            color: #111827;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }
        .judul { text-align: center; margin: 8px 0 14px 0; }
        .judul h2 { font-size: 13pt; text-transform: uppercase; text-decoration: underline; margin: 0 0 3px 0; letter-spacing: 0.4px; }
        .judul p { font-size: 11pt; margin: 0; }
        table.meta { width: 100%; border-collapse: collapse; margin: 6px 0 12px 0; font-size: 11pt; }
        table.meta td { padding: 2px 2px; vertical-align: top; }
        table.bio { width: 92%; margin: 4px 0 10px 8mm; border-collapse: collapse; font-size: 11pt; }
        table.bio td { padding: 2px 2px; vertical-align: top; }
        .body-text { text-align: justify; white-space: pre-line; margin: 8px 0 12px 0; font-size: 11pt; }
        table.ttd { width: 100%; margin-top: 24px; border-collapse: collapse; }
        table.ttd td { width: 50%; vertical-align: top; font-size: 11pt; }
    </style>
</head>
<body>
@php
    $isTugas = in_array($letter->category, ['tugas_operator', 'tugas_guru', 'tugas_bimtek'], true);
    $isSp = in_array($letter->category, ['sp_1', 'sp_2', 'sp_3'], true);
    $isPanggilan = $letter->category === 'panggilan_wali';
@endphp

    @if(file_exists(public_path('images/kop-surat-resmi.png')))
        <div style="margin-bottom: 12px;">
            <img src="{{ public_path('images/kop-surat-resmi.png') }}" alt="Kop Surat Resmi" style="width: 100%; height: auto;">
        </div>
    @endif

    @if($isTugas)
        <div class="judul">
            <h2>{{ $letter->category === 'tugas_guru' ? 'SURAT PENUGASAN GURU' : 'SURAT TUGAS' }}</h2>
            <p>Nomor : {{ $letter->letter_number }}</p>
        </div>

        <p style="margin:0 0 4px 0;">Yang bertanda tangan di bawah ini:</p>
        <table class="bio">
            <tr><td style="width:38mm;">Nama</td><td style="width:5mm;">:</td><td><strong>{{ $school->headmaster_name ?? 'Kepala Madrasah' }}</strong></td></tr>
            <tr><td>NIP</td><td>:</td><td>{{ $school->headmaster_nip ?? '-' }}</td></tr>
            <tr><td>Jabatan</td><td>:</td><td>Kepala {{ $school->school_name }}</td></tr>
            <tr><td>Alamat</td><td>:</td><td>Desa Pinangsari, Kec. Ciasem, Kab. Subang</td></tr>
        </table>

        <p style="margin:6px 0 4px 0;">Dengan ini menugaskan kepada:</p>
        <table class="bio">
            <tr><td style="width:38mm;">Nama</td><td style="width:5mm;">:</td><td><strong>{{ $letter->recipient_name }}</strong></td></tr>
            @if($letter->teacher?->nip_nuptk)
                <tr><td>NIP / NUPTK</td><td>:</td><td>{{ $letter->teacher->nip_nuptk }}</td></tr>
            @endif
            <tr><td>Jabatan</td><td>:</td><td>{{ $letter->recipient_position ?: ($letter->teacher?->position ?? 'Guru / Tenaga Kependidikan MI Darussalam') }}</td></tr>
            @if($letter->event_date)
                <tr><td>Hari / Tanggal</td><td>:</td><td>{{ $letter->event_date->translatedFormat('l, d F Y') }}</td></tr>
            @endif
            @if($letter->event_time)
                <tr><td>Waktu</td><td>:</td><td>{{ $letter->event_time }}</td></tr>
            @endif
            @if($letter->event_location)
                <tr><td>Tempat</td><td>:</td><td>{{ $letter->event_location }}</td></tr>
            @endif
        </table>

        <div class="body-text">{{ $letter->body }}</div>

        <p style="margin:0;">Demikian surat {{ $letter->category === 'tugas_guru' ? 'penugasan' : 'tugas' }} ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.</p>

        <table class="ttd">
            <tr>
                <td></td>
                <td style="padding-left:14mm;">
                    <p style="margin:0;">Subang, {{ $printedAt->translatedFormat('d F Y') }}</p>
                    <p style="margin:0;">Kepala MI Darussalam,</p>
                    <br><br><br><br>
                    <p style="margin:0;"><strong><u>{{ $school->headmaster_name ?? 'Kepala Madrasah' }}</u></strong></p>
                    @if($school->headmaster_nip)
                        <p style="margin:2px 0 0 0; font-size:10pt;">NIP. {{ $school->headmaster_nip }}</p>
                    @endif
                </td>
            </tr>
        </table>
    @else
        <table class="meta">
            <tr><td style="width:24mm;">Nomor</td><td style="width:5mm;">:</td><td>{{ $letter->letter_number }}</td></tr>
            <tr><td>Lampiran</td><td>:</td><td>-</td></tr>
            <tr><td>Perihal</td><td>:</td><td><strong>{{ $letter->subject }}</strong></td></tr>
        </table>

        <div style="margin: 8px 0 12px 0; font-size: 11pt;">
            <p style="margin:0;">Kepada Yth.</p>
            <p style="margin:0;"><strong>Bapak/Ibu {{ $letter->recipient_name }}</strong></p>
            @if($isPanggilan && $letter->student?->activeClassAssignment?->classroom)
                <p style="margin:0;">Kelas {{ $letter->student->activeClassAssignment->classroom->name }}</p>
            @endif
            <p style="margin:0;">di tempat</p>
        </div>

        <p style="margin:0 0 6px 0; font-style:italic;">Assalamu'alaikum Warahmatullahi Wabarakatuh.</p>
        <p style="margin:0 0 6px 0;">Dengan hormat,</p>

        @if($isSp)
            <table class="bio">
                <tr><td style="width:38mm;">Nama</td><td style="width:5mm;">:</td><td><strong>{{ $letter->recipient_name }}</strong></td></tr>
                <tr><td>NIP / NUPTK</td><td>:</td><td>{{ $letter->teacher?->nip_nuptk ?? '-' }}</td></tr>
                <tr><td>Jabatan</td><td>:</td><td>{{ $letter->recipient_position ?: ($letter->teacher?->position ?? 'Guru / Tenaga Kependidikan') }}</td></tr>
                <tr><td>Unit Kerja</td><td>:</td><td>MI Darussalam, Kecamatan Ciasem, Kabupaten Subang</td></tr>
            </table>
        @elseif($isPanggilan && $letter->student)
            <table class="bio">
                <tr><td style="width:38mm;">Nama Siswa</td><td style="width:5mm;">:</td><td><strong>{{ $letter->student->full_name }}</strong></td></tr>
                <tr><td>NISN / NIS</td><td>:</td><td>{{ $letter->student->nisn ?? '-' }} / {{ $letter->student->nis }}</td></tr>
                <tr><td>Kelas</td><td>:</td><td>{{ $letter->student->activeClassAssignment?->classroom?->name ?? '-' }}</td></tr>
                <tr><td>Wali Kelas</td><td>:</td><td>{{ $letter->student->activeClassAssignment?->classroom?->homeroomTeacher?->full_name ?? '-' }}</td></tr>
            </table>
        @endif

        <div class="body-text">{{ $letter->body }}</div>

        @if($isPanggilan && ($letter->event_date || $letter->event_time || $letter->event_location))
            <p style="margin:4px 0;">Pertemuan akan dilaksanakan pada:</p>
            <table class="bio">
                @if($letter->event_date)
                    <tr><td style="width:38mm;">Hari / Tanggal</td><td style="width:5mm;">:</td><td><strong>{{ $letter->event_date->translatedFormat('l, d F Y') }}</strong></td></tr>
                @endif
                @if($letter->event_time)
                    <tr><td>Pukul</td><td>:</td><td>{{ $letter->event_time }}</td></tr>
                @endif
                @if($letter->event_location)
                    <tr><td>Tempat</td><td>:</td><td>{{ $letter->event_location }}</td></tr>
                @endif
                <tr><td>Bertemu dengan</td><td>:</td><td>Kepala Madrasah / Wali Kelas</td></tr>
            </table>
        @endif

        <p style="margin:6px 0; text-align:justify;">Demikian surat ini kami sampaikan. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.</p>
        <p style="margin:0; font-style:italic;">Wassalamu'alaikum Warahmatullahi Wabarakatuh.</p>

        <table class="ttd">
            <tr>
                <td>
                    <p style="margin:0;">Yang menerima,</p>
                    <p style="margin:0;">{{ $isPanggilan ? 'Orang Tua/Wali Murid' : 'Guru/Tenaga Kependidikan' }}</p>
                    <br><br><br><br>
                    @if($isPanggilan)
                        <p style="margin:0;"><strong>(________________________)</strong></p>
                    @else
                        <p style="margin:0;"><strong><u>{{ $letter->recipient_name }}</u></strong></p>
                    @endif
                    <p style="margin:2px 0 0 0; font-size:10pt;">Tanggal: ______________________</p>
                </td>
                <td>
                    <p style="margin:0;">Subang, {{ $printedAt->translatedFormat('d F Y') }}</p>
                    <p style="margin:0;">Kepala MI Darussalam,</p>
                    <br><br><br><br>
                    <p style="margin:0;"><strong><u>{{ $school->headmaster_name ?? 'Kepala Madrasah' }}</u></strong></p>
                    @if($school->headmaster_nip)
                        <p style="margin:2px 0 0 0; font-size:10pt;">NIP. {{ $school->headmaster_nip }}</p>
                    @endif
                </td>
            </tr>
        </table>
    @endif
</body>
</html>
