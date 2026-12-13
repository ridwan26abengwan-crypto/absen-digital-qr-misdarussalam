@extends('layouts.app')

@section('title', 'Pengaturan Absensi')
@section('page_title', 'Pengaturan Jadwal & Hari Libur Absensi')
@section('page_subtitle', 'Atur jam masuk, batas terlambat, hari aktif, zona waktu Asia/Jakarta, dan kalender libur')

@section('content')
<div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
    <!-- Schedule & Policy -->
    <div class="mi-card p-6 xl:col-span-7">
        <h3 class="mb-4 text-sm font-extrabold text-[#17365D]">Jadwal &amp; Kebijakan Absensi</h3>

        <form method="POST" action="{{ route('settings.attendance.update') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#17365D]">Nama Jadwal</label>
                    <input type="text" name="name" value="{{ old('name', $schedule->name) }}" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#17365D]">Zona Waktu</label>
                    <select name="timezone" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                        <option value="Asia/Jakarta" @selected($settings->timezone === 'Asia/Jakarta')>Asia/Jakarta (WIB)</option>
                        <option value="Asia/Makassar" @selected($settings->timezone === 'Asia/Makassar')>Asia/Makassar (WITA)</option>
                        <option value="Asia/Jayapura" @selected($settings->timezone === 'Asia/Jayapura')>Asia/Jayapura (WIT)</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#17365D]">Jam Mulai Absensi</label>
                    <input type="time" name="start_time" value="{{ substr($schedule->start_time, 0, 5) }}" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#17365D]">Batas Hadir Tepat Waktu</label>
                    <input type="time" name="on_time_deadline" value="{{ substr($schedule->on_time_deadline, 0, 5) }}" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#17365D]">Batas Akhir Keterlambatan</label>
                    <input type="time" name="late_deadline" value="{{ substr($schedule->late_deadline, 0, 5) }}" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                </div>
            </div>

            <div>
                <label class="mb-2 block text-xs font-bold text-[#17365D]">Hari Aktif Madrasah</label>
                @php
                    $dayLabels = ['Mon' => 'Senin', 'Tue' => 'Selasa', 'Wed' => 'Rabu', 'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu', 'Sun' => 'Minggu'];
                    $activeDays = $schedule->active_days ?? [];
                @endphp
                <div class="flex flex-wrap gap-2">
                    @foreach($dayLabels as $code => $label)
                        <label class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-1.5 text-xs font-semibold">
                            <input type="checkbox" name="active_days[]" value="{{ $code }}" @checked(in_array($code, $activeDays, true)) class="rounded text-[#087F5B]">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="space-y-2.5 rounded-2xl border border-slate-100 bg-[#F5F8F7] p-4 text-xs">
                <label class="flex items-center gap-2.5 font-semibold text-[#17365D]">
                    <input type="checkbox" name="allow_outside_schedule" value="1" @checked($settings->allow_outside_schedule) class="h-4 w-4 rounded text-[#087F5B]">
                    Izinkan scan QR di luar jam/hari jadwal (mode fleksibel / uji coba)
                </label>
                <label class="flex items-center gap-2.5 font-semibold text-[#17365D]">
                    <input type="checkbox" name="require_active_student" value="1" @checked($settings->require_active_student) class="h-4 w-4 rounded text-[#087F5B]">
                    Wajibkan status peserta didik aktif saat scan QR
                </label>
                <label class="flex items-center gap-2.5 font-semibold text-[#17365D]">
                    <input type="checkbox" name="allow_teacher_manual_attendance" value="1" @checked($settings->allow_teacher_manual_attendance) class="h-4 w-4 rounded text-[#087F5B]">
                    Izinkan Guru/Wali Kelas melakukan input absensi manual pada kelas binaannya
                </label>
                <label class="flex items-center gap-2.5 font-semibold text-[#17365D]">
                    <input type="checkbox" name="allow_headmaster_edit" value="1" @checked($settings->allow_headmaster_edit) class="h-4 w-4 rounded text-[#087F5B]">
                    Berikan izin khusus Kepala Madrasah mengubah data absensi
                </label>
            </div>

            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Catatan Kebijakan Absensi</label>
                <textarea name="policy_notes" rows="2" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">{{ old('policy_notes', $settings->policy_notes) }}</textarea>
            </div>

            <div class="text-right">
                <button type="submit" class="rounded-xl bg-[#087F5B] px-5 py-2.5 text-xs font-bold text-white shadow-md hover:bg-[#066347]">
                    Simpan Pengaturan Absensi
                </button>
            </div>
        </form>
    </div>

    <!-- Holidays Manager -->
    <div class="mi-card p-6 xl:col-span-5">
        <h3 class="mb-4 text-sm font-extrabold text-[#17365D]">Pengaturan Tanggal Libur</h3>

        <form method="POST" action="{{ route('settings.holidays.store') }}" class="space-y-3 rounded-2xl border border-slate-100 bg-[#F5F8F7] p-4">
            @csrf
            <div>
                <label class="mb-1 block text-[11px] font-bold text-[#17365D]">Tanggal Libur *</label>
                <input type="date" name="holiday_date" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-bold text-[#17365D]">Keterangan Hari Libur *</label>
                <input type="text" name="title" required placeholder="Contoh: Libur Awal Ramadhan" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            </div>
            <button type="submit" class="w-full rounded-xl bg-[#17365D] py-2 text-xs font-bold text-white hover:bg-[#102642]">Tambah Tanggal Libur</button>
        </form>

        <div class="mt-4 space-y-2 max-h-96 overflow-y-auto">
            @forelse($holidays as $h)
                <div class="flex items-center justify-between rounded-xl border border-slate-100 px-3.5 py-2.5 text-xs">
                    <div>
                        <p class="font-bold text-[#17365D]">{{ $h->title }}</p>
                        <p class="text-[11px] text-slate-500">{{ $h->holiday_date?->translatedFormat('l, d F Y') }}</p>
                    </div>
                    <form method="POST" action="{{ route('settings.holidays.destroy', $h) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg p-1.5 text-rose-600 hover:bg-rose-50" title="Hapus">
                            <i data-lucide="trash-2" class="h-4 w-4"></i>
                        </button>
                    </form>
                </div>
            @empty
                <p class="py-6 text-center text-xs text-slate-400">Belum ada tanggal libur ditambahkan.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
