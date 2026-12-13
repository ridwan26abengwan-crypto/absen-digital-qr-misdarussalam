<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $letterTitle }} - {{ $student->full_name }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }
        .a4-sheet {
            width: 210mm;
            min-height: 297mm;
            padding: 14mm 20mm;
            margin: 0 auto;
            background: #FFFFFF;
            font-family: "Times New Roman", Georgia, serif;
            color: #111827;
            box-sizing: border-box;
        }
        .kop-divider {
            border-top: 3px solid #17365D;
            border-bottom: 1px solid #17365D;
            height: 2px;
            margin-top: 8px;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: #FFFFFF !important; margin: 0 !important; padding: 0 !important; }
            .a4-sheet {
                width: 210mm !important;
                min-height: auto !important;
                padding: 14mm 20mm !important;
                margin: 0 !important;
                box-shadow: none !important;
                border: none !important;
            }
        }
    </style>
</head>
<body class="bg-[#E8F0EC] py-6 px-4">
    <!-- Toolbar -->
    <div class="no-print mx-auto mb-5 flex max-w-[210mm] items-center justify-between rounded-2xl border border-slate-200 bg-white px-5 py-3.5 shadow-sm">
        <a href="{{ route('leaveLetters.index') }}" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">Kembali</a>
        <button type="button" onclick="window.print()" class="rounded-xl bg-[#087F5B] px-5 py-2 text-xs font-bold text-white shadow-md hover:bg-[#066347]">
            Cetak Surat (A4)
        </button>
    </div>

    <!-- A4 Portrait Document -->
    <div class="a4-sheet rounded-lg border border-slate-200 shadow-2xl">
        <!-- Kop Surat Resmi -->
        @if(file_exists(public_path('images/kop-surat-resmi.png')))
            <div class="mb-2">
                <img src="{{ asset('images/kop-surat-resmi.png') }}" alt="Kop Surat Resmi {{ $school->school_name }}" class="w-full h-auto object-contain">
            </div>
        @else
            <div class="flex items-center gap-4">
                <div class="flex h-20 w-20 shrink-0 items-center justify-center">
                    @if(!empty($school->logo_path))
                        <img src="{{ asset('storage/' . $school->logo_path) }}" alt="Logo Madrasah" class="h-18 w-18 object-contain">
                    @else
                        <x-illustrations.madrasah-emblem class="h-18 w-18" />
                    @endif
                </div>
                <div class="flex-1 text-center leading-snug">
                    <p class="text-[11pt] font-bold uppercase tracking-wider text-[#087F5B]">{{ $school->foundation_name }}</p>
                    <h1 class="text-[15pt] font-bold uppercase tracking-wide text-[#17365D]">{{ $school->school_name }}</h1>
                    <p class="text-[11pt] font-bold uppercase text-[#17365D]">{{ $school->madrasah_level }}</p>
                    <p class="mt-0.5 text-[9.5pt] text-slate-700">{{ $school->address }}</p>
                </div>
                <div class="w-20 shrink-0"></div>
            </div>
            <div class="kop-divider"></div>
        @endif

        <!-- Judul & Nomor Surat -->
        <div class="mt-6 mb-6 text-center">
            <h2 class="text-[13pt] font-bold uppercase tracking-wide underline underline-offset-4">{{ $letterTitle }}</h2>
            <p class="mt-1 text-[10.5pt]">Nomor : {{ $letterNumber }}</p>
        </div>

        <!-- Isi Surat -->
        <div class="space-y-4 text-[11.5pt] leading-[1.65] text-justify">
            <p class="italic">Assalamu'alaikum Warahmatullahi Wabarakatuh.</p>

            <p style="text-indent: 10mm;">
                Yang bertanda tangan di bawah ini, Pihak Madrasah {{ $school->school_name }} bersama Orang Tua/Wali peserta didik, menerangkan bahwa peserta didik berikut:
            </p>

            <table class="my-3 w-full text-[11.5pt]" style="border-collapse: collapse;">
                <tr>
                    <td class="py-1 align-top" style="width: 48mm;">Nama Lengkap</td>
                    <td class="py-1 align-top" style="width: 5mm;">:</td>
                    <td class="py-1 align-top font-bold">{{ $student->full_name }}</td>
                </tr>
                <tr>
                    <td class="py-1 align-top">NIS / NISN</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1 align-top">{{ $student->nis }} / {{ $student->nisn ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="py-1 align-top">Kelas / Rombel</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1 align-top">{{ $classroom?->name ?? '-' }} (Tahun Pelajaran {{ $activeYear?->label ?? '-' }})</td>
                </tr>
                <tr>
                    <td class="py-1 align-top">Nama Orang Tua / Wali</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1 align-top">{{ $parentName }}</td>
                </tr>
                <tr>
                    <td class="py-1 align-top">Nomor Telepon / HP</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1 align-top">{{ $parentPhone }}</td>
                </tr>
                <tr>
                    <td class="py-1 align-top">Hari / Tanggal Izin</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1 align-top font-semibold">
                        {{ $startDate->translatedFormat('l, d F Y') }}
                        @if($endDate->ne($startDate))
                            s.d. {{ $endDate->translatedFormat('l, d F Y') }}
                        @endif
                        @if($leaveTime)
                            (Pukul {{ $leaveTime }} WIB)
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="py-1 align-top">Alasan / Keperluan</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1 align-top">{{ $reason }}</td>
                </tr>
            </table>

            <p style="text-indent: 10mm;">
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

            <p style="text-indent: 10mm;">
                Demikian surat izin ini dibuat dengan sebenar-benarnya untuk dapat dipergunakan sebagaimana mestinya. Atas perhatian dan kerja sama Bapak/Ibu, kami ucapkan terima kasih.
            </p>

            <p class="italic">Wassalamu'alaikum Warahmatullahi Wabarakatuh.</p>
        </div>

        <!-- Blok Tanda Tangan -->
        <div class="mt-12 grid grid-cols-2 gap-10 text-center text-[11pt]">
            <div>
                <p>&nbsp;</p>
                <p>Orang Tua / Wali Peserta Didik,</p>
                <div class="h-20"></div>
                <p class="font-bold underline underline-offset-2">{{ $parentName }}</p>
            </div>
            <div>
                <p>Pinangsari, {{ $printedAt->translatedFormat('d F Y') }}</p>
                <p>Mengetahui, Kepala Madrasah / Wali Kelas</p>
                <div class="h-20"></div>
                <p class="font-bold underline underline-offset-2">{{ $school->headmaster_name ?? 'Kepala Madrasah' }}</p>
                @if($school->headmaster_nip)
                    <p class="text-[10pt]">NIP. {{ $school->headmaster_nip }}</p>
                @endif
            </div>
        </div>

        <!-- Catatan Arsip Digital -->
        <div class="mt-14 border-t border-slate-200 pt-2 text-[8.5pt] text-slate-500 flex justify-between">
            <span>Arsip Sistem Absensi Digital {{ $school->card_header_title }}</span>
            <span>Dicetak: {{ $printedAt->translatedFormat('d/m/Y H:i') }} WIB</span>
        </div>
    </div>
</body>
</html>
