@extends('layouts.app')

@section('title', 'Detail Peserta Didik')
@section('page_title', $student->full_name)
@section('page_subtitle', 'Biodata Peserta Didik & Riwayat Kehadiran')

@section('content')
<div class="space-y-6">
    <div>
        <a href="{{ route('students.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#087F5B] hover:underline">
            <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke Daftar Siswa
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Biodata & QR Card -->
        <div class="mi-card p-6 space-y-5">
            <div class="flex items-center gap-4">
                @if($student->photo_url)
                    <img src="{{ $student->photo_url }}" alt="{{ $student->full_name }}" class="h-20 w-20 rounded-2xl object-cover border-2 border-[#087F5B]/30">
                @elseif($student->gender === 'P')
                    <x-illustrations.student-girl class="h-20 w-20 shrink-0" />
                @else
                    <x-illustrations.student-boy class="h-20 w-20 shrink-0" />
                @endif
                <div>
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $student->is_active ? 'bg-[#EAF5EF] text-[#087F5B]' : 'bg-rose-100 text-rose-700' }}">
                        {{ $student->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    <h2 class="mt-1 text-base font-extrabold text-[#17365D]">{{ $student->full_name }}</h2>
                    <p class="text-xs text-slate-500">Kelas: <span class="font-bold text-[#087F5B]">{{ $student->activeClassAssignment?->classroom?->name ?? '-' }}</span></p>
                </div>
            </div>

            <dl class="space-y-2.5 border-t border-slate-100 pt-4 text-xs">
                <div class="flex justify-between gap-2"><dt class="text-slate-500">NIS</dt><dd class="font-mono font-bold">{{ $student->nis }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-500">NISN</dt><dd class="font-mono font-semibold">{{ $student->nisn ?? '-' }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-500">Jenis Kelamin</dt><dd class="font-semibold">{{ $student->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-500">TTL</dt><dd class="font-semibold">{{ $student->birth_place ?? '-' }}, {{ $student->birth_date?->translatedFormat('d M Y') ?? '-' }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-500">Orang Tua/Wali</dt><dd class="font-semibold">{{ $student->parent_name ?? '-' }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-500">Telepon Wali</dt><dd class="font-semibold">{{ $student->parent_phone ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Alamat</dt><dd class="mt-0.5 font-medium text-slate-700">{{ $student->address ?? '-' }}</dd></div>
            </dl>

            @if($qrSvg)
                <div class="rounded-2xl border border-slate-200 bg-[#F5F8F7] p-4 text-center">
                    <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-[#17365D]">QR Code Aktif</p>
                    <div class="mx-auto inline-block rounded-xl bg-white p-2 shadow-xs [&_svg]:h-36 [&_svg]:w-36">
                        {!! $qrSvg !!}
                    </div>
                    @if(auth()->user()?->isAdmin())
                        <div class="mt-3 flex justify-center gap-2">
                            <a href="{{ route('qrcodes.downloadPng', $student) }}" class="rounded-lg bg-[#17365D] px-3 py-1.5 text-[11px] font-bold text-white">Download PNG</a>
                            <a href="{{ route('qrcodes.printCards', ['scope' => 'single', 'student_id' => $student->id]) }}" target="_blank" class="rounded-lg bg-[#087F5B] px-3 py-1.5 text-[11px] font-bold text-white">Cetak Kartu</a>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <!-- Recent Attendance History -->
        <div class="mi-card p-6 lg:col-span-2">
            <h3 class="mb-4 text-sm font-extrabold text-[#17365D]">30 Riwayat Kehadiran Terakhir</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-100 text-[11px] font-bold uppercase text-slate-400">
                        <tr>
                            <th class="pb-3">Tanggal</th>
                            <th class="pb-3">Jam Masuk</th>
                            <th class="pb-3">Status</th>
                            <th class="pb-3">Metode</th>
                            <th class="pb-3">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($student->attendanceRecords as $rec)
                            <tr>
                                <td class="py-3 font-semibold text-[#17365D]">{{ $rec->attendance_date?->translatedFormat('d M Y') }}</td>
                                <td class="py-3 font-mono">{{ $rec->check_in_time ? substr($rec->check_in_time, 0, 5) . ' WIB' : '-' }}</td>
                                <td class="py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $rec->status === 'Hadir' ? 'bg-[#EAF5EF] text-[#087F5B]' : ($rec->status === 'Terlambat' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700') }}">
                                        {{ $rec->status }}
                                    </span>
                                </td>
                                <td class="py-3">{{ $rec->method }}</td>
                                <td class="py-3 text-slate-500">{{ $rec->notes ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-slate-400">Belum ada riwayat absensi untuk siswa ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
