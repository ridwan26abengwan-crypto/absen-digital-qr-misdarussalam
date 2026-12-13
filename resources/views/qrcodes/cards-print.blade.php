<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Kartu Absensi Digital (Ukuran KTP) - {{ $school->card_header_title }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        .id-card {
            break-inside: avoid;
            page-break-inside: avoid;
            box-sizing: border-box;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; margin: 0; padding: 0; }
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body class="bg-[#E8F0EC] text-[#17365D] p-4 sm:p-6">
    <!-- Print Toolbar -->
    <div class="no-print mx-auto mb-6 max-w-6xl rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <form method="GET" action="{{ route('qrcodes.printCards') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1 block text-[11px] font-bold text-slate-600">Mode Cetak</label>
                <select name="scope" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-[#F5F8F7] px-3 py-2 text-xs font-semibold text-[#17365D]">
                    <option value="all" @selected($scope === 'all')>Semua Peserta Didik</option>
                    <option value="class" @selected($scope === 'class')>Per Kelas</option>
                    <option value="single" @selected($scope === 'single')>Kartu Satuan</option>
                </select>
            </div>

            @if($scope === 'class')
                <div>
                    <label class="mb-1 block text-[11px] font-bold text-slate-600">Pilih Kelas</label>
                    <select name="classroom_id" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-[#F5F8F7] px-3 py-2 text-xs font-semibold text-[#17365D]">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($classrooms as $cls)
                            <option value="{{ $cls->id }}" @selected((string)$classroomId === (string)$cls->id)>{{ $cls->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if($scope === 'single' && $studentId)
                <input type="hidden" name="student_id" value="{{ $studentId }}">
            @endif

            <div>
                <label class="mb-1 block text-[11px] font-bold text-slate-600">Ukuran Kartu</label>
                <select name="size" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-[#F5F8F7] px-3 py-2 text-xs font-semibold text-[#17365D]">
                    <option value="ktp" @selected($cardSize === 'ktp' || $cardSize === 'standard')>Standar KTP / CR80 (85.6mm &times; 54mm)</option>
                    <option value="medium" @selected($cardSize === 'medium')>Landscape Besar (95mm &times; 60mm)</option>
                    <option value="portrait" @selected($cardSize === 'portrait')>Portrait KTP (54mm &times; 85.6mm)</option>
                </select>
            </div>

            <div class="ml-auto flex flex-wrap gap-2">
                <a href="{{ route('qrcodes.index') }}" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">Kembali</a>
                <a href="{{ request()->fullUrlWithQuery(['format' => 'pdf']) }}" target="_blank" class="rounded-xl bg-[#17365D] px-4 py-2 text-xs font-bold text-white">Unduh PDF (Ukuran KTP)</a>
                <button type="button" onclick="window.print()" class="rounded-xl bg-[#087F5B] px-5 py-2 text-xs font-bold text-white shadow-md">Cetak Sekarang</button>
            </div>
        </form>
    </div>

    <!-- Printable Cards Grid -->
    <div class="mx-auto flex max-w-6xl flex-wrap justify-center gap-3.5">
        @forelse($students as $student)
            @if($cardSize === 'portrait')
                <!-- Portrait KTP Card (54mm x 85.6mm) -->
                <div class="id-card relative flex w-[54mm] h-[85.6mm] flex-col justify-between overflow-hidden rounded-[3.2mm] border border-[#17365D]/30 bg-white shadow-md">
                    <div class="relative px-2.5 py-2 text-white islamic-pattern" style="background: linear-gradient(135deg, #0E2440 0%, #087F5B 100%);">
                        <div class="flex items-center gap-1.5">
                            @if(!empty($school->logo_path))
                                <img src="{{ asset('storage/' . $school->logo_path) }}" alt="Logo" class="h-7 w-7 rounded-md bg-white object-contain p-0.5">
                            @else
                                <x-illustrations.madrasah-emblem class="h-7 w-7 shrink-0" />
                            @endif
                            <div class="min-w-0 leading-tight">
                                <p class="truncate text-[9px] font-extrabold tracking-wide text-[#FDE68A]">{{ $school->card_header_title }}</p>
                                <p class="truncate text-[6.5px] font-bold uppercase tracking-wider text-white">MADRASAH IBTIDAIYAH</p>
                            </div>
                        </div>
                        <div class="mt-1.5 h-[1.5px] w-full bg-[#D6AD55]"></div>
                    </div>

                    <div class="flex flex-1 flex-col items-center justify-center px-2.5 py-1.5 text-center islamic-pattern-subtle">
                        <div class="mb-1 h-12 w-12 overflow-hidden rounded-lg border-2 border-[#D6AD55] bg-[#EAF5EF]">
                            @if($student->photo_path)
                                <img src="{{ asset('storage/' . $student->photo_path) }}" alt="{{ $student->full_name }}" class="h-full w-full object-cover">
                            @elseif($student->gender === 'P')
                                <x-illustrations.student-girl class="h-full w-full" />
                            @else
                                <x-illustrations.student-boy class="h-full w-full" />
                            @endif
                        </div>
                        <p class="line-clamp-2 text-[9.5px] font-extrabold leading-tight text-[#0E2440]">{{ $student->full_name }}</p>
                        <span class="mt-0.5 rounded-full bg-[#EAF5EF] px-2 py-0.5 text-[7.5px] font-extrabold text-[#087F5B]">{{ $student->activeClassAssignment?->classroom?->name ?? '-' }}</span>
                        <p class="mt-0.5 text-[7.5px] font-mono text-slate-700">NIS: <strong>{{ $student->nis }}</strong> &bull; NISN: {{ $student->nisn ?? '-' }}</p>
                    </div>

                    <div class="border-t border-slate-200 bg-[#F5F8F7] px-2 py-1.5 text-center">
                        <div class="mx-auto inline-block rounded-md border border-slate-200 bg-white p-1">
                            <img src="{{ $student->qr_png_base64 }}" alt="QR {{ $student->nis }}" class="h-[19mm] w-[19mm] object-contain">
                        </div>
                        <p class="mt-1 text-[6.8px] font-extrabold tracking-[0.14em] text-[#0E2440]">{{ $school->card_footer_text }}</p>
                    </div>
                </div>
            @else
                @php
                    $isMedium = $cardSize === 'medium';
                    $sizeStyle = $isMedium ? 'width: 95mm; height: 60mm;' : 'width: 85.6mm; height: 53.98mm;';
                @endphp
                <!-- Landscape KTP / CR80 Card (85.6mm x 53.98mm) -->
                <div class="id-card relative flex flex-col justify-between overflow-hidden rounded-[3.2mm] border border-[#17365D]/30 bg-white shadow-lg" style="{{ $sizeStyle }}">
                    <!-- Subtle Islamic Watermark Background -->
                    <div class="pointer-events-none absolute inset-0 opacity-65 islamic-pattern-subtle"></div>

                    <!-- Top Header Strip -->
                    <div class="relative z-10 flex items-center justify-between px-3 py-1.5 text-white islamic-pattern" style="background: linear-gradient(90deg, #0E2440 0%, #12485B 60%, #087F5B 100%); border-bottom: 2px solid #D6AD55;">
                        <div class="flex items-center gap-2 min-w-0">
                            @if(!empty($school->logo_path))
                                <img src="{{ asset('storage/' . $school->logo_path) }}" alt="Logo" class="h-7 w-7 rounded-md bg-white object-contain p-0.5 shadow-xs">
                            @else
                                <x-illustrations.madrasah-emblem class="h-7 w-7 shrink-0" />
                            @endif
                            <div class="min-w-0 leading-tight">
                                <p class="truncate text-[9.5px] font-extrabold tracking-wide text-[#FDE68A]">{{ $school->card_header_title }}</p>
                                <p class="truncate text-[6.5px] font-bold uppercase tracking-wider text-white">MADRASAH IBTIDAIYAH</p>
                            </div>
                        </div>
                        <span class="shrink-0 rounded-full border border-[#D6AD55]/60 bg-[#091A30]/75 px-2 py-0.5 text-[6.5px] font-extrabold tracking-wider text-[#FDE68A]">
                            KARTU SISWA
                        </span>
                    </div>

                    <!-- Middle KTP Body (Photo + Identity + QR Code) -->
                    <div class="relative z-10 flex flex-1 items-center gap-2.5 px-3 py-1.5">
                        <!-- Left: Student Photo -->
                        <div class="flex shrink-0 flex-col items-center">
                            <div class="h-[22mm] w-[17mm] overflow-hidden rounded-lg border-2 border-[#D6AD55] bg-[#EAF5EF] shadow-xs">
                                @if($student->photo_path)
                                    <img src="{{ asset('storage/' . $student->photo_path) }}" alt="{{ $student->full_name }}" class="h-full w-full object-cover">
                                @elseif($student->gender === 'P')
                                    <x-illustrations.student-girl class="h-full w-full" />
                                @else
                                    <x-illustrations.student-boy class="h-full w-full" />
                                @endif
                            </div>
                            <span class="mt-1 rounded bg-[#17365D] px-1.5 py-0.5 text-[6px] font-bold text-white">
                                {{ $student->gender === 'L' ? 'PUTRA' : 'PUTRI' }}
                            </span>
                        </div>

                        <!-- Center: Student Identity -->
                        <div class="min-w-0 flex-1 space-y-1 text-left">
                            <div>
                                <p class="text-[6px] font-bold uppercase tracking-wider text-slate-500">Nama Peserta Didik</p>
                                <p class="line-clamp-2 text-[9.5px] font-extrabold leading-tight text-[#0E2440]">{{ $student->full_name }}</p>
                            </div>

                            <div class="grid grid-cols-2 gap-1 text-[7.5px]">
                                <div>
                                    <p class="text-[5.8px] font-bold uppercase text-slate-500">NIS</p>
                                    <p class="font-mono font-extrabold text-[#0E2440]">{{ $student->nis }}</p>
                                </div>
                                <div>
                                    <p class="text-[5.8px] font-bold uppercase text-slate-500">NISN</p>
                                    <p class="font-mono font-semibold text-slate-700">{{ $student->nisn ?? '-' }}</p>
                                </div>
                            </div>

                            <div class="pt-0.5">
                                <span class="inline-flex items-center gap-1 rounded-full border border-[#087F5B]/30 bg-[#EAF5EF] px-2 py-0.5 text-[7.5px] font-extrabold text-[#065F46]">
                                    {{ $student->activeClassAssignment?->classroom?->name ?? '-' }}
                                </span>
                            </div>
                        </div>

                        <!-- Right: Crisp QR Code -->
                        <div class="flex shrink-0 flex-col items-center justify-center rounded-xl border border-slate-200 bg-white p-1 shadow-xs">
                            <img src="{{ $student->qr_png_base64 }}" alt="QR {{ $student->nis }}" class="h-[22mm] w-[22mm] object-contain">
                            <span class="mt-0.5 text-[5.5px] font-extrabold tracking-widest text-[#087F5B]">SCAN QR</span>
                        </div>
                    </div>

                    <!-- Bottom Accent Strip -->
                    <div class="relative z-10 flex items-center justify-between bg-[#0E2440] px-3 py-1 text-[6.5px] text-white">
                        <span class="truncate font-bold tracking-[0.14em] text-[#FDE68A]">{{ $school->card_footer_text }}</span>
                        <span class="shrink-0 font-semibold text-slate-200">{{ $school->foundation_name }}</span>
                    </div>
                </div>
            @endif
        @empty
            <div class="rounded-2xl bg-white p-10 text-center text-sm text-slate-500 shadow-sm">
                Tidak ada data peserta didik untuk dicetak.
            </div>
        @endforelse
    </div>
</body>
</html>
