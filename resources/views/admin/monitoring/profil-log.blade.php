<x-app-layout title="Log Perubahan Profil">

    @php
        $adaFilter = collect($filter)->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
    @endphp

    <div class="mb-5">
        <p class="text-sm font-medium text-status-neutral">Super Admin — Audit Akun</p>
        <h2 class="mt-1 text-2xl font-bold">Log Perubahan Profil</h2>
        <p class="mt-1 text-sm text-ui-muted">
            Catatan riwayat perubahan username/nama, nomor HP, email, dan password pengguna beserta waktu kejadiannya.
        </p>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.monitoring.profil-log') }}" class="mb-5 rounded-xl border border-ui-border bg-ui-card p-5">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div>
                <label for="user_id" class="block text-xs font-medium uppercase text-ui-muted">Pengguna</label>
                <select id="user_id" name="user_id" class="mt-1 block w-full rounded-lg border-ui-border text-sm shadow-sm focus:border-status-neutral focus:ring-status-neutral">
                    <option value="">Semua pengguna</option>
                    @foreach($daftarUser as $u)
                        <option value="{{ $u->id_user }}" @selected((string) ($filter['user_id'] ?? '') === (string) $u->id_user)>
                            {{ $u->nama_lengkap }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="kolom" class="block text-xs font-medium uppercase text-ui-muted">Bagian Diubah</label>
                <select id="kolom" name="kolom" class="mt-1 block w-full rounded-lg border-ui-border text-sm shadow-sm focus:border-status-neutral focus:ring-status-neutral">
                    <option value="">Semua bagian</option>
                    @foreach($daftarKolom as $kode => $label)
                        <option value="{{ $kode }}" @selected(($filter['kolom'] ?? '') === $kode)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="dari" class="block text-xs font-medium uppercase text-ui-muted">Dari Tanggal</label>
                <input type="date" id="dari" name="dari" value="{{ $filter['dari'] ?? '' }}"
                       class="mt-1 block w-full rounded-lg border-ui-border text-sm shadow-sm focus:border-status-neutral focus:ring-status-neutral">
            </div>

            <div>
                <label for="sampai" class="block text-xs font-medium uppercase text-ui-muted">Sampai Tanggal</label>
                <input type="date" id="sampai" name="sampai" value="{{ $filter['sampai'] ?? '' }}"
                       class="mt-1 block w-full rounded-lg border-ui-border text-sm shadow-sm focus:border-status-neutral focus:ring-status-neutral">
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <button type="submit" class="rounded-lg bg-status-neutral px-4 py-2 text-sm font-semibold text-ui-card hover:opacity-90">
                Terapkan Filter
            </button>

            @if($adaFilter)
                <a href="{{ route('admin.monitoring.profil-log') }}" class="rounded-lg border border-ui-border px-4 py-2 text-sm font-medium hover:bg-ui-page">
                    Reset
                </a>
            @endif

            <p class="ml-auto text-sm text-ui-muted">
                <strong class="text-ui-text">{{ $logs->total() }}</strong> catatan perubahan
            </p>
        </div>
    </form>

    {{-- Tabel Log --}}
    <div class="overflow-hidden rounded-xl border border-ui-border bg-ui-card">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-ui-border text-sm">
                <thead class="bg-ui-page text-left text-ui-muted">
                    <tr>
                        <th class="px-4 py-3">Tanggal & Waktu</th>
                        <th class="px-4 py-3">Pengguna</th>
                        <th class="px-4 py-3">Bagian Diubah</th>
                        <th class="px-4 py-3">Nilai Lama</th>
                        <th class="px-4 py-3">Nilai Baru</th>
                        <th class="px-4 py-3">Diubah Oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ui-border">
                    @forelse($logs as $log)
                        <tr class="hover:bg-ui-page">
                            <td class="whitespace-nowrap px-4 py-3 text-ui-muted">
                                {{ $log->created_at ? $log->created_at->translatedFormat('d M Y, H:i') : '-' }}
                            </td>
                            <td class="px-4 py-3 font-medium">
                                {{ $log->user->nama_lengkap ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border border-ui-border bg-ui-page px-2.5 py-0.5 text-xs font-semibold">
                                    {{ $log->label_kolom }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-ui-muted">
                                {{ $log->nilai_lama ?? '—' }}
                            </td>
                            <td class="px-4 py-3 font-medium text-ui-text">
                                {{ $log->nilai_baru ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-ui-muted">
                                @if($log->diubah_oleh === $log->id_user)
                                    Sendiri
                                @else
                                    {{ $log->pelaku->nama_lengkap ?? 'Admin' }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-ui-muted">
                                Belum ada catatan perubahan profil.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-5">{{ $logs->links() }}</div>

</x-app-layout>
