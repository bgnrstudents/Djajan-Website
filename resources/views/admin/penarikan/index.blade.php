@extends('layouts.admin')

@section('title', 'Pencairan Saldo UMKM - Djajan')

@section('content')

<div class="mx-auto max-w-7xl space-y-6 pb-10">

<x-admin.page-hero
    badge="Keuangan"
    title="Pencairan Saldo UMKM"
    subtitle="Kelola permintaan penarikan saldo dari UMKM. Proses transfer manual via m-banking lalu konfirmasi di sini.">
    <x-slot:icon>
        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>
        </svg>
    </x-slot:icon>
    <x-slot:right>
        <div class="admin-page-hero-pill inline-flex items-center gap-2 rounded-full px-3.5 py-2 text-xs font-semibold">
            <span class="h-2 w-2 rounded-full bg-amber-400"></span>
            <span class="tabular-nums">{{ $jumlah['menunggu'] }} menunggu diproses</span>
        </div>
    </x-slot:right>
</x-admin.page-hero>

{{-- Tab filter --}}
<div class="flex flex-wrap gap-2">
    @php
        $tabs = [
            'menunggu' => 'Menunggu',
            'diproses' => 'Diproses',
            'selesai'  => 'Selesai',
            'ditolak'  => 'Ditolak',
        ];
    @endphp
    @foreach($tabs as $key => $label)
        <a href="{{ route('admin.penarikan.index', ['status' => $key]) }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium border transition-colors
           {{ $status === $key ? 'bg-djajan-primary text-white border-djajan-primary' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50' }}">
            {{ $label }}
            <span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1 rounded-full text-xs font-semibold
                {{ $status === $key ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600' }}">
                {{ $jumlah[$key] }}
            </span>
        </a>
    @endforeach
</div>

<div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">

    @if(session('sukses'))
    <div class="p-4 border-b border-gray-100 bg-emerald-50/60">
        <p class="text-sm font-medium text-emerald-800">{{ session('sukses') }}</p>
    </div>
    @endif
    @if(session('error'))
    <div class="p-4 border-b border-gray-100 bg-red-50/60">
        <p class="text-sm font-medium text-red-800">{{ session('error') }}</p>
    </div>
    @endif

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50/80 border-b border-gray-200 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    <th class="py-3.5 px-5">UMKM</th>
                    <th class="py-3.5 px-5">Nominal</th>
                    <th class="py-3.5 px-5">Rekening Tujuan</th>
                    <th class="py-3.5 px-5">Tanggal Request</th>
                    <th class="py-3.5 px-5">Status</th>
                    <th class="py-3.5 px-5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">

                @forelse($penarikan as $item)
                <tr class="hover:bg-gray-50/60 transition-colors">
                    <td class="py-4 px-5">
                        <div class="font-medium text-gray-900">{{ $item->umkm->nama_usaha ?? '-' }}</div>
                        <div class="text-xs text-gray-500 mt-0.5">ID: {{ $item->id_umkm }}</div>
                    </td>
                    <td class="py-4 px-5">
                        <span class="font-semibold text-gray-900">Rp {{ number_format($item->nominal, 0, ',', '.') }}</span>
                    </td>
                    <td class="py-4 px-5">
                        <div class="text-gray-900">{{ $item->bank_nama ?? '-' }}</div>
                        <div class="text-xs text-gray-500 font-mono mt-0.5">{{ $item->no_rekening ?? '-' }}</div>
                        <div class="text-xs text-gray-400">a.n. {{ $item->atas_nama ?? '-' }}</div>
                    </td>
                    <td class="py-4 px-5 text-gray-600 text-xs">
                        {{ $item->created_at->format('d M Y, H:i') }}
                        @if($item->catatan_umkm)
                        <div class="text-gray-400 mt-1 italic">"{{ $item->catatan_umkm }}"</div>
                        @endif
                    </td>
                    <td class="py-4 px-5">
                        @php
                            $badgeClass = match($item->status) {
                                'menunggu' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'diproses' => 'bg-blue-50 text-blue-700 border-blue-200',
                                'selesai'  => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'ditolak'  => 'bg-red-50 text-red-700 border-red-200',
                                default    => 'bg-gray-50 text-gray-600 border-gray-200',
                            };
                        @endphp
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badgeClass }}">
                            {{ $item->labelStatus() }}
                        </span>
                        @if($item->dikonfirmasi_pada)
                        <div class="text-xs text-gray-400 mt-1">{{ $item->dikonfirmasi_pada->format('d M Y') }}</div>
                        @endif
                        @if($item->catatan_admin)
                        <div class="text-xs text-gray-500 mt-1 italic">"{{ $item->catatan_admin }}"</div>
                        @endif
                    </td>
                    <td class="py-4 px-5 text-right">
                        @if(in_array($item->status, ['menunggu', 'diproses']))
                        <div class="flex items-center justify-end gap-2">

                            {{-- Tombol Proses (menunggu → diproses) --}}
                            @if($item->status === 'menunggu')
                            <form action="{{ route('admin.penarikan.proses', $item) }}" method="POST">
                                @csrf
                                <button type="submit"
                                    class="px-3 py-1.5 text-xs font-medium rounded-lg bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 transition-colors">
                                    Tandai Diproses
                                </button>
                            </form>
                            @endif

                            {{-- Tombol Konfirmasi --}}
                            <button type="button"
                                onclick="document.getElementById('modal-konfirmasi-{{ $item->id }}').showModal()"
                                class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-emerald-500 text-white hover:bg-emerald-600 transition-colors">
                                ✓ Konfirmasi Transfer
                            </button>

                            {{-- Tombol Tolak --}}
                            <button type="button"
                                onclick="document.getElementById('modal-tolak-{{ $item->id }}').showModal()"
                                class="px-3 py-1.5 text-xs font-medium rounded-lg bg-red-50 text-red-700 border border-red-200 hover:bg-red-100 transition-colors">
                                Tolak
                            </button>
                        </div>
                        @else
                            <span class="text-xs text-gray-400">—</span>
                        @endif
                    </td>
                </tr>

                {{-- Modal Konfirmasi --}}
                @if(in_array($item->status, ['menunggu', 'diproses']))
                <dialog id="modal-konfirmasi-{{ $item->id }}" class="rounded-2xl shadow-xl p-0 w-full max-w-md backdrop:bg-black/40">
                    <form action="{{ route('admin.penarikan.konfirmasi', $item) }}" method="POST" class="p-6 space-y-4">
                        @csrf
                        <h3 class="text-base font-semibold text-gray-900">Konfirmasi Transfer Selesai</h3>
                        <div class="bg-gray-50 rounded-xl p-4 space-y-1 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-500">UMKM</span>
                                <span class="font-medium">{{ $item->umkm->nama_usaha }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Nominal</span>
                                <span class="font-semibold text-emerald-600">Rp {{ number_format($item->nominal, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Rekening</span>
                                <span class="font-mono">{{ $item->no_rekening }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Bank</span>
                                <span>{{ $item->bank_nama }}</span>
                            </div>
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-700 block mb-1.5">Catatan (opsional)</label>
                            <input type="text" name="catatan_admin" placeholder="cth: Transfer BCA 29 Nov 2026"
                                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-djajan-primary/30">
                        </div>
                        <div class="flex gap-2 justify-end pt-2">
                            <button type="button" onclick="this.closest('dialog').close()"
                                class="px-4 py-2 text-sm rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50">Batal</button>
                            <button type="submit"
                                class="px-4 py-2 text-sm rounded-lg bg-emerald-500 text-white font-semibold hover:bg-emerald-600">
                                Ya, Konfirmasi
                            </button>
                        </div>
                    </form>
                </dialog>

                {{-- Modal Tolak --}}
                <dialog id="modal-tolak-{{ $item->id }}" class="rounded-2xl shadow-xl p-0 w-full max-w-md backdrop:bg-black/40">
                    <form action="{{ route('admin.penarikan.tolak', $item) }}" method="POST" class="p-6 space-y-4">
                        @csrf
                        <h3 class="text-base font-semibold text-gray-900">Tolak Permintaan Penarikan</h3>
                        <p class="text-sm text-gray-600">{{ $item->umkm->nama_usaha }} — Rp {{ number_format($item->nominal, 0, ',', '.') }}</p>
                        <div>
                            <label class="text-xs font-medium text-gray-700 block mb-1.5">Alasan Penolakan <span class="text-red-500">*</span></label>
                            <input type="text" name="catatan_admin" required placeholder="cth: Rekening tidak valid, silakan perbarui data rekening"
                                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-300">
                        </div>
                        <div class="flex gap-2 justify-end pt-2">
                            <button type="button" onclick="this.closest('dialog').close()"
                                class="px-4 py-2 text-sm rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50">Batal</button>
                            <button type="submit"
                                class="px-4 py-2 text-sm rounded-lg bg-red-500 text-white font-semibold hover:bg-red-600">
                                Tolak Request
                            </button>
                        </div>
                    </form>
                </dialog>
                @endif

                @empty
                <tr>
                    <td colspan="6" class="py-16 text-center text-sm text-gray-400">
                        Tidak ada permintaan penarikan dengan status "{{ $tabs[$status] ?? $status }}"
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($penarikan->hasPages())
    <div class="px-5 py-4 border-t border-gray-100">
        {{ $penarikan->links() }}
    </div>
    @endif
</div>

</div>
@endsection
