<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTypeLabel }} - {{ $school->school_name }}</title>
    <style>
        @page { margin: 14mm 15mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #17365D; }
        .kop { width: 100%; border-bottom: 3px double #17365D; padding-bottom: 10px; margin-bottom: 14px; }
        .kop td { vertical-align: middle; }
        .kop-logo { width: 70px; text-align: center; }
        .kop-logo img { width: 60px; height: 60px; object-fit: contain; }
        .kop-text { text-align: center; }
        .kop-yayasan { font-size: 10px; font-weight: bold; color: #087F5B; margin: 0; letter-spacing: 1px; }
        .kop-sekolah { font-size: 15px; font-weight: bold; color: #17365D; margin: 2px 0; }
        .kop-level { font-size: 11px; font-weight: bold; color: #17365D; margin: 0 0 3px 0; }
        .kop-alamat { font-size: 9px; color: #475569; margin: 0; }
        .title-box { text-align: center; margin-bottom: 12px; }
        .title-box h2 { font-size: 12px; text-transform: uppercase; margin: 0 0 3px 0; }
        .title-box p { font-size: 9.5px; color: #475569; margin: 0; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th { background: #17365D; color: #FFFFFF; padding: 6px 5px; border: 1px solid #cbd5e1; font-size: 9px; text-align: center; }
        table.data td { padding: 5px; border: 1px solid #cbd5e1; font-size: 9px; }
        .tc { text-align: center; }
        .ttd { width: 100%; margin-top: 24px; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; font-size: 9.5px; }
    </style>
</head>
<body>
    @if(file_exists(public_path('images/kop-surat-resmi.png')))
        <div style="text-align:center; margin-bottom:12px;">
            <img src="{{ public_path('images/kop-surat-resmi.png') }}" alt="Kop Surat Resmi" style="width: 82%; height: auto;">
        </div>
    @else
        <table class="kop">
            <tr>
                <td class="kop-logo">
                    @if($school->logo_path && file_exists(storage_path('app/public/' . $school->logo_path)))
                        <img src="{{ storage_path('app/public/' . $school->logo_path) }}" alt="Logo">
                    @else
                        <div style="width:54px;height:54px;border:2px solid #087F5B;border-radius:10px;line-height:52px;font-weight:bold;color:#17365D;margin:0 auto;">MI</div>
                    @endif
                </td>
                <td class="kop-text">
                    <p class="kop-yayasan">{{ $school->foundation_name }}</p>
                    <p class="kop-sekolah">{{ $school->school_name }}</p>
                    <p class="kop-level">{{ $school->madrasah_level }}</p>
                    <p class="kop-alamat">{{ $school->address }}</p>
                </td>
                <td style="width:70px;"></td>
            </tr>
        </table>
    @endif

    <div class="title-box">
        <h2>{{ $reportTypeLabel }}</h2>
        <p>Tahun Pelajaran {{ $activeYear?->label ?? '-' }} &bull; Periode: {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }} &bull; Hari Efektif: {{ $effectiveDays }} Hari</p>
    </div>

    <table class="data">
        <thead>
            <tr>
                <th>No</th>
                <th>NIS</th>
                <th>Nama Peserta Didik</th>
                <th>Kelas</th>
                <th>Efektif</th>
                <th>Hadir</th>
                <th>Terlambat</th>
                <th>Sakit</th>
                <th>Izin</th>
                <th>Alpa</th>
                <th>Persentase</th>
            </tr>
        </thead>
        <tbody>
            @foreach($studentSummaries as $idx => $item)
                <tr>
                    <td class="tc">{{ $idx + 1 }}</td>
                    <td class="tc">{{ $item['student']->nis }}</td>
                    <td><strong>{{ $item['student']->full_name }}</strong></td>
                    <td class="tc">{{ $item['classroom']?->name ?? '-' }}</td>
                    <td class="tc">{{ $effectiveDays }}</td>
                    <td class="tc">{{ $item['hadir'] }}</td>
                    <td class="tc">{{ $item['terlambat'] }}</td>
                    <td class="tc">{{ $item['sakit'] }}</td>
                    <td class="tc">{{ $item['izin'] }}</td>
                    <td class="tc">{{ $item['alpa'] }}</td>
                    <td class="tc"><strong>{{ $item['percentage'] }}%</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="ttd">
        <tr>
            <td>
                <p>Mengetahui,</p>
                <p>Kepala Madrasah</p>
                <br><br><br>
                <p><strong><u>{{ $school->headmaster_name ?? 'Kepala Madrasah' }}</u></strong></p>
                @if($school->headmaster_nip)
                    <p>NIP. {{ $school->headmaster_nip }}</p>
                @endif
            </td>
            <td>
                <p>Subang, {{ now('Asia/Jakarta')->translatedFormat('d F Y') }}</p>
                <p>Operator / Petugas Absensi</p>
                <br><br><br>
                <p><strong><u>{{ auth()->user()?->name }}</u></strong></p>
            </td>
        </tr>
    </table>
</body>
</html>
