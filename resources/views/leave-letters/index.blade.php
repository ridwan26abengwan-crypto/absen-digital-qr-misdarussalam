@extends('layouts.app')

@section('title', 'Pembuatan Surat Izin')
@section('page_title', 'Pembuatan Surat Izin Peserta Didik')
@section('page_subtitle', 'Buat dan cetak surat izin resmi berkop MIS Darussalam dalam format cetak langsung atau PDF')

@section('content')
<div
    class="grid grid-cols-1 gap-6 xl:grid-cols-12"
    x-data="{
        selectedStudentId: '',
        letterType: 'izin_tidak_masuk',
        parentName: '',
        parentPhone: '',
        studentsMap: @js($students->keyBy('id')->map(fn($s) => [
            'parent_name' => $s->parent_name ?? '',
            'parent_phone' => $s->parent_phone ?? '',
            'nis' => $s->nis,
            'classroom' => $s->activeClassAssignment?->classroom?->name ?? '-'
        ])),
        onStudentChange() {
            const st = this.studentsMap[this.selectedStudentId];
            if (st) {
                this.parentName = st.parent_name || '';
                this.parentPhone = st.parent_phone || '';
            }
        }
    }"
>
    <!-- Form Pembuatan Surat Izin -->
    <div class="mi-card p-6 xl:col-span-8">
        <div class="mb-5 flex items-center gap-3 border-b border-slate-100 pb-4">
            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#17365D] text-[#D6AD55]">
                <i data-lucide="file-signature" class="h-5 w-5"></i>
            </div>
            <div>
                <h2 class="text-base font-extrabold text-[#17365D]">Formulir Surat Izin Resmi</h2>
                <p class="text-xs text-slate-500">Isi detail surat izin peserta didik, lalu cetak langsung atau unduh sebagai PDF resmi.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('leaveLetters.generate') }}" target="_blank" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            @csrf
            <div class="sm:col-span-2">
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Pilih Peserta Didik *</label>
                <select name="student_id" x-model="selectedStudentId" @change="onStudentChange()" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs font-semibold text-[#17365D]">
                    <option value="">-- Pilih Peserta Didik --</option>
                    @foreach($students as $st)
                        <option value="{{ $st->id }}">{{ $st->nis }} - {{ $st->full_name }} ({{ $st->activeClassAssignment?->classroom?->name ?? '-' }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Jenis Surat Izin *</label>
                <select name="letter_type" x-model="letterType" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs font-semibold">
                    <option value="izin_tidak_masuk">Surat Izin Tidak Masuk Madrasah</option>
                    <option value="izin_sakit">Surat Keterangan Izin Sakit</option>
                    <option value="izin_pulang_awal">Surat Izin Pulang Awal / Meninggalkan Pelajaran</option>
                    <option value="dispensasi">Surat Dispensasi Kegiatan</option>
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Nomor Surat *</label>
                <input type="text" name="letter_number" value="{{ $defaultNumber }}" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 font-mono text-xs font-semibold">
            </div>

            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Tanggal Mulai *</label>
                <input type="date" name="start_date" value="{{ $now->toDateString() }}" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
            </div>

            <div x-show="letterType !== 'izin_pulang_awal'">
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Tanggal Selesai (Opsional)</label>
                <input type="date" name="end_date" value="{{ $now->toDateString() }}" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
            </div>

            <div x-show="letterType === 'izin_pulang_awal'" x-cloak>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Jam Izin Keluar</label>
                <input type="time" name="leave_time" value="{{ $now->format('H:i') }}" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
            </div>

            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Nama Orang Tua / Wali</label>
                <input type="text" name="parent_name" x-model="parentName" placeholder="Otomatis terisi dari data siswa" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
            </div>

            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">No. Telepon Orang Tua / Wali</label>
                <input type="text" name="parent_phone" x-model="parentPhone" placeholder="08xxxxxxxxxx" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
            </div>

            <div class="sm:col-span-2">
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Alasan / Keterangan Izin *</label>
                <textarea name="reason" rows="3" required placeholder="Contoh: Menghadiri acara keluarga di luar kota / sedang sakit demam berdasarkan keterangan orang tua." class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs"></textarea>
            </div>

            <div class="sm:col-span-2 rounded-2xl border border-[#087F5B]/20 bg-[#EAF5EF] p-3.5 text-xs">
                <label class="flex items-center gap-2.5 font-bold text-[#065F46]">
                    <input type="checkbox" name="sync_attendance" value="1" checked class="h-4 w-4 rounded text-[#087F5B]">
                    <span>Sekaligus catat status Izin/Sakit ke daftar absensi pada tanggal tersebut (khusus Izin Tidak Masuk &amp; Izin Sakit)</span>
                </label>
            </div>

            <div class="sm:col-span-2 flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-4">
                <button type="submit" name="format" value="html" class="inline-flex items-center gap-2 rounded-xl border border-[#17365D] bg-white px-5 py-2.5 text-xs font-bold text-[#17365D] hover:bg-slate-50">
                    <i data-lucide="printer" class="h-4 w-4"></i>
                    <span>Preview &amp; Cetak Langsung</span>
                </button>
                <button type="submit" name="format" value="pdf" class="inline-flex items-center gap-2 rounded-xl bg-[#087F5B] px-5 py-2.5 text-xs font-bold text-white shadow-md hover:bg-[#066347]">
                    <i data-lucide="file-down" class="h-4 w-4"></i>
                    <span>Unduh / Cetak PDF Resmi</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Panduan Singkat -->
    <div class="mi-card p-6 xl:col-span-4 space-y-4">
        <h3 class="text-sm font-extrabold text-[#17365D]">Informasi Surat Resmi</h3>
        <div class="rounded-2xl border border-slate-100 bg-[#F5F8F7] p-4 text-xs space-y-2">
            <p class="font-bold text-[#087F5B]">Kop Surat Aktif:</p>
            <p class="font-extrabold text-[#17365D]">{{ $school->foundation_name }}</p>
            <p class="font-bold">{{ $school->school_name }}</p>
            <p class="text-slate-600">{{ $school->address }}</p>
        </div>
        <ul class="space-y-2 text-xs text-slate-600">
            <li class="flex items-start gap-2">
                <i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0 text-[#087F5B]"></i>
                <span>Menyertakan logo madrasah yang telah diunggah dan tanda tangan Kepala Madrasah / Wali Kelas.</span>
            </li>
            <li class="flex items-start gap-2">
                <i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0 text-[#087F5B]"></i>
                <span>Opsi sinkronisasi otomatis mencatat status <strong>Sakit</strong> atau <strong>Izin</strong> ke riwayat absensi.</span>
            </li>
            <li class="flex items-start gap-2">
                <i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0 text-[#087F5B]"></i>
                <span>Setiap pembuatan surat tercatat dalam Audit Log sistem.</span>
            </li>
        </ul>
    </div>
</div>
@endsection
