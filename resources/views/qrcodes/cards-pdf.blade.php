<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Absensi Digital (KTP) - {{ $school->card_header_title }}</title>
    <style>
        @page { margin: 8mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0E2440; margin: 0; padding: 0; }
        table.grid { width: 100%; border-collapse: separate; border-spacing: 6mm 4mm; }
        td.card-slot { width: 85.6mm; vertical-align: top; padding: 0; }
        .ktp-card {
            width: 85.6mm;
            height: 53.98mm;
            border: 1.5px solid #17365D;
            border-radius: 3mm;
            overflow: hidden;
            background: #FFFFFF;
            position: relative;
        }
        .ktp-header {
            background: #0E2440;
            color: #FFFFFF;
            padding: 1.8mm 3mm;
            border-bottom: 2px solid #D6AD55;
        }
        .ktp-header-table { width: 100%; border-collapse: collapse; }
        .ktp-title { font-size: 8.5pt; font-weight: bold; color: #FDE68A; margin: 0; }
        .ktp-sub { font-size: 6pt; font-weight: bold; letter-spacing: 0.6px; color: #FFFFFF; margin: 0.5mm 0 0 0; }
        .ktp-badge {
            background: #087F5B; color: #FFFFFF; padding: 0.8mm 2mm;
            border-radius: 2mm; font-size: 5.5pt; font-weight: bold;
        }
        .ktp-body { padding: 2mm 2.5mm; }
        .ktp-body-table { width: 100%; border-collapse: collapse; }
        .photo-wrap {
            width: 16mm; height: 21mm;
            border: 1.5px solid #D6AD55; border-radius: 2mm;
            background: #EAF5EF; overflow: hidden; text-align: center;
            line-height: 21mm; font-size: 16pt; font-weight: bold; color: #087F5B;
        }
        .photo-wrap img { width: 16mm; height: 21mm; object-fit: cover; }
        .lbl { font-size: 5.5pt; color: #64748B; text-transform: uppercase; font-weight: bold; margin: 0; }
        .val-name { font-size: 8.5pt; font-weight: bold; color: #0E2440; margin: 0 0 1.2mm 0; line-height: 1.15; }
        .val-meta { font-size: 7pt; font-weight: bold; color: #0E2440; margin: 0 0 1mm 0; }
        .cls-pill {
            display: inline-block; background: #EAF5EF; color: #065F46;
            border: 1px solid #087F5B; padding: 0.6mm 2mm; border-radius: 3mm;
            font-size: 6.5pt; font-weight: bold;
        }
        .qr-wrap {
            border: 1px solid #CBD5E1; border-radius: 2mm; padding: 1mm;
            background: #FFFFFF; text-align: center;
        }
        .qr-wrap img { width: 21mm; height: 21mm; }
        .qr-caption { font-size: 5pt; font-weight: bold; color: #087F5B; letter-spacing: 0.8px; margin: 0.5mm 0 0 0; }
        .ktp-footer {
            background: #087F5B;
            color: #FFFFFF;
            padding: 1.2mm 3mm;
            font-size: 6pt;
            font-weight: bold;
            letter-spacing: 0.8px;
        }
    </style>
</head>
<body>
<table class="grid">
    @foreach($students->chunk(2) as $row)
        <tr>
            @foreach($row as $student)
                <td class="card-slot">
                    <div class="ktp-card">
                        <div class="ktp-header">
                            <table class="ktp-header-table">
                                <tr>
                                    <td>
                                        <p class="ktp-title">{{ $school->card_header_title }}</p>
                                        <p class="ktp-sub">MADRASAH IBTIDAIYAH</p>
                                    </td>
                                    <td style="text-align:right; vertical-align:middle;">
                                        <span class="ktp-badge">KARTU SISWA</span>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <div class="ktp-body">
                            <table class="ktp-body-table">
                                <tr>
                                    <td style="width:18mm; vertical-align:top;">
                                        <div class="photo-wrap">
                                            @if($student->photo_path && file_exists(storage_path('app/public/' . $student->photo_path)))
                                                <img src="{{ storage_path('app/public/' . $student->photo_path) }}" alt="">
                                            @else
                                                {{ strtoupper(substr($student->full_name, 0, 1)) }}
                                            @endif
                                        </div>
                                    </td>
                                    <td style="vertical-align:top; padding: 0 2mm;">
                                        <p class="lbl">Nama Peserta Didik</p>
                                        <p class="val-name">{{ $student->full_name }}</p>
                                        <p class="lbl">NIS / NISN</p>
                                        <p class="val-meta">{{ $student->nis }} / {{ $student->nisn ?? '-' }}</p>
                                        <span class="cls-pill">{{ $student->activeClassAssignment?->classroom?->name ?? '-' }}</span>
                                    </td>
                                    <td style="width:23.5mm; vertical-align:middle;">
                                        <div class="qr-wrap">
                                            <img src="{{ $student->qr_png_base64 }}" alt="QR">
                                            <p class="qr-caption">SCAN QR</p>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <div class="ktp-footer">
                            <table style="width:100%; border-collapse:collapse;">
                                <tr>
                                    <td style="color:#FDE68A;">{{ $school->card_footer_text }}</td>
                                    <td style="text-align:right; color:#FFFFFF;">{{ $school->foundation_name }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </td>
            @endforeach
            @if($row->count() === 1)
                <td class="card-slot"></td>
            @endif
        </tr>
    @endforeach
</table>
</body>
</html>
