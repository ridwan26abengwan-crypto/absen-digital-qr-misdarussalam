@extends('layouts.app')

@section('title', 'Beranda')
@section('page_title', $user->isGuru() ? 'Dashboard Guru / Wali Kelas' : ($user->isKepalaMadrasah() ? 'Dashboard Kepala Madrasah' : 'Dashboard Admin'))
@section('page_subtitle', ($school->school_name ?? 'MIS DARUSSALAM') . ' • ' . ($activeYear?->label ?? 'Tahun Pelajaran Aktif'))

@section('content')
<div class="space-y-6">
    <!-- Hero Madrasah Banner -->
    <div
        class="relative overflow-hidden rounded-3xl p-6 text-white shadow-xl sm:p-7"
        style="background: #0E2440;"
    >
        <!-- Character Illustration Background -->
        <img
            src="{{ asset('images/madrasah-login-hero.jpg') }}"
            alt=""
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 h-full w-full object-cover object-[center_30%] opacity-45"
        >
        <!-- High-Contrast Navy & Emerald Scrim Overlay -->
        <div
            class="pointer-events-none absolute inset-0 islamic-pattern"
            style="background: linear-gradient(95deg, rgba(14, 36, 64, 0.94) 0%, rgba(17, 67, 87, 0.85) 55%, rgba(6, 95, 70, 0.70) 100%);"
        ></div>

        <div class="relative z-10 flex flex-col justify-between gap-5 lg:flex-row lg:items-center">
            <div class="flex items-center gap-4">
                @if($user->isGuru() && $user->teacher?->photo_url)
                    <img src="{{ $user->teacher->photo_url }}" alt="{{ $user->name }}" class="h-16 w-16 rounded-2xl border-2 border-[#D6AD55] object-cover shadow-lg">
                @elseif(!empty($school->logo_path))
                    <img src="{{ asset('storage/' . $school->logo_path) }}" alt="Logo {{ $school->card_header_title }}" class="h-16 w-16 shrink-0 rounded-2xl bg-white object-contain p-1.5 shadow-lg ring-2 ring-[#D6AD55]">
                @elseif($user->isGuru())
                    <div class="flex h-16 w-16 items-center justify-center rounded-2xl border-2 border-[#D6AD55] bg-[#091A30]/80 text-2xl font-extrabold text-[#FDE68A]">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @else
                    <x-illustrations.madrasah-emblem class="h-16 w-16 shrink-0 drop-shadow-lg" />
                @endif

                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-0.5 text-[11px] font-extrabold text-[#0E2440] shadow-xs">
                        <i data-lucide="sparkles" class="h-3.5 w-3.5 text-[#087F5B]"></i>
                        {{ $user->role?->display_name }}
                    </span>
                    <h2 class="mt-1.5 text-xl font-extrabold text-white drop-shadow-xs sm:text-2xl">Assalamu'alaikum, {{ $user->name }}</h2>
                    <p class="mt-0.5 text-xs font-medium text-slate-100 sm:text-sm">
                        @if($user->isGuru())
                            Kelas binaan: <span class="font-bold text-[#FDE68A]">{{ $classrooms->pluck('name')->implode(', ') ?: 'Belum ditugaskan' }}</span>
                        @elseif($user->isKepalaMadrasah())
                            Ringkasan monitoring kehadiran peserta didik {{ $school->card_header_title }} secara real-time.
                        @else
                            {{ $school->tagline }} &bull; Tingkat kehadiran hari ini: <span class="font-extrabold text-[#FDE68A]">{{ $attendanceRateToday }}%</span>
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if($user->hasRole(['admin', 'guru']))
                    <a href="{{ route('scan.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-[#D6AD55] px-4 py-2.5 text-xs font-extrabold text-[#0E2440] shadow-md transition hover:bg-[#e2ba64]">
                        <i data-lucide="scan-line" class="h-4 w-4"></i>
                        <span>Buka Scanner QR</span>
                    </a>
                @endif
                <a href="{{ route('attendance.reports') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/30 bg-[#091A30]/80 px-4 py-2.5 text-xs font-bold text-white shadow-sm backdrop-blur-xs transition hover:bg-[#091A30]">
                    <i data-lucide="file-bar-chart-2" class="h-4 w-4 text-[#FDE68A]"></i>
                    <span>Rekap &amp; Cetak Laporan</span>
                </a>
                @if($user->isKepalaMadrasah())
                    <a href="{{ route('attendance.reports.pdf', ['report_type' => 'monthly']) }}" target="_blank" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-extrabold text-[#0E2440] shadow-md transition hover:bg-[#EAF5EF]">
                        <i data-lucide="printer" class="h-4 w-4 text-[#087F5B]"></i>
                        <span>PDF Bulanan</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    <!-- 7 Statistic Cards -->
    @php
        $statCards = [
            ['label' => 'Total Peserta Didik', 'value' => $totalStudents, 'icon' => 'users', 'bg' => 'bg-[#17365D]', 'badge' => 'Siswa Aktif'],
            ['label' => 'Total Guru', 'value' => $totalTeachers, 'icon' => 'graduation-cap', 'bg' => 'bg-[#087F5B]', 'badge' => 'Pendidik'],
            ['label' => 'Hadir Hari Ini', 'value' => $totalPresent, 'icon' => 'user-check', 'bg' => 'bg-emerald-600', 'badge' => $attendanceRateToday . '%'],
            ['label' => 'Terlambat', 'value' => $terlambatCount, 'icon' => 'clock-alert', 'bg' => 'bg-[#D6AD55]', 'badge' => 'Hari Ini'],
            ['label' => 'Sakit', 'value' => $sakitCount, 'icon' => 'heart-pulse', 'bg' => 'bg-sky-600', 'badge' => 'Hari Ini'],
            ['label' => 'Izin', 'value' => $izinCount, 'icon' => 'file-check', 'bg' => 'bg-indigo-600', 'badge' => 'Hari Ini'],
            ['label' => 'Alpa', 'value' => $alpaCount, 'icon' => 'user-x', 'bg' => 'bg-rose-600', 'badge' => 'Hari Ini'],
        ];
    @endphp

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7">
        @foreach($statCards as $card)
            <div
                class="mi-card mi-card-hover p-4"
                x-data="{ count: 0, target: {{ (int) $card['value'] }} }"
                x-init="
                    let step = Math.max(1, Math.ceil(target / 18));
                    let timer = setInterval(() => {
                        if (count + step >= target) { count = target; clearInterval(timer); }
                        else { count += step; }
                    }, 22);
                "
            >
                <div class="flex items-center justify-between">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl {{ $card['bg'] }} text-white shadow-sm">
                        <i data-lucide="{{ $card['icon'] }}" class="h-5 w-5"></i>
                    </div>
                    <span class="rounded-full bg-[#EAF5EF] px-2 py-0.5 text-[10px] font-bold text-[#087F5B]">{{ $card['badge'] }}</span>
                </div>
                <p class="mt-3 text-2xl font-extrabold text-[#17365D]" x-text="count">{{ $card['value'] }}</p>
                <p class="mt-0.5 text-xs font-medium text-slate-500">{{ $card['label'] }}</p>
            </div>
        @endforeach
    </div>

    <!-- Charts Grid: Weekly & Monthly -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="mi-card p-5">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold text-[#17365D]">Grafik Kehadiran Mingguan</h3>
                    <p class="text-xs text-slate-500">7 hari terakhir (data database real-time)</p>
                </div>
                <span class="rounded-lg bg-[#EAF5EF] px-2.5 py-1 text-[11px] font-bold text-[#087F5B]">Mingguan</span>
            </div>
            <div class="relative h-64">
                <canvas id="weeklyAttendanceChart"></canvas>
            </div>
        </div>

        <div class="mi-card p-5">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold text-[#17365D]">Grafik Kehadiran Bulanan</h3>
                    <p class="text-xs text-slate-500">Tren 6 bulan terakhir</p>
                </div>
                <span class="rounded-lg bg-[#F7EED7] px-2.5 py-1 text-[11px] font-bold text-[#17365D]">Bulanan</span>
            </div>
            <div class="relative h-64">
                <canvas id="monthlyAttendanceChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Per-Class Stats & Latest Attendance -->
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <!-- Per-Class Attendance -->
        <div class="mi-card p-5 xl:col-span-5">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold text-[#17365D]">Statistik Kehadiran Per Kelas</h3>
                    <p class="text-xs text-slate-500">Rekap kehadiran hari ini ({{ $now->translatedFormat('d M Y') }})</p>
                </div>
                <a href="{{ route('classrooms.index') }}" class="text-xs font-bold text-[#087F5B] hover:underline">Lihat Kelas</a>
            </div>

            <div class="space-y-3.5">
                @forelse($classrooms as $cls)
                    <div class="rounded-2xl border border-slate-100 bg-[#F5F8F7] p-3.5">
                        <div class="flex items-center justify-between text-xs">
                            <div>
                                <span class="font-extrabold text-[#17365D]">{{ $cls->name }}</span>
                                <span class="ml-1.5 text-slate-500">&bull; {{ $cls->homeroomTeacher?->full_name ?? 'Belum ada wali kelas' }}</span>
                            </div>
                            <span class="font-bold text-[#087F5B]">{{ $cls->present_today }}/{{ $cls->student_count }} ({{ $cls->attendance_percentage }}%)</span>
                        </div>
                        <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-slate-200">
                            <div class="h-full rounded-full bg-gradient-to-r from-[#17365D] to-[#087F5B] transition-all duration-500" style="width: {{ min(100, $cls->attendance_percentage) }}%"></div>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-200 p-6 text-center text-xs text-slate-500">
                        Belum ada kelas / rombel aktif.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Latest Attendance Table -->
        <div class="mi-card p-5 xl:col-span-7">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold text-[#17365D]">Absensi Terbaru</h3>
                    <p class="text-xs text-slate-500">10 catatan kehadiran terakhir yang masuk ke sistem</p>
                </div>
                <a href="{{ route('attendance.history') }}" class="text-xs font-bold text-[#087F5B] hover:underline">Semua Riwayat</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            <th class="pb-3 pr-3">Peserta Didik</th>
                            <th class="pb-3 px-3">Kelas</th>
                            <th class="pb-3 px-3">Waktu Absensi</th>
                            <th class="pb-3 pl-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentAttendances as $att)
                            @php
                                $badgeClass = match($att->status) {
                                    'Hadir' => 'bg-[#EAF5EF] text-[#087F5B]',
                                    'Terlambat' => 'bg-amber-100 text-amber-800',
                                    'Sakit' => 'bg-sky-100 text-sky-800',
                                    'Izin' => 'bg-indigo-100 text-indigo-800',
                                    default => 'bg-rose-100 text-rose-700',
                                };
                            @endphp
                            <tr class="hover:bg-[#F5F8F7]/80">
                                <td class="py-3 pr-3">
                                    <p class="font-bold text-[#17365D]">{{ $att->student?->full_name ?? '-' }}</p>
                                    <p class="text-[11px] text-slate-400">NIS: {{ $att->student?->nis ?? '-' }}</p>
                                </td>
                                <td class="px-3 py-3 font-medium text-slate-600">{{ $att->classroom?->name ?? '-' }}</td>
                                <td class="px-3 py-3 text-slate-600">
                                    {{ $att->attendance_date?->translatedFormat('d M Y') }}
                                    <span class="block text-[11px] font-semibold text-[#17365D]">
                                        {{ $att->check_in_time ? substr($att->check_in_time, 0, 5) . ' WIB' : '-' }} ({{ $att->method }})
                                    </span>
                                </td>
                                <td class="py-3 pl-3 text-right">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ $badgeClass }}">
                                        {{ $att->status }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-slate-400">Belum ada data absensi tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Guru Assigned Class Students -->
    @if($user->isGuru() && $guruStudents->isNotEmpty())
        <div class="mi-card p-5">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold text-[#17365D]">Daftar Peserta Didik Kelas Binaan</h3>
                    <p class="text-xs text-slate-500">Peserta didik yang terdaftar pada kelas tanggung jawab Anda</p>
                </div>
                <a href="{{ route('attendance.manual') }}" class="rounded-xl bg-[#087F5B] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#066347]">Input Manual</a>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($guruStudents as $st)
                    <a href="{{ route('students.show', $st) }}" class="flex items-center gap-3 rounded-2xl border border-slate-100 bg-[#F5F8F7] p-3 transition hover:border-[#087F5B]/40 hover:bg-white">
                        @if($st->photo_url)
                            <img src="{{ $st->photo_url }}" alt="{{ $st->full_name }}" class="h-11 w-11 rounded-xl object-cover">
                        @elseif($st->gender === 'P')
                            <x-illustrations.student-girl class="h-11 w-11 shrink-0" />
                        @else
                            <x-illustrations.student-boy class="h-11 w-11 shrink-0" />
                        @endif
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold text-[#17365D]">{{ $st->full_name }}</p>
                            <p class="text-[11px] text-slate-500">NIS {{ $st->nis }} &bull; {{ $st->activeClassAssignment?->classroom?->name }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof window.Chart === 'undefined') return;

    const weeklyCtx = document.getElementById('weeklyAttendanceChart');
    if (weeklyCtx) {
        new window.Chart(weeklyCtx, {
            type: 'bar',
            data: {
                labels: @json($weeklyLabels),
                datasets: [
                    { label: 'Hadir', data: @json($weeklyHadir), backgroundColor: '#087F5B', borderRadius: 6 },
                    { label: 'Terlambat', data: @json($weeklyTerlambat), backgroundColor: '#D6AD55', borderRadius: 6 },
                    { label: 'Sakit/Izin/Alpa', data: @json($weeklyTidakHadir), backgroundColor: '#17365D', borderRadius: 6 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    const monthlyCtx = document.getElementById('monthlyAttendanceChart');
    if (monthlyCtx) {
        new window.Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: @json($monthlyLabels),
                datasets: [
                    {
                        label: 'Hadir & Terlambat',
                        data: @json($monthlyHadir),
                        borderColor: '#087F5B',
                        backgroundColor: 'rgba(8, 127, 91, 0.14)',
                        fill: true,
                        tension: 0.35
                    },
                    {
                        label: 'Tidak Hadir (S/I/A)',
                        data: @json($monthlyTidakHadir),
                        borderColor: '#D6AD55',
                        backgroundColor: 'rgba(214, 173, 85, 0.14)',
                        fill: true,
                        tension: 0.35
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }
});
</script>
@endpush
