@props(['title' => 'Sistem Monitoring Pencairan Anggaran Terintegrasi'])

@php
    $user = auth()->user();
    $role = $user?->role?->nama_role;

    // Label peran, ditambah nama tim untuk pegawai. Peran pemeriksa (verifikator,
    // PPK, bendahara, PPSPM) sengaja tidak diberi imbuhan tim: tugas memeriksanya
    // berlaku lintas tim, jadi "Bendahara Tim Umum" justru menyesatkan walau
    // akunnya memang anggota tim Umum.
    // Contoh hasil: "Pegawai · Tim Produksi, IPDS".
    $roleLabel = $role === 'admin'
        ? 'Super Admin'
        : ucwords(str_replace('_', ' ', (string) $role));

    if ($role === 'pegawai' && $namaTim = $user?->namaTim()) {
        $roleLabel .= ' · Tim ' . $namaTim;
    }

    $sidebarClass = match (true) {
        $role === 'pegawai' => 'bg-pov-pengajuan',
        in_array($role, ['verifikator', 'verifikator_1', 'verifikator_2', 'verifikator_3']) => 'bg-pov-verifikasi',
        in_array($role, ['ppk', 'bendahara', 'ppspm']) => 'bg-pov-pencairan',
        default => 'bg-status-neutral',
    };
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/webp" href="{{ asset('aset/bps-icon.webp') }}">
    <title>{{ $title }} - Sistem Monitoring Pencairan Anggaran Terintegrasi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-ui-page text-ui-text antialiased">
<div class="min-h-screen md:flex">
    <aside class="{{ $sidebarClass }} w-full text-ui-card md:min-h-screen md:w-72">
        <div class="border-b border-ui-card/20 px-6 py-5">
            {{-- Logo berteks gelap di atas latar transparan, sedangkan sidebar berwarna
                 pekat dan berbeda-beda per role. Alas putih menjaga logo tetap terbaca
                 di ketiga warna itu. --}}
            <div class="mb-4 inline-flex rounded-lg bg-white px-3 py-2">
                <x-application-logo class="h-7 w-auto" />
            </div>
            <p class="text-lg font-bold leading-tight">SiMoncer</p>
            <p class="mt-1 text-xs leading-snug text-ui-card/70">Sistem Monitoring Pencairan Anggaran Terintegrasi</p>
        </div>

        {{-- Identitas akun: nama dan peran disatukan di satu tempat, tidak lagi
             terpecah antara sidebar dan header halaman, dan ukurannya dinaikkan
             agar terbaca sekali lihat. --}}
        @auth
            <div class="border-b border-ui-card/20 px-6 py-4">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-ui-card/60">Masuk sebagai</p>
                <p class="mt-1.5 text-base font-bold leading-snug">{{ $user?->nama_lengkap ?? $user?->name ?? '-' }}</p>
                <p class="mt-1 text-sm font-medium leading-snug text-ui-card/80">{{ $roleLabel }}</p>
            </div>
        @endauth

        <nav class="space-y-1 p-4 text-sm font-medium">
            @if($role === 'pegawai')
                <a href="{{ route('pegawai.dashboard') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Dashboard</a>
                <a href="{{ route('pengajuan.index') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Daftar Pengajuan</a>
                <a href="{{ route('pengajuan.create') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Buat Pengajuan</a>
            @elseif($role === 'admin')
                <p class="px-3 pb-1 pt-2 text-xs font-semibold uppercase tracking-wide text-ui-card/60">Monitoring</p>
                <a href="{{ route('admin.monitoring.dashboard') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Dashboard Monitoring</a>
                <a href="{{ route('admin.monitoring.pengajuan') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Semua Pengajuan</a>
                <a href="{{ route('admin.monitoring.terhapus') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Pengajuan Terhapus</a>
                <a href="{{ route('admin.monitoring.aktivitas') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Log Aktivitas</a>
                <a href="{{ route('admin.monitoring.admin-log') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Log Aktivitas Admin</a>
                <a href="{{ route('admin.monitoring.profil-log') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Log Perubahan Profil</a>

                <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wide text-ui-card/60">Administrasi</p>
                <a href="{{ route('admin.users.index') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Manajemen User</a>
                <a href="{{ route('admin.tim.index') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Manajemen Tim</a>
            @elseif(in_array($role, ['verifikator', 'verifikator_1', 'verifikator_2', 'verifikator_3']))
                <a href="{{ route('verifikator.dashboard') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Dashboard</a>
                <a href="{{ route('verifikator.pengajuan.index') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Daftar Pengajuan</a>
                <a href="{{ route('verifikator.riwayat') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Riwayat</a>
            @elseif($role === 'bendahara')
                <a href="{{ route('bendahara.dashboard') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Dashboard</a>
                <a href="{{ route('bendahara.pengajuan.index') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Daftar Pengajuan</a>
                <a href="{{ route('bendahara.riwayat') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Riwayat</a>
            @elseif($role === 'ppk')
                <a href="{{ route('ppk.dashboard') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Dashboard</a>
                <a href="{{ route('ppk.pengajuan.index') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Daftar Pengajuan</a>
                <a href="{{ route('ppk.riwayat') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Riwayat</a>
            @elseif($role === 'ppspm')
                <a href="{{ route('ppspm.dashboard') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Dashboard</a>
                <a href="{{ route('ppspm.pengajuan.index') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Daftar Pengajuan</a>
                <a href="{{ route('ppspm.pengajuan.index', ['tab' => 'kppn']) }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Pantau KPPN</a>
                <a href="{{ route('ppspm.riwayat') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Riwayat</a>
            @endif

            {{-- Pengajuan SPJ: pengajuan selalu atas nama Tim Kerja --}}
            @if(in_array($role, ['verifikator', 'ppk', 'bendahara', 'ppspm']))
                <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wide text-ui-card/60">Pengajuan Tim</p>
                <a href="{{ route('pengajuan.create') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Buat Pengajuan SPJ</a>
                <a href="{{ route('pengajuan.index') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Daftar Pengajuan Tim</a>
            @endif

            {{-- Menu akun: tersedia untuk semua role, di luar percabangan peran --}}
            @auth
                <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wide text-ui-card/60">Akun</p>
                <a href="{{ route('password.edit') }}" class="block rounded-lg px-3 py-2 hover:bg-ui-card/10">Pengaturan Akun</a>

                <form method="POST" action="{{ route('notifikasi-wa.toggle') }}" class="mt-2 px-3">
                    @csrf
                    @method('PATCH')
                    @php($notifAktif = (bool) (auth()->user()->notifikasi_wa ?? true))
                    <button type="submit"
                            class="flex w-full items-center justify-between rounded-lg border border-ui-card/15 bg-ui-card/10 px-3 py-2 text-xs font-medium transition hover:bg-ui-card/20">
                        <span>Notifikasi WhatsApp</span>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[10px] font-bold {{ $notifAktif ? 'bg-emerald-500 text-white' : 'bg-gray-500/70 text-gray-100' }}">
                            {{ $notifAktif ? 'ON' : 'OFF' }}
                        </span>
                    </button>
                </form>
            @endauth
        </nav>
    </aside>

    <div class="min-w-0 flex-1">
        <header class="flex items-center justify-between border-b border-ui-border bg-ui-card px-4 py-4 md:px-8">
            {{-- Peran tidak lagi ditulis di sini; sudah menyatu dengan nama
                 akun pada blok identitas di sidebar. --}}
            <h1 class="text-xl font-semibold">{{ $title }}</h1>

            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-ui-border px-4 py-2 text-sm font-medium hover:bg-ui-page">
                        Logout
                    </button>
                </form>
            @endauth
        </header>

        <main class="p-4 md:p-8">
            @if(session('success'))
                <div class="mb-5 rounded-lg border border-status-approved/20 bg-status-approved/10 px-4 py-3 text-sm text-status-approved">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-5 rounded-lg border border-status-rejected/20 bg-status-rejected/10 px-4 py-3 text-sm text-status-rejected">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Pesan validasi form; tanpa blok ini kegagalan validasi hanya
                 memuat ulang halaman tanpa penjelasan apa pun.
                 $errors hanya di-share oleh middleware group "web", karena itu
                 keberadaannya diperiksa agar layout tetap aman dirender di luar request. --}}
            @if(isset($errors) && $errors->any())
                <div class="mb-5 rounded-lg border border-status-rejected/20 bg-status-rejected/10 px-4 py-3 text-sm text-status-rejected">
                    <p class="font-semibold">Periksa kembali isian berikut:</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach($errors->all() as $pesan)
                            <li>{{ $pesan }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function konfirmasiKeputusan(event, formElement, customText = null) {
            event.preventDefault();
            Swal.fire({
                title: 'Konfirmasi Keputusan',
                text: customText || "Apakah Anda yakin ingin memproses data ini?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#059669',
                cancelButtonColor: '#ef4444',
                confirmButtonText: 'Ya, Proses',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    formElement.submit();
                }
            });
        }
    </script>
{{-- Skrip khusus halaman/komponen. Diletakkan di akhir body, dan sebagai skrip
     biasa (bukan module) sehingga tetap berjalan sebelum Alpine dimulai oleh
     berkas app.js — penting bagi komponen yang mendaftarkan diri lewat
     peristiwa 'alpine:init'. --}}
@stack('skrip')
</body>
</html>