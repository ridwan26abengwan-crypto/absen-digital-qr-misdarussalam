@extends('layouts.app')

@section('title', 'Input Absensi Manual')
@section('page_title', 'Input Absensi Manual')
@section('page_subtitle', 'Pencatatan kehadiran manual per siswa atau per kelas dengan pencatatan audit otomatis')

@section('content')
<div class="space-y-6">
    <!-- Filter Class & Date -->
    <div class="mi-card p-5">
        <form method="GET" action="{{ route('attendance.manual') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Tanggal Absensi</label>
                <input type="date" name="attendance_date" value="{{ $selectedDate }}" class="rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs font-semibold">
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Pilih Kelas / Rombel</label>
                <select name="classroom_id" class="rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs font-semibold">
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" @selected((string)$selectedClassroomId === (string)$cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-xl bg-[#17365D] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#102642]">Tampilkan Siswa</button>
        </form>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <!-- Quick Single Input -->
        <div class="mi-card p-5 xl:col-span-4">
            <h3 class="mb-3 text-sm font-extrabold text-[#17365D]">Input Satuan Cepat</h3>
            <form method="POST" action="{{ route('attendance.manual.store') }}" class="space-y-3.5">
                @csrf
                <input type="hidden" name="attendance_date" value="{{ $selectedDate }}">
                <input type="hidden" name="classroom_id" value="{{ $selectedClassroomId }}">

                <div>
                    <label class="mb-1 block text-xs font-bold text-[#17365D]">Peserta Didik</label>
                    <select name="student_id" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2.5 text-xs">
                        <option value="">-- Pilih Siswa --</option>
                        @foreach($students as $st)
                            <option value="{{ $st->id }}">{{ $st->nis }} - {{ $st->full_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-bold text-[#17365D]">Status Kehadiran</label>
                    <select name="status" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2.5 text-xs">
                        @foreach(\App\Models\AttendanceRecord::STATUSES as $stOpt)
                            <option value="{{ $stOpt }}">{{ $stOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-bold text-[#17365D]">Jam Masuk (Opsional)</label>
                    <input type="time" name="check_in_time" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2.5 text-xs">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-bold text-[#17365D]">Keterangan</label>
                    <input type="text" name="notes" placeholder="Contoh: Surat izin orang tua" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2.5 text-xs">
                </div>

                <button type="submit" class="w-full rounded-xl bg-[#087F5B] py-2.5 text-xs font-bold text-white hover:bg-[#066347]">
                    Simpan Absensi Satuan
                </button>
            </form>
        </div>

        <!-- Bulk Class Attendance Input -->
        <div class="mi-card overflow-hidden xl:col-span-8">
            <div class="border-b border-slate-100 bg-[#F5F8F7] px-5 py-3.5">
                <h3 class="text-sm font-extrabold text-[#17365D]">Absensi Manual Satu Kelas ({{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('d M Y') }})</h3>
            </div>

            <form method="POST" action="{{ route('attendance.manual.bulk') }}">
                @csrf
                <input type="hidden" name="attendance_date" value="{{ $selectedDate }}">
                <input type="hidden" name="classroom_id" value="{{ $selectedClassroomId }}">

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-slate-100 text-[11px] font-bold uppercase text-slate-400">
                            <tr>
                                <th class="px-4 py-3">Siswa</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($students as $idx => $student)
                                @php $rec = $existingMap->get($student->id); @endphp
                                <tr>
                                    <td class="px-4 py-3">
                                        <input type="hidden" name="records[{{ $idx }}][student_id]" value="{{ $student->id }}">
                                        <p class="font-bold text-[#17365D]">{{ $student->full_name }}</p>
                                        <p class="text-[11px] text-slate-400">NIS: {{ $student->nis }} {{ $rec ? '• Tercatat: ' . $rec->status . ' (' . $rec->method . ')' : '' }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <select name="records[{{ $idx }}][status]" class="rounded-lg border border-slate-200 bg-[#F5F8F7] px-2.5 py-1.5 text-xs font-semibold">
                                            @foreach(\App\Models\AttendanceRecord::STATUSES as $stOpt)
                                                <option value="{{ $stOpt }}" @selected(($rec?->status ?? 'Hadir') === $stOpt)>{{ $stOpt }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="text" name="records[{{ $idx }}][notes]" value="{{ $rec?->notes }}" placeholder="Catatan..." class="w-full rounded-lg border border-slate-200 bg-[#F5F8F7] px-2.5 py-1.5 text-xs">
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-8 text-center text-slate-400">Belum ada peserta didik aktif di kelas ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($students->isNotEmpty())
                    <div class="border-t border-slate-100 bg-[#F5F8F7] px-5 py-3.5 text-right">
                        <button type="submit" class="rounded-xl bg-[#087F5B] px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#066347]">
                            Simpan Absensi Kelas Ini
                        </button>
                    </div>
                @endif
            </form>
        </div>
    </div>
</div>
@endsection
