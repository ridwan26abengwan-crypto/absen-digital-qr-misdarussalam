@extends('layouts.app')

@section('title', $user->isKepalaMadrasah() ? 'Buat Surat Resmi' : ($user->isAdmin() ? 'Surat Resmi Kepala Madrasah' : 'Surat Tugas & Pemberitahuan'))
@section('page_title', $user->isKepalaMadrasah() ? 'Pembuatan Surat Resmi Kepala Madrasah' : ($user->isAdmin() ? 'Surat Resmi dari Kepala Madrasah' : 'Surat Tugas & Pemberitahuan Madrasah'))
@section('page_subtitle', $user->isKepalaMadrasah()
    ? 'Buat surat SP 1-3, Penugasan Operator, Tugas Pelatihan/Bimtek, dan Pemanggilan Wali Murid lalu kirim ke Admin'
    : ($user->isAdmin()
        ? 'Terima surat resmi dari Kepala Madrasah, unduh PDF, atau teruskan ke akun Guru terkait'
        : 'Daftar surat tugas, pembinaan, atau pemanggilan wali murid yang diteruskan Admin kepada Anda'))

@section('content')
<div
    class="space-y-6"
    x-data="{
        category: 'sp_1',
        letterNumber: @js($defaultNumber),
        subject: '',
        recipientName: '',
        recipientPosition: '',
        selectedTeacherId: '',
        selectedStudentId: '',
        body: '',
        templates: @js($templates),
        numberByCategory: @js($numberByCategory),
        teachersMap: @js($teachers->keyBy('id')->map(fn($t) => ['name' => $t->full_name, 'position' => $t->position])),
        studentsMap: @js($students->keyBy('id')->map(fn($s) => ['name' => $s->full_name, 'parent' => $s->parent_name ?? '', 'cls' => $s->activeClassAssignment?->classroom?->name ?? '-'])),
        init() {
            this.applyTemplate();
        },
        applyTemplate() {
            const t = this.templates[this.category];
            if (t) {
                this.subject = t.subject;
                this.recipientPosition = t.recipient_position;
                this.body = t.body;
            }
            if (this.numberByCategory[this.category]) {
                this.letterNumber = this.numberByCategory[this.category];
            }
        },
        onTeacherChange() {
            const t = this.teachersMap[this.selectedTeacherId];
            if (t) {
                this.recipientName = t.name;
                this.recipientPosition = t.position;
            }
        },
        onStudentChange() {
            const s = this.studentsMap[this.selectedStudentId];
            if (s) {
                this.recipientName = this.category === 'panggilan_wali'
                    ? (s.parent ? s.parent + ' (Wali dari ' + s.name + ')' : 'Orang Tua / Wali dari ' + s.name)
                    : s.name;
                this.recipientPosition = 'Kelas ' + s.cls;
            }
        }
    }"
>
    @if($user->isKepalaMadrasah())
        <!-- FORM KEPALA MADRASAH: Buat Surat Resmi & Kirim ke Admin -->
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <div class="mi-card p-6 xl:col-span-8">
                <div class="mb-5 flex items-center gap-3 border-b border-slate-100 pb-4">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#17365D] text-[#D6AD55]">
                        <i data-lucide="scroll-text" class="h-5 w-5"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-extrabold text-[#17365D]">Formulir Surat Resmi Kepala Madrasah</h2>
                        <p class="text-xs text-slate-500">Pilih jenis surat untuk mengisi draf template resmi secara otomatis, lalu kirim ke Admin.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('officialLetters.store') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Jenis Surat Resmi *</label>
                        <select name="category" x-model="category" @change="applyTemplate()" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs font-semibold text-[#17365D]">
                            @foreach(\App\Models\OfficialLetter::CATEGORIES as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Nomor Surat *</label>
                        <input type="text" name="letter_number" x-model="letterNumber" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 font-mono text-xs font-semibold">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Perihal / Judul Surat *</label>
                        <input type="text" name="subject" x-model="subject" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs font-semibold">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Pilih Guru Terkait (Opsional)</label>
                        <select name="teacher_id" x-model="selectedTeacherId" @change="onTeacherChange()" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                            <option value="">-- Tidak / Isi Manual --</option>
                            @foreach($teachers as $t)
                                <option value="{{ $t->id }}">{{ $t->full_name }} ({{ $t->position }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Pilih Siswa Terkait (Untuk SP / Panggilan Wali)</label>
                        <select name="student_id" x-model="selectedStudentId" @change="onStudentChange()" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                            <option value="">-- Tidak / Isi Manual --</option>
                            @foreach($students as $s)
                                <option value="{{ $s->id }}">{{ $s->nis }} - {{ $s->full_name }} ({{ $s->activeClassAssignment?->classroom?->name ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Nama Penerima / Yang Ditugaskan *</label>
                        <input type="text" name="recipient_name" x-model="recipientName" required placeholder="Nama Guru / Operator / Orang Tua / Siswa" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Jabatan / Kelas / Keterangan</label>
                        <input type="text" name="recipient_position" x-model="recipientPosition" placeholder="Contoh: Guru Kelas IV / Orang Tua Siswa" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Tanggal Kegiatan / Pelaksanaan (Opsional)</label>
                        <input type="date" name="event_date" value="{{ $now->toDateString() }}" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Waktu / Jam (Opsional)</label>
                        <input type="text" name="event_time" placeholder="Contoh: 08.00 WIB s.d. Selesai" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Tempat / Lokasi (Opsional)</label>
                        <input type="text" name="event_location" placeholder="Contoh: Ruang Kepala MIS Darussalam / Aula Kemenag Kab. Subang" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Isi Surat Resmi (Dapat Diedit) *</label>
                        <textarea name="body" x-model="body" rows="6" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs leading-relaxed"></textarea>
                    </div>

                    <div class="sm:col-span-2 flex justify-end border-t border-slate-100 pt-4">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#087F5B] px-6 py-3 text-xs font-extrabold text-white shadow-md hover:bg-[#066347]">
                            <i data-lucide="send" class="h-4 w-4"></i>
                            <span>Simpan &amp; Kirim ke Admin</span>
                        </button>
                    </div>
                </form>
            </div>

            <div class="mi-card p-6 xl:col-span-4 space-y-4">
                <h3 class="text-sm font-extrabold text-[#17365D]">Daftar Template Surat Wajib Kepsek</h3>
                <ul class="space-y-2 text-xs text-slate-600">
                    <li class="flex items-start gap-2"><i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0 text-[#087F5B]"></i><span><strong>SP 1, SP 2, SP 3:</strong> Pembinaan kedisiplinan guru, staf, atau peserta didik.</span></li>
                    <li class="flex items-start gap-2"><i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0 text-[#087F5B]"></i><span><strong>Surat Penugasan Operator:</strong> Penetapan tugas pengelolaan sistem &amp; data madrasah.</span></li>
                    <li class="flex items-start gap-2"><i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0 text-[#087F5B]"></i><span><strong>Surat Tugas Pelatihan / Bimtek:</strong> Penugasan guru mengikuti workshop atau bimtek.</span></li>
                    <li class="flex items-start gap-2"><i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0 text-[#087F5B]"></i><span><strong>Surat Pemanggilan Orang Tua:</strong> Undangan resmi wali murid terkait pembinaan siswa.</span></li>
                </ul>
                <div class="rounded-2xl border border-[#D6AD55]/40 bg-[#F7EED7]/50 p-3.5 text-[11px] text-[#17365D]">
                    <strong>Alur Pengiriman:</strong> Surat yang dibuat Kepala Madrasah otomatis masuk ke panel <strong>Admin</strong>, lalu Admin dapat mencetak atau meneruskannya ke akun <strong>Guru</strong> terkait.
                </div>
            </div>
        </div>
    @endif

    <!-- TABEL DAFTAR SURAT RESMI -->
    <div class="mi-card overflow-hidden">
        <div class="border-b border-slate-100 bg-[#17365D] px-5 py-3.5 text-white flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-extrabold">
                    {{ $user->isGuru() ? 'Surat Tugas & Pemberitahuan dari Kepala Madrasah / Admin' : 'Arsip & Distribusi Surat Resmi Kepala Madrasah' }}
                </h3>
                <p class="text-[11px] text-emerald-200">Cetak langsung A4 Portrait atau unduh file PDF berkop resmi.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-[#F5F8F7] text-[11px] font-bold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nomor &amp; Jenis Surat</th>
                        <th class="px-4 py-3">Penerima &amp; Perihal</th>
                        <th class="px-4 py-3">Status Distribusi</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($letters as $lt)
                        <tr class="hover:bg-[#F5F8F7]/60">
                            <td class="px-4 py-3">
                                <p class="font-mono font-bold text-[#17365D]">{{ $lt->letter_number }}</p>
                                <span class="mt-0.5 inline-block rounded-full bg-[#EAF5EF] px-2.5 py-0.5 text-[10px] font-bold text-[#087F5B]">{{ $lt->category_label }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-bold text-[#17365D]">{{ $lt->recipient_name }}</p>
                                <p class="text-[11px] text-slate-500">{{ $lt->subject }}</p>
                            </td>
                            <td class="px-4 py-3">
                                @if($lt->status === 'sent_to_teacher')
                                    <span class="rounded-full bg-[#EAF5EF] px-2.5 py-0.5 text-[10px] font-extrabold text-[#087F5B]">
                                        Dikirim ke Guru ({{ $lt->targetUser?->name ?? '-' }})
                                    </span>
                                @else
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-extrabold text-amber-800">
                                        Di Panel Admin
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                    @if($user->isAdmin())
                                        <form method="POST" action="{{ route('officialLetters.forward', $lt) }}" class="inline-flex items-center gap-1.5">
                                            @csrf
                                            <select name="target_user_id" required class="rounded-lg border border-slate-200 bg-[#F5F8F7] px-2 py-1 text-[11px]">
                                                <option value="">-- Kirim ke Akun Guru --</option>
                                                @foreach($guruUsers as $gu)
                                                    <option value="{{ $gu->id }}" @selected((int)$lt->target_user_id === (int)$gu->id)>{{ $gu->name }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="rounded-lg bg-[#087F5B] px-2.5 py-1 text-[11px] font-bold text-white hover:bg-[#066347]">
                                                Kirim
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('officialLetters.show', $lt) }}" target="_blank" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-bold text-[#17365D] hover:bg-slate-50">
                                        <i data-lucide="printer" class="h-3.5 w-3.5"></i> Cetak A4
                                    </a>
                                    <a href="{{ route('officialLetters.show', [$lt, 'format' => 'pdf']) }}" target="_blank" class="inline-flex items-center gap-1 rounded-lg bg-[#17365D] px-2.5 py-1 text-[11px] font-bold text-white hover:bg-[#102642]">
                                        <i data-lucide="file-down" class="h-3.5 w-3.5"></i> PDF
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-10 text-center text-slate-400">Belum ada surat resmi tersedia.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($letters->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $letters->links() }}</div>
        @endif
    </div>
</div>
@endsection
