@extends('layouts.app')

@section('title', 'Rekapitulasi & Laporan')
@section('page_title', 'Rekapitulasi & Laporan Absensi')
@section('page_subtitle', 'Laporan harian, mingguan, bulanan, semester, per kelas, per siswa, dan keseluruhan madrasah')

@section('content')
<div class="space-y-6">
    <!-- Filter & Export Bar -->
    <div class="mi-card p-5 no-print">
        <form method="GET" action="{{ route('attendance.reports') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div>
                <label class="mb-1 block text-[11px] font-bold text-slate-500">Jenis Laporan</label>
                <select name="report_type" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2.5 text-xs font-semibold">
                    <option value="daily" @selected($reportType === 'daily')>1. Rekap Harian</option>
                    <option value="weekly" @selected($reportType === 'weekly')>2. Rekap Mingguan</option>
                    <option value="monthly" @selected($reportType === 'monthly')>3. Rekap Bulanan</option>
                    <option value="semester" @selected($reportType === 'semester')>4. Rekap Semester</option>
                    <option value="per_class" @selected($reportType === 'per_class')>5. Rekap Per Kelas</option>
                    <option value="per_student" @selected($reportType === 'per_student')>6. Rekap Per Siswa</option>
                    <option value="school_wide" @selected($reportType === 'school_wide')>7. Rekap Keseluruhan Madrasah</option>
                </select>
            </div>

            <div>
                <label class="mb-1 block text-[11px] font-bold text-slate-500">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2.5 text-xs">
            </div>

            <div>
                <label class="mb-1 block text-[11px] font-bold text-slate-500">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2.5 text-xs">
            </div>

            <div>
                <label class="mb-1 block text-[11px] font-bold text-slate-500">Filter Kelas</label>
                <select name="classroom_id" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2.5 text-xs">
                    <option value="">Semua Kelas</option>
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" @selected((string)$classroomId === (string)$cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-[11px] font-bold text-slate-500">Filter Siswa (Khusus Per Siswa)</label>
                <select name="student_id" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2.5 text-xs">
                    <option value="">Semua Siswa</option>
                    @foreach($allStudents as $st)
                        <option value="{{ $st->id }}" @selected((string)$studentId === (string)$st->id)>{{ $st->nis }} - {{ $st->full_name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="w-full rounded-xl bg-[#17365D] py-2.5 text-xs font-bold text-white hover:bg-[#102642]">Tampilkan</button>
            </div>
        </form>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
            <div class="text-xs text-slate-600">
                Periode: <strong class="text-[#17365D]">{{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }} - {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }}</strong>
                &bull; Hari Efektif: <strong class="text-[#087F5B]">{{ $effectiveDays }} Hari</strong>
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-[#17365D] hover:bg-slate-50">
                    <i data-lucide="printer" class="h-4 w-4"></i> Print Langsung
                </button>
                <a href="{{ route('attendance.reports.pdf', request()->query()) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700">
                    <i data-lucide="file-text" class="h-4 w-4"></i> Cetak PDF Resmi
                </a>
                <a href="{{ route('attendance.reports.excel', request()->query()) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#087F5B] px-4 py-2 text-xs font-bold text-white hover:bg-[#066347]">
                    <i data-lucide="file-spreadsheet" class="h-4 w-4"></i> Export Excel
                </a>
            </div>
        </div>
    </div>

    <!-- Summary KPI Strip -->
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-7">
        <div class="mi-card p-4 text-center">
            <p class="text-[11px] font-bold text-slate-500">Hari Efektif</p>
            <p class="mt-1 text-xl font-extrabold text-[#17365D]">{{ $effectiveDays }}</p>
        </div>
        <div class="mi-card p-4 text-center">
            <p class="text-[11px] font-bold text-slate-500">Hadir</p>
            <p class="mt-1 text-xl font-extrabold text-[#087F5B]">{{ $totals['hadir'] }}</p>
        </div>
        <div class="mi-card p-4 text-center">
            <p class="text-[11px] font-bold text-slate-500">Terlambat</p>
            <p class="mt-1 text-xl font-extrabold text-[#D6AD55]">{{ $totals['terlambat'] }}</p>
        </div>
        <div class="mi-card p-4 text-center">
            <p class="text-[11px] font-bold text-slate-500">Sakit</p>
            <p class="mt-1 text-xl font-extrabold text-sky-600">{{ $totals['sakit'] }}</p>
        </div>
        <div class="mi-card p-4 text-center">
            <p class="text-[11px] font-bold text-slate-500">Izin</p>
            <p class="mt-1 text-xl font-extrabold text-indigo-600">{{ $totals['izin'] }}</p>
        </div>
        <div class="mi-card p-4 text-center">
            <p class="text-[11px] font-bold text-slate-500">Alpa</p>
            <p class="mt-1 text-xl font-extrabold text-rose-600">{{ $totals['alpa'] }}</p>
        </div>
        <div class="mi-card p-4 text-center col-span-2 sm:col-span-1 bg-[#EAF5EF]">
            <p class="text-[11px] font-bold text-[#087F5B]">Persentase Hadir</p>
            <p class="mt-1 text-xl font-extrabold text-[#17365D]">{{ $overallPercentage }}%</p>
        </div>
    </div>

    <!-- Formal Letterhead Preview & Table -->
    <div class="mi-card p-6">
        <!-- Kop Surat Madrasah -->
        @if(file_exists(public_path('images/kop-surat-resmi.png')))
            <div class="mb-6 flex justify-center">
                <img src="{{ asset('images/kop-surat-resmi.png') }}" alt="Kop Surat Resmi {{ $school->school_name }}" class="w-full max-w-3xl h-auto object-contain">
            </div>
        @else
            <div class="mb-6 flex flex-col items-center border-b-4 border-double border-[#17365D] pb-4 text-center sm:flex-row sm:justify-center sm:gap-5">
                @if(!empty($school->logo_path))
                    <img src="{{ asset('storage/' . $school->logo_path) }}" alt="Logo Madrasah" class="h-16 w-16 object-contain">
                @else
                    <x-illustrations.madrasah-emblem class="h-16 w-16 shrink-0" />
                @endif
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-[#087F5B]">{{ $school->foundation_name }}</p>
                    <h2 class="text-lg font-extrabold uppercase tracking-wide text-[#17365D]">{{ $school->school_name }}</h2>
                    <p class="text-xs font-bold uppercase text-[#17365D]">{{ $school->madrasah_level }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-600">{{ $school->address }}</p>
                </div>
            </div>
        @endif

        <div class="mb-4 text-center">
            <h3 class="text-sm font-extrabold uppercase text-[#17365D]">{{ $reportTypeLabel }}</h3>
            <p class="text-xs text-slate-500">Tahun Pelajaran {{ $activeYear?->label ?? '-' }} &bull; Periode {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }}</p>
        </div>

        @if(in_array($reportType, ['per_class', 'school_wide'], true))
            <h4 class="mb-2 text-xs font-extrabold uppercase text-[#17365D]">Ringkasan Per Kelas</h4>
            <div class="mb-6 overflow-x-auto">
                <table class="w-full border-collapse border border-slate-200 text-left text-xs">
                    <thead class="bg-[#17365D] text-white">
                        <tr>
                            <th class="border border-slate-300 px-3 py-2">Kelas</th>
                            <th class="border border-slate-300 px-3 py-2 text-center">Siswa</th>
                            <th class="border border-slate-300 px-3 py-2 text-center">Hadir</th>
                            <th class="border border-slate-300 px-3 py-2 text-center">Terlambat</th>
                            <th class="border border-slate-300 px-3 py-2 text-center">Sakit</th>
                            <th class="border border-slate-300 px-3 py-2 text-center">Izin</th>
                            <th class="border border-slate-300 px-3 py-2 text-center">Alpa</th>
                            <th class="border border-slate-300 px-3 py-2 text-center">Persentase</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($classSummaries as $cs)
                            <tr>
                                <td class="border border-slate-200 px-3 py-2 font-bold">{{ $cs['classroom']->name }}</td>
                                <td class="border border-slate-200 px-3 py-2 text-center">{{ $cs['student_count'] }}</td>
                                <td class="border border-slate-200 px-3 py-2 text-center font-bold text-[#087F5B]">{{ $cs['hadir'] }}</td>
                                <td class="border border-slate-200 px-3 py-2 text-center">{{ $cs['terlambat'] }}</td>
                                <td class="border border-slate-200 px-3 py-2 text-center">{{ $cs['sakit'] }}</td>
                                <td class="border border-slate-200 px-3 py-2 text-center">{{ $cs['izin'] }}</td>
                                <td class="border border-slate-200 px-3 py-2 text-center">{{ $cs['alpa'] }}</td>
                                <td class="border border-slate-200 px-3 py-2 text-center font-bold">{{ $cs['percentage'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h4 class="mb-2 text-xs font-extrabold uppercase text-[#17365D]">Rincian Kehadiran Peserta Didik</h4>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse border border-slate-200 text-left text-xs">
                <thead class="bg-[#087F5B] text-white">
                    <tr>
                        <th class="border border-slate-300 px-3 py-2">No</th>
                        <th class="border border-slate-300 px-3 py-2">NIS</th>
                        <th class="border border-slate-300 px-3 py-2">Nama Peserta Didik</th>
                        <th class="border border-slate-300 px-3 py-2">Kelas</th>
                        <th class="border border-slate-300 px-3 py-2 text-center">Efektif</th>
                        <th class="border border-slate-300 px-3 py-2 text-center">Hadir</th>
                        <th class="border border-slate-300 px-3 py-2 text-center">Terlambat</th>
                        <th class="border border-slate-300 px-3 py-2 text-center">Sakit</th>
                        <th class="border border-slate-300 px-3 py-2 text-center">Izin</th>
                        <th class="border border-slate-300 px-3 py-2 text-center">Alpa</th>
                        <th class="border border-slate-300 px-3 py-2 text-center">Kehadiran</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($studentSummaries as $idx => $item)
                        <tr class="hover:bg-[#F5F8F7]">
                            <td class="border border-slate-200 px-3 py-2">{{ $idx + 1 }}</td>
                            <td class="border border-slate-200 px-3 py-2 font-mono">{{ $item['student']->nis }}</td>
                            <td class="border border-slate-200 px-3 py-2 font-bold text-[#17365D]">{{ $item['student']->full_name }}</td>
                            <td class="border border-slate-200 px-3 py-2">{{ $item['classroom']?->name ?? '-' }}</td>
                            <td class="border border-slate-200 px-3 py-2 text-center">{{ $effectiveDays }}</td>
                            <td class="border border-slate-200 px-3 py-2 text-center font-bold text-[#087F5B]">{{ $item['hadir'] }}</td>
                            <td class="border border-slate-200 px-3 py-2 text-center">{{ $item['terlambat'] }}</td>
                            <td class="border border-slate-200 px-3 py-2 text-center">{{ $item['sakit'] }}</td>
                            <td class="border border-slate-200 px-3 py-2 text-center">{{ $item['izin'] }}</td>
                            <td class="border border-slate-200 px-3 py-2 text-center">{{ $item['alpa'] }}</td>
                            <td class="border border-slate-200 px-3 py-2 text-center font-bold">{{ $item['percentage'] }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="border border-slate-200 py-8 text-center text-slate-400">Tidak ada data peserta didik.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
