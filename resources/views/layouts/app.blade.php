<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') - {{ $schoolSetting->card_header_title ?? 'MIS DARUSSALAM' }} Absensi Digital</title>
    @if(!empty($schoolSetting?->logo_path))
        <link rel="icon" href="{{ asset('storage/' . $schoolSetting->logo_path) }}">
        <link rel="apple-touch-icon" href="{{ asset('storage/' . $schoolSetting->logo_path) }}">
    @else
        <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='30' fill='%2317365D'/%3E%3Cpath d='M32 9L38 24L53 30L38 36L32 51L26 36L11 30L26 24Z' fill='%23087F5B' stroke='%23D6AD55' stroke-width='2'/%3E%3C/svg%3E">
    @endif
    <x-motion-boot />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body
    class="min-h-screen bg-[#F5F8F7] text-[#17365D] antialiased islamic-pattern-subtle"
    x-data="{
        sidebarOpen: false,
        notifOpen: false,
        confirmOpen: false,
        confirmTitle: 'Konfirmasi Tindakan',
        confirmMessage: 'Apakah Anda yakin ingin melanjutkan?',
        confirmFormId: null,
        openConfirm(formId, title, message) {
            this.confirmFormId = formId;
            this.confirmTitle = title || 'Konfirmasi Tindakan';
            this.confirmMessage = message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            this.confirmOpen = true;
        },
        submitConfirm() {
            if (this.confirmFormId) {
                const form = document.getElementById(this.confirmFormId);
                if (form) form.submit();
            }
            this.confirmOpen = false;
        }
    }"
>
@php
    $currentUser = auth()->user()?->loadMissing('role', 'teacher');
    $canManual = $currentUser?->isAdmin()
        || ($currentUser?->isKepalaMadrasah() && ($attSetting->allow_headmaster_edit ?? false))
        || ($currentUser?->isGuru() && ($attSetting->allow_teacher_manual_attendance ?? false) && ($currentUser->teacher?->can_manual_attendance ?? false));
@endphp

<div class="flex min-h-screen">
    <!-- Mobile Sidebar Backdrop -->
    <div
        x-show="sidebarOpen"
        x-transition:enter="transition-opacity ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-[#102642]/55 backdrop-blur-xs lg:hidden no-print"
        x-cloak
    ></div>

    <!-- Left Sidebar -->
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col bg-[#17365D] text-white shadow-2xl transition-transform duration-300 ease-in-out lg:sticky lg:top-0 lg:h-screen lg:shrink-0 no-print"
    >
        <!-- Brand Header -->
        <div class="relative overflow-hidden border-b border-white/10 px-5 py-5 islamic-pattern">
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    @if(!empty($schoolSetting?->logo_path))
                        <img src="{{ asset('storage/' . $schoolSetting->logo_path) }}" alt="Logo Madrasah" class="h-11 w-11 rounded-xl bg-white object-contain p-1 shadow-md">
                    @else
                        <x-illustrations.madrasah-emblem class="h-11 w-11 shrink-0 drop-shadow-md" />
                    @endif
                    <div class="min-w-0">
                        <p class="truncate text-sm font-extrabold tracking-wide text-white">{{ $schoolSetting->card_header_title ?? 'MIS DARUSSALAM' }}</p>
                        <p class="truncate text-[11px] font-medium text-[#D6AD55]">Absensi Digital QR</p>
                    </div>
                </a>
                <button @click="sidebarOpen = false" class="rounded-lg p-1.5 text-white/70 hover:bg-white/10 hover:text-white lg:hidden">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
        </div>

        <!-- Navigation Menu -->
        <nav class="flex-1 space-y-5 overflow-y-auto px-4 py-5 text-sm">
            <!-- DASHBOARD -->
            <div>
                <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-widest text-[#D6AD55]/90">Dashboard</p>
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 font-medium transition {{ request()->routeIs('dashboard') ? 'bg-[#087F5B] text-white shadow-md' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                    <i data-lucide="layout-dashboard" class="h-4.5 w-4.5"></i>
                    <span>Beranda</span>
                </a>
            </div>

            <!-- MANAJEMEN MADRASAH -->
            <div>
                <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-widest text-[#D6AD55]/90">Manajemen Madrasah</p>
                <div class="space-y-1">
                    <a href="{{ route('students.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 font-medium transition {{ request()->routeIs('students.*') ? 'bg-[#087F5B] text-white shadow-md' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                        <i data-lucide="users" class="h-4.5 w-4.5"></i>
                        <span>Data Peserta Didik</span>
                    </a>
                    @if($currentUser?->hasRole(['admin', 'kepala_madrasah']))
                        <a href="{{ route('teachers.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 font-medium transition {{ request()->routeIs('teachers.*') ? 'bg-[#087F5B] text-white shadow-md' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                            <i data-lucide="graduation-cap" class="h-4.5 w-4.5"></i>
                            <span>Data Guru</span>
                        </a>
                    @endif
                    <a href="{{ route('classrooms.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 font-medium transition {{ request()->routeIs('classrooms.*') ? 'bg-[#087F5B] text-white shadow-md' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                        <i data-lucide="school" class="h-4.5 w-4.5"></i>
                        <span>Kelas / Rombel</span>
                    </a>
                </div>
            </div>

            <!-- ABSENSI -->
            <div>
                <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-widest text-[#D6AD55]/90">Absensi</p>
                <div class="space-y-1">
                    @if($currentUser?->hasRole(['admin', 'guru']))
                        <a href="{{ route('scan.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 font-medium transition {{ request()->routeIs('scan.*') ? 'bg-[#087F5B] text-white shadow-md' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                            <i data-lucide="scan-line" class="h-4.5 w-4.5"></i>
                            <span>Scan QR Code</span>
                        </a>
                    @endif
                    @if($canManual)
                        <a href="{{ route('attendance.manual') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 font-medium transition {{ request()->routeIs('attendance.manual*') ? 'bg-[#087F5B] text-white shadow-md' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                            <i data-lucide="clipboard-check" class="h-4.5 w-4.5"></i>
                            <span>Input Absensi Manual</span>
                        </a>
                    @endif
                    <a href="{{ route('attendance.history') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 font-medium transition {{ request()->routeIs('attendance.history*') ? 'bg-[#087F5B] text-white shadow-md' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                        <i data-lucide="history" class="h-4.5 w-4.5"></i>
                        <span>Riwayat Absensi</span>
                    </a>
                    <a href="{{ route('attendance.reports') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 font-medium transition {{ request()->routeIs('attendance.reports*') ? 'bg-[#087F5B] text-white shadow-md' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                        <i data-lucide="file-bar-chart-2" class="h-4.5 w-4.5"></i>
                        <span>Rekapitulasi Absensi</span>
                    </a>
                    @if($currentUser?->hasRole(['admin', 'kepala_madrasah', 'guru']))
                        <a href="{{ route('leaveLetters.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 font-medium transition {{ request()->routeIs('leaveLetters.*') ? 'bg-[#087F5B] text-white shadow-md' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                            <i data-lucide="file-signature" class="h-4.5 w-4.5"></i>
                            <span>{{ $currentUser->isGuru() ? 'Pengajuan Surat Izin' : 'Persetujuan Surat Izin' }}</span>
                        </a>
                        <a href="{{ route('officialLetters.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 font-medium transition {{ request()->routeIs('officialLetters.*') ? 'bg-[#087F5B] text-white shadow-md' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                            <i data-lucide="scroll-text" class="h-4.5 w-4.5"></i>
                            <span>{{ $currentUser->isKepalaMadrasah() ? 'Buat Surat Resmi' : ($currentUser->isAdmin() ? 'Surat Resmi Kepsek' : 'Surat Tugas & Info') }}</span>
                        </a>
                    @endif
                </div>
            </div>

            <!-- KARTU IDENTITAS -->
            @if($currentUser?->isAdmin())
                <div>
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-widest text-[#D6AD55]/90">Kartu Identitas</p>
                    <div class="space-y-1">
                        <a href="{{ route('qrcodes.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 font-medium transition {{ request()->routeIs('qrcodes.index') ? 'bg-[#087F5B] text-white shadow-md' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                            <i data-lucide="qr-code" class="h-4.5 w-4.5"></i>
                            <span>Generate QR Code</span>
                        </a>
                        <a href="{{ route('qrcodes.printCards') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 font-medium transition {{ request()->routeIs('qrcodes.printCards') ? 'bg-[#087F5B] text-white shadow-md' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                            <i data-lucide="id-card" class="h-4.5 w-4.5"></i>
                            <span>Cetak QR Code</span>
                        </a>
                    </div>
                </div>

                <!-- PENGATURAN -->
                <div>
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-widest text-[#D6AD55]/90">Pengaturan</p>
                    <div class="space-y-1">
                        <a href="{{ route('settings.school') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 font-medium transition {{ request()->routeIs('settings.school*') ? 'bg-[#087F5B] text-white shadow-md' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                            <i data-lucide="landmark" class="h-4.5 w-4.5"></i>
                            <span>Identitas Madrasah</span>
                        </a>
                        <a href="{{ route('settings.attendance') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 font-medium transition {{ request()->routeIs('settings.attendance*') ? 'bg-[#087F5B] text-white shadow-md' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                            <i data-lucide="clock" class="h-4.5 w-4.5"></i>
                            <span>Pengaturan Absensi</span>
                        </a>
                        <a href="{{ route('settings.accounts') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 font-medium transition {{ request()->routeIs('settings.accounts*') ? 'bg-[#087F5B] text-white shadow-md' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                            <i data-lucide="user-cog" class="h-4.5 w-4.5"></i>
                            <span>Manajemen Akun</span>
                        </a>
                        <a href="{{ route('settings.security') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 font-medium transition {{ request()->routeIs('settings.security*') ? 'bg-[#087F5B] text-white shadow-md' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                            <i data-lucide="shield-check" class="h-4.5 w-4.5"></i>
                            <span>Keamanan</span>
                        </a>
                    </div>
                </div>
            @endif
        </nav>

        <!-- Bottom Role Card & Logout -->
        <div class="border-t border-white/10 bg-[#102642]/60 p-4">
            <div class="mb-3 flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#087F5B] text-sm font-bold text-white ring-2 ring-[#D6AD55]/50">
                    {{ strtoupper(substr($currentUser?->name ?? 'U', 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-bold text-white">{{ $currentUser?->name }}</p>
                    <p class="truncate text-[11px] text-[#D6AD55]">{{ $currentUser?->role?->display_name }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-white/10 px-3 py-2 text-xs font-semibold text-white transition hover:bg-rose-600">
                    <i data-lucide="log-out" class="h-4 w-4"></i>
                    <span>Keluar Sistem</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="flex min-h-screen min-w-0 flex-1 flex-col">
        <!-- Top Header -->
        <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/95 backdrop-blur-md no-print">
            <div class="mx-auto flex w-full max-w-[1440px] flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <button @click="sidebarOpen = true" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-[#17365D] hover:bg-[#EAF5EF] lg:hidden" aria-label="Buka Menu">
                        <i data-lucide="menu" class="h-5 w-5"></i>
                    </button>
                    <div>
                        <h1 class="text-base font-bold text-[#17365D] sm:text-lg">@yield('page_title', 'Beranda')</h1>
                        <p class="hidden text-xs text-slate-500 sm:block">@yield('page_subtitle', $schoolSetting->school_name ?? 'MIS DARUSSALAM WANASARI')</p>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 sm:gap-3">
                    <!-- Real-time Clock -->
                    <div
                        x-data="{
                            timeStr: '',
                            dateStr: '',
                            tick() {
                                const now = new Date();
                                this.timeStr = new Intl.DateTimeFormat('id-ID', {
                                    timeZone: 'Asia/Jakarta',
                                    hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
                                }).format(now) + ' WIB';
                                this.dateStr = new Intl.DateTimeFormat('id-ID', {
                                    timeZone: 'Asia/Jakarta',
                                    weekday: 'short', day: '2-digit', month: 'short', year: 'numeric'
                                }).format(now);
                            }
                        }"
                        x-init="tick(); setInterval(() => tick(), 1000)"
                        class="hidden items-center gap-2 rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-1.5 text-xs md:flex"
                    >
                        <i data-lucide="clock" class="h-3.5 w-3.5 text-[#087F5B]"></i>
                        <span class="font-medium text-slate-600" x-text="dateStr"></span>
                        <span class="font-bold text-[#17365D]" x-text="timeStr"></span>
                    </div>

                    <!-- Active Academic Year -->
                    @if($activeYear)
                        <span class="hidden items-center gap-1.5 rounded-xl bg-[#EAF5EF] px-3 py-1.5 text-xs font-semibold text-[#087F5B] sm:inline-flex">
                            <i data-lucide="calendar-range" class="h-3.5 w-3.5"></i>
                            TP {{ $activeYear->name }} ({{ $activeYear->semester }})
                        </span>
                    @endif

                    <!-- ONLINE Status -->
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-[#087F5B]">
                        <span class="h-2 w-2 animate-pulse rounded-full bg-emerald-500"></span>
                        ONLINE
                    </span>

                    <!-- Notifications Bell -->
                    <div class="relative">
                        <button @click="notifOpen = !notifOpen" class="relative flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-[#17365D] transition hover:bg-[#EAF5EF]" aria-label="Notifikasi">
                            <i data-lucide="bell" class="h-4.5 w-4.5"></i>
                            @if(($unreadCount ?? 0) > 0)
                                <span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">
                                    {{ $unreadCount }}
                                </span>
                            @endif
                        </button>

                        <div
                            x-show="notifOpen"
                            @click.outside="notifOpen = false"
                            x-transition
                            class="absolute right-0 mt-2 w-80 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl z-50"
                            x-cloak
                        >
                            <div class="flex items-center justify-between border-b border-slate-100 bg-[#17365D] px-4 py-3 text-white">
                                <span class="text-xs font-bold">Notifikasi Sistem</span>
                                @if(($unreadCount ?? 0) > 0)
                                    <form method="POST" action="{{ route('notifications.readAll') }}">
                                        @csrf
                                        <button type="submit" class="text-[11px] font-medium text-[#D6AD55] hover:underline">Tandai dibaca</button>
                                    </form>
                                @endif
                            </div>
                            <div class="max-h-72 divide-y divide-slate-100 overflow-y-auto">
                                @forelse($unreadNotifications ?? [] as $notif)
                                    <div class="flex items-start gap-3 p-3 {{ $notif->is_read ? 'opacity-65' : 'bg-[#EAF5EF]/40' }}">
                                        <div class="mt-0.5 h-2 w-2 shrink-0 rounded-full {{ $notif->type === 'warning' ? 'bg-amber-500' : 'bg-[#087F5B]' }}"></div>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-bold text-[#17365D]">{{ $notif->title }}</p>
                                            <p class="mt-0.5 text-xs text-slate-600">{{ $notif->message }}</p>
                                            <p class="mt-1 text-[10px] text-slate-400">{{ $notif->created_at?->diffForHumans() }}</p>
                                        </div>
                                        @if(!$notif->is_read)
                                            <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                                @csrf
                                                <button type="submit" class="text-[10px] font-semibold text-[#087F5B] hover:underline">OK</button>
                                            </form>
                                        @endif
                                    </div>
                                @empty
                                    <div class="p-6 text-center text-xs text-slate-500">
                                        Belum ada notifikasi baru.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Toast Flash Messages -->
        <div class="mx-auto w-full max-w-[1440px] px-4 pt-4 sm:px-6 lg:px-8 no-print">
            @if(session('success'))
                <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" x-transition class="mb-3 flex items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-[#EAF5EF] px-4 py-3 text-sm font-medium text-[#087F5B] shadow-sm">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="check-circle-2" class="h-5 w-5 shrink-0"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button @click="show = false" class="rounded-lg p-1 hover:bg-emerald-200/50"><i data-lucide="x" class="h-4 w-4"></i></button>
                </div>
            @endif

            @if(session('error'))
                <div x-data="{ show: true }" x-show="show" x-transition class="mb-3 flex items-center justify-between gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700 shadow-sm">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="alert-circle" class="h-5 w-5 shrink-0"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button @click="show = false" class="rounded-lg p-1 hover:bg-rose-200/50"><i data-lucide="x" class="h-4 w-4"></i></button>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 shadow-sm">
                    <div class="flex items-center gap-2 font-bold">
                        <i data-lucide="alert-triangle" class="h-4 w-4"></i>
                        <span>Periksa kembali input Anda:</span>
                    </div>
                    <ul class="mt-1 list-disc pl-6 text-xs">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <!-- Page Content -->
        <main class="mx-auto w-full max-w-[1440px] flex-1 px-4 pb-10 pt-4 sm:px-6 lg:px-8" data-enter-root>
            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="border-t border-slate-200/70 bg-white/80 no-print">
            <div class="mx-auto w-full max-w-[1440px] px-4 py-3 text-center text-xs text-slate-500 sm:px-6 lg:px-8">
                &copy; {{ date('Y') }} <span class="font-semibold text-[#17365D]">{{ $schoolSetting->school_name ?? 'MIS DARUSSALAM WANASARI' }}</span> &bull; {{ $schoolSetting->tagline ?? 'Madrasah Digital, Disiplin, dan Berkarakter Islami' }}
            </div>
        </footer>
    </div>
</div>

<!-- Global Confirmation Modal -->
<div x-show="confirmOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[#102642]/60 p-4 backdrop-blur-xs no-print" x-cloak>
    <div @click.outside="confirmOpen = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <div class="flex items-start gap-3">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                <i data-lucide="alert-triangle" class="h-6 w-6"></i>
            </div>
            <div>
                <h3 class="text-base font-bold text-[#17365D]" x-text="confirmTitle"></h3>
                <p class="mt-1 text-sm text-slate-600" x-text="confirmMessage"></p>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-2.5">
            <button type="button" @click="confirmOpen = false" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
            <button type="button" @click="submitConfirm()" class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Ya, Lanjutkan</button>
        </div>
    </div>
</div>

@stack('scripts')
</body>
</html>
