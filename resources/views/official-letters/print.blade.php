<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $letter->category_label }} - {{ $letter->letter_number }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4 portrait; margin: 0; }
        .a4-sheet {
            width: 210mm;
            min-height: 297mm;
            padding: 14mm 22mm 16mm 22mm;
            margin: 0 auto;
            background: #FFFFFF;
            font-family: "Times New Roman", Georgia, serif;
            font-size: 11pt;
            line-height: 1.55;
            color: #111827;
            box-sizing: border-box;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: #FFFFFF !important; margin: 0 !important; padding: 0 !important; }
            .a4-sheet {
                width: 210mm !important;
                min-height: auto !important;
                padding: 14mm 22mm 16mm 22mm !important;
                margin: 0 !important;
                box-shadow: none !important;
                border: none !important;
            }
        }
    </style>
</head>
<body class="bg-[#E8F0EC] py-6 px-4">
@php
    $isTugas = in_array($letter->category, ['tugas_operator', 'tugas_guru', 'tugas_bimtek'], true);
    $isSp = in_array($letter->category, ['sp_1', 'sp_2', 'sp_3'], true);
    $isPanggilan = $letter->category === 'panggilan_wali';
@endphp

    <div class="no-print mx-auto mb-5 flex max-w-[210mm] items-center justify-between rounded-2xl border border-slate-200 bg-white px-5 py-3.5 shadow-sm">
        <a href="{{ route('officialLetters.index') }}" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">Kembali</a>
        <button type="button" onclick="window.print()" class="rounded-xl bg-[#087F5B] px-5 py-2 text-xs font-bold text-white shadow-md hover:bg-[#066347]">
            Cetak Surat (A4)
        </button>
    </div>

    <div class="a4-sheet rounded-lg border border-slate-200 shadow-2xl">
        @if(file_exists(public_path('images/kop-surat-resmi.png')))
            <div class="mb-4">
                <img src="{{ asset('images/kop-surat-resmi.png') }}" alt="Kop Surat Resmi" class="w-full h-auto object-contain">
            </div>
        @endif

        @if($isTugas)
            <div class="mt-3 mb-5 text-center">
                <h2 class="text-[13pt] font-bold uppercase tracking-wider underline underline-offset-4">
                    {{ $letter->category === 'tugas_guru' ? 'SURAT PENUGASAN GURU' : 'SURAT TUGAS' }}
                </h2>
                <p class="mt-1 text-[11pt]">Nomor : {{ $letter->letter_number }}</p>
            </div>

            <div class="space-y-3 text-justify">
                <p>Yang bertanda tangan di bawah ini:</p>
                <table class="w-full" style="border-collapse: collapse; margin-left: 8mm; width: calc(100% - 8mm);">
                    <tr><td class="py-0.5 align-top" style="width: 38mm;">Nama</td><td class="py-0.5 align-top" style="width: 5mm;">:</td><td class="py-0.5 align-top font-bold">{{ $school->headmaster_name ?? 'Kepala Madrasah' }}</td></tr>
                    <tr><td class="py-0.5 align-top">NIP</td><td class="py-0.5 align-top">:</td><td class="py-0.5 align-top">{{ $school->headmaster_nip ?? '-' }}</td></tr>
                    <tr><td class="py-0.5 align-top">Jabatan</td><td class="py-0.5 align-top">:</td><td class="py-0.5 align-top">Kepala {{ $school->school_name }}</td></tr>
                    <tr><td class="py-0.5 align-top">Alamat</td><td class="py-0.5 align-top">:</td><td class="py-0.5 align-top">Desa Pinangsari, Kec. Ciasem, Kab. Subang</td></tr>
                </table>

                <p class="pt-1">Dengan ini menugaskan kepada:</p>
                <table class="w-full" style="border-collapse: collapse; margin-left: 8mm; width: calc(100% - 8mm);">
                    <tr><td class="py-0.5 align-top" style="width: 38mm;">Nama</td><td class="py-0.5 align-top" style="width: 5mm;">:</td><td class="py-0.5 align-top font-bold">{{ $letter->recipient_name }}</td></tr>
                    @if($letter->teacher?->nip_nuptk)
                        <tr><td class="py-0.5 align-top">NIP / NUPTK</td><td class="py-0.5 align-top">:</td><td class="py-0.5 align-top">{{ $letter->teacher->nip_nuptk }}</td></tr>
                    @endif
                    <tr><td class="py-0.5 align-top">Jabatan</td><td class="py-0.5 align-top">:</td><td class="py-0.5 align-top">{{ $letter->recipient_position ?: ($letter->teacher?->position ?? 'Guru / Tenaga Kependidikan MI Darussalam') }}</td></tr>
                    @if($letter->event_date)
                        <tr><td class="py-0.5 align-top">Hari / Tanggal</td><td class="py-0.5 align-top">:</td><td class="py-0.5 align-top">{{ $letter->event_date->translatedFormat('l, d F Y') }}</td></tr>
                    @endif
                    @if($letter->event_time)
                        <tr><td class="py-0.5 align-top">Waktu</td><td class="py-0.5 align-top">:</td><td class="py-0.5 align-top">{{ $letter->event_time }}</td></tr>
                    @endif
                    @if($letter->event_location)
                        <tr><td class="py-0.5 align-top">Tempat</td><td class="py-0.5 align-top">:</td><td class="py-0.5 align-top">{{ $letter->event_location }}</td></tr>
                    @endif
                </table>

                <div class="whitespace-pre-line pt-1">{{ $letter->body }}</div>

                <p>Demikian surat {{ $letter->category === 'tugas_guru' ? 'penugasan' : 'tugas' }} ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.</p>
            </div>

            <div class="mt-10 grid grid-cols-2 gap-8 text-[11pt]">
                <div></div>
                <div class="pl-8">
                    <p>Subang, {{ $printedAt->translatedFormat('d F Y') }}</p>
                    <p>Kepala MI Darussalam,</p>
                    <div class="h-18"></div>
                    <p class="font-bold underline underline-offset-2">{{ $school->headmaster_name ?? 'Kepala Madrasah' }}</p>
                    @if($school->headmaster_nip)
                        <p class="text-[10.5pt]">NIP. {{ $school->headmaster_nip }}</p>
                    @endif
                </div>
            </div>
        @else
            <table class="mt-2 mb-5 w-full text-[11pt]" style="border-collapse: collapse;">
                <tr><td class="py-0.5" style="width: 24mm;">Nomor</td><td class="py-0.5" style="width: 5mm;">:</td><td class="py-0.5">{{ $letter->letter_number }}</td></tr>
                <tr><td class="py-0.5">Lampiran</td><td class="py-0.5">:</td><td class="py-0.5">-</td></tr>
                <tr><td class="py-0.5">Perihal</td><td class="py-0.5">:</td><td class="py-0.5 font-bold">{{ $letter->subject }}</td></tr>
            </table>

            <div class="mb-5 text-[11pt]">
                <p>Kepada Yth.</p>
                <p class="font-bold">Bapak/Ibu {{ $letter->recipient_name }}</p>
                @if($isPanggilan && $letter->student?->activeClassAssignment?->classroom)
                    <p>Kelas {{ $letter->student->activeClassAssignment->classroom->name }}</p>
                @endif
                <p>di tempat</p>
            </div>

            <div class="space-y-3 text-justify">
                <p class="italic">Assalamu'alaikum Warahmatullahi Wabarakatuh.</p>
                <p>Dengan hormat,</p>

                @if($isSp)
                    <table class="w-full my-2" style="border-collapse: collapse; margin-left: 8mm; width: calc(100% - 8mm);">
                        <tr><td class="py-0.5 align-top" style="width: 38mm;">Nama</td><td class="py-0.5 align-top" style="width: 5mm;">:</td><td class="py-0.5 align-top font-bold">{{ $letter->recipient_name }}</td></tr>
                        <tr><td class="py-0.5 align-top">NIP / NUPTK</td><td class="py-0.5 align-top">:</td><td class="py-0.5 align-top">{{ $letter->teacher?->nip_nuptk ?? '-' }}</td></tr>
                        <tr><td class="py-0.5 align-top">Jabatan</td><td class="py-0.5 align-top">:</td><td class="py-0.5 align-top">{{ $letter->recipient_position ?: ($letter->teacher?->position ?? 'Guru / Tenaga Kependidikan') }}</td></tr>
                        <tr><td class="py-0.5 align-top">Unit Kerja</td><td class="py-0.5 align-top">:</td><td class="py-0.5 align-top">MI Darussalam, Kecamatan Ciasem, Kabupaten Subang</td></tr>
                    </table>
                @elseif($isPanggilan && $letter->student)
                    <table class="w-full my-2" style="border-collapse: collapse; margin-left: 8mm; width: calc(100% - 8mm);">
                        <tr><td class="py-0.5 align-top" style="width: 38mm;">Nama Siswa</td><td class="py-0.5 align-top" style="width: 5mm;">:</td><td class="py-0.5 align-top font-bold">{{ $letter->student->full_name }}</td></tr>
                        <tr><td class="py-0.5 align-top">NISN / NIS</td><td class="py-0.5 align-top">:</td><td class="py-0.5 align-top">{{ $letter->student->nisn ?? '-' }} / {{ $letter->student->nis }}</td></tr>
                        <tr><td class="py-0.5 align-top">Kelas</td><td class="py-0.5 align-top">:</td><td class="py-0.5 align-top">{{ $letter->student->activeClassAssignment?->classroom?->name ?? '-' }}</td></tr>
                        <tr><td class="py-0.5 align-top">Wali Kelas</td><td class="py-0.5 align-top">:</td><td class="py-0.5 align-top">{{ $letter->student->activeClassAssignment?->classroom?->homeroomTeacher?->full_name ?? '-' }}</td></tr>
                    </table>
                @endif

                <div class="whitespace-pre-line">{{ $letter->body }}</div>

                @if($isPanggilan && ($letter->event_date || $letter->event_time || $letter->event_location))
                    <p>Pertemuan akan dilaksanakan pada:</p>
                    <table class="w-full my-1" style="border-collapse: collapse; margin-left: 8mm; width: calc(100% - 8mm);">
                        @if($letter->event_date)
                            <tr><td class="py-0.5 align-top" style="width: 38mm;">Hari / Tanggal</td><td class="py-0.5 align-top" style="width: 5mm;">:</td><td class="py-0.5 align-top font-bold">{{ $letter->event_date->translatedFormat('l, d F Y') }}</td></tr>
                        @endif
                        @if($letter->event_time)
                            <tr><td class="py-0.5 align-top">Pukul</td><td class="py-0.5 align-top">:</td><td class="py-0.5 align-top">{{ $letter->event_time }}</td></tr>
                        @endif
                        @if($letter->event_location)
                            <tr><td class="py-0.5 align-top">Tempat</td><td class="py-0.5 align-top">:</td><td class="py-0.5 align-top">{{ $letter->event_location }}</td></tr>
                        @endif
                        <tr><td class="py-0.5 align-top">Bertemu dengan</td><td class="py-0.5 align-top">:</td><td class="py-0.5 align-top">Kepala Madrasah / Wali Kelas</td></tr>
                    </table>
                @endif

                <p>Demikian surat ini kami sampaikan. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.</p>
                <p class="italic">Wassalamu'alaikum Warahmatullahi Wabarakatuh.</p>
            </div>

            <div class="mt-10 grid grid-cols-2 gap-8 text-[11pt]">
                <div>
                    <p>Yang menerima,</p>
                    <p>{{ $isPanggilan ? 'Orang Tua/Wali Murid' : 'Guru/Tenaga Kependidikan' }}</p>
                    <div class="h-18"></div>
                    @if($isPanggilan)
                        <p class="font-bold">(________________________)</p>
                    @else
                        <p class="font-bold underline underline-offset-2">{{ $letter->recipient_name }}</p>
                    @endif
                    <p class="mt-1 text-[10pt]">Tanggal: ______________________</p>
                </div>
                <div>
                    <p>Subang, {{ $printedAt->translatedFormat('d F Y') }}</p>
                    <p>Kepala MI Darussalam,</p>
                    <div class="h-18"></div>
                    <p class="font-bold underline underline-offset-2">{{ $school->headmaster_name ?? 'Kepala Madrasah' }}</p>
                    @if($school->headmaster_nip)
                        <p class="mt-1 text-[10pt]">NIP. {{ $school->headmaster_nip }}</p>
                    @endif
                </div>
            </div>
        @endif
    </div>
</body>
</html>
