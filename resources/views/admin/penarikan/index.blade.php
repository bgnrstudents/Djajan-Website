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
    @if($errors->any())
    <div class="p-4 border-b border-gray-100 bg-red-50/60">
        <ul class="list-disc list-inside text-sm font-medium text-red-800 space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50/80 border-b border-gray-200 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    <th class="py-3.5 pl-5 pr-3 whitespace-nowrap">UMKM</th>
                    <th class="py-3.5 px-3 whitespace-nowrap">Nominal</th>
                    <th class="py-3.5 px-3 whitespace-nowrap">Rekening Tujuan</th>
                    <th class="py-3.5 px-3 whitespace-nowrap">Tanggal Request</th>
                    <th class="py-3.5 px-3 whitespace-nowrap">Status</th>
                    <th class="py-3.5 pl-3 pr-5 text-right whitespace-nowrap">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">

                @forelse($penarikan as $item)
                <tr class="hover:bg-gray-50/60 transition-colors align-middle">
                    <td class="py-4 pl-5 pr-3 whitespace-nowrap">
                        <div class="font-semibold text-gray-900">{{ $item->umkm->nama_usaha ?? '-' }}</div>
                        <div class="text-xs text-gray-500 mt-0.5">ID: {{ $item->id_umkm }}</div>
                    </td>
                    <td class="py-4 px-3 whitespace-nowrap">
                        <span class="font-bold text-gray-900 tabular-nums">Rp {{ number_format($item->nominal, 0, ',', '.') }}</span>
                    </td>
                    <td class="py-4 px-3 min-w-[165px]">
                        <div class="font-medium text-gray-900 whitespace-nowrap">{{ $item->bank_nama ?? '-' }}</div>
                        <div class="text-xs text-gray-500 font-mono mt-0.5 whitespace-nowrap">{{ $item->no_rekening ?? '-' }}</div>
                        <div class="text-xs text-gray-400">a.n. {{ $item->atas_nama ?? '-' }}</div>
                    </td>
                    <td class="py-4 px-3 text-xs text-gray-600">
                        <div class="whitespace-nowrap">{{ $item->created_at->format('d M Y, H:i') }}</div>
                        @if($item->catatan_umkm)
                        <div class="text-gray-400 mt-1 italic max-w-[190px] leading-snug">"{{ $item->catatan_umkm }}"</div>
                        @endif
                    </td>
                    <td class="py-4 px-3">
                        @php
                            $badgeClass = match($item->status) {
                                'menunggu' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'diproses' => 'bg-blue-50 text-blue-700 border-blue-200',
                                'selesai'  => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'ditolak'  => 'bg-red-50 text-red-700 border-red-200',
                                default    => 'bg-gray-50 text-gray-600 border-gray-200',
                            };
                        @endphp
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border whitespace-nowrap {{ $badgeClass }}">
                            {{ $item->labelStatus() }}
                        </span>
                        @if($item->dikonfirmasi_pada)
                        <div class="text-xs text-gray-400 mt-1 whitespace-nowrap">{{ $item->dikonfirmasi_pada->format('d M Y') }}</div>
                        @endif
                        @if($item->catatan_admin)
                        <div class="text-xs text-gray-500 mt-1 italic max-w-[180px] leading-snug">"{{ $item->catatan_admin }}"</div>
                        @endif
                    </td>
                    <td class="py-4 pl-3 pr-5 text-right whitespace-nowrap">
                        @if(in_array($item->status, ['menunggu', 'diproses']))
                        <div class="inline-flex items-center justify-end gap-1.5">

                            {{-- Tombol Proses (menunggu → diproses) --}}
                            @if($item->status === 'menunggu')
                            <form action="{{ route('admin.penarikan.proses', $item) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit"
                                    class="inline-flex items-center px-2.5 py-1.5 text-xs font-medium rounded-lg bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 transition-colors whitespace-nowrap">
                                    Tandai Diproses
                                </button>
                            </form>
                            @endif

                            {{-- Tombol Konfirmasi --}}
                            <button type="button"
                                onclick="bukaModalPenarikan('modal-konfirmasi-{{ $item->id }}')"
                                class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 transition-colors whitespace-nowrap">
                                ✓ Konfirmasi Transfer
                            </button>

                            {{-- Tombol Tolak --}}
                            <button type="button"
                                onclick="bukaModalPenarikan('modal-tolak-{{ $item->id }}')"
                                class="inline-flex items-center px-2.5 py-1.5 text-xs font-medium rounded-lg bg-red-50 text-red-700 border border-red-200 hover:bg-red-100 transition-colors whitespace-nowrap">
                                Tolak
                            </button>
                        </div>
                        @elseif($item->status === 'selesai')
                            <div class="inline-flex items-center justify-end gap-1.5">
                                @if($item->urlBuktiTransfer())
                                <button type="button"
                                    onclick="bukaModalPenarikan('modal-bukti-{{ $item->id }}')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition-colors whitespace-nowrap">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>
                                    </svg>
                                    Lihat Bukti
                                </button>
                                @endif
                                <button type="button"
                                    onclick="bukaModalPenarikan('modal-upload-bukti-{{ $item->id }}')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-white text-gray-700 border border-gray-200 hover:bg-gray-50 transition-colors whitespace-nowrap">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                                    </svg>
                                    {{ $item->urlBuktiTransfer() ? 'Ganti Bukti' : 'Upload Bukti' }}
                                </button>
                            </div>
                        @else
                            <span class="text-xs text-gray-400">—</span>
                        @endif
                    </td>
                </tr>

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

@push('modals')
{{-- Modal Konfirmasi & Tolak (dirender di body agar blur menutupi seluruh layar termasuk sidebar & topbar) --}}
@foreach($penarikan as $item)
    @if(in_array($item->status, ['menunggu', 'diproses']))
    <div id="modal-konfirmasi-{{ $item->id }}"
         role="dialog"
         aria-modal="true"
         onclick="if(event.target === this) tutupModalPenarikan(this.id)"
         style="backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);"
         class="fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-900/50 backdrop-blur-md p-4 transition-opacity duration-200">
        <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl ring-1 ring-black/5 overflow-hidden max-h-[90vh] overflow-y-auto">
            <form action="{{ route('admin.penarikan.konfirmasi', $item) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-5">
                @csrf
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 leading-snug">Konfirmasi Transfer Selesai</h3>
                            <p class="text-xs text-gray-500 mt-0.5">Pastikan dana sudah dikirim ke rekening UMKM.</p>
                        </div>
                    </div>
                    <button type="button" onclick="tutupModalPenarikan('modal-konfirmasi-{{ $item->id }}')"
                        aria-label="Tutup"
                        class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors">
                        &times;
                    </button>
                </div>

                <div class="bg-gray-50/90 rounded-xl p-4 space-y-2.5 text-sm border border-gray-100">
                    <div class="flex justify-between gap-4">
                        <span class="text-gray-500">UMKM</span>
                        <span class="font-semibold text-gray-900 text-right">{{ $item->umkm->nama_usaha ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-4 items-center">
                        <span class="text-gray-500">Nominal</span>
                        <span class="font-bold text-emerald-600 text-base">Rp {{ number_format($item->nominal, 0, ',', '.') }}</span>
                    </div>
                    <div class="border-t border-gray-200/70 pt-2.5 flex justify-between gap-4">
                        <span class="text-gray-500">Rekening</span>
                        <span class="font-mono font-medium text-gray-900">{{ $item->no_rekening ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-gray-500">Bank</span>
                        <span class="font-medium text-gray-900 text-right">{{ $item->bank_nama ?? '-' }} (a.n. {{ $item->atas_nama ?? '-' }})</span>
                    </div>
                </div>

                <div>
                    <label class="text-xs font-semibold text-gray-700 block mb-1.5">Bukti Transfer (opsional)</label>
                    <input type="file" name="bukti_transfer" accept="image/jpeg,image/png,image/webp"
                        onchange="previewBuktiTransfer(this, 'preview-bukti-{{ $item->id }}')"
                        class="w-full box-border text-xs text-gray-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 border border-gray-300 rounded-xl p-1.5 cursor-pointer">
                    <p class="text-[11px] text-gray-400 mt-1">Format JPG, PNG, atau WEBP (maks. 5 MB). Akan tampil di aplikasi UMKM.</p>
                    <div id="preview-bukti-{{ $item->id }}" class="hidden mt-2.5 rounded-xl border border-gray-200 bg-gray-50 p-2">
                        <img src="" alt="Preview bukti transfer" class="max-h-44 w-full object-contain rounded-lg">
                    </div>
                </div>

                <div>
                    <label class="text-xs font-semibold text-gray-700 block mb-1.5">Catatan (opsional)</label>
                    <input type="text" name="catatan_admin" placeholder="cth: Transfer {{ $item->bank_nama ?? 'Bank' }} {{ now()->format('d M Y') }}"
                        class="w-full box-border border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-emerald-500/25 focus:border-emerald-600">
                </div>

                <div class="flex gap-2.5 justify-end pt-1">
                    <button type="button" onclick="tutupModalPenarikan('modal-konfirmasi-{{ $item->id }}')"
                        class="px-4 py-2.5 text-sm font-medium rounded-xl border border-gray-200 text-gray-700 hover:bg-gray-50 transition-colors">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-5 py-2.5 text-sm rounded-xl bg-emerald-600 text-white font-semibold hover:bg-emerald-700 shadow-sm transition-colors">
                        Ya, Konfirmasi
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="modal-tolak-{{ $item->id }}"
         role="dialog"
         aria-modal="true"
         onclick="if(event.target === this) tutupModalPenarikan(this.id)"
         style="backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);"
         class="fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-900/50 backdrop-blur-md p-4 transition-opacity duration-200">
        <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl ring-1 ring-black/5 overflow-hidden">
            <form action="{{ route('admin.penarikan.tolak', $item) }}" method="POST" class="p-6 space-y-5">
                @csrf
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 leading-snug">Tolak Permintaan Penarikan</h3>
                            <p class="text-xs text-gray-500 mt-0.5">{{ $item->umkm->nama_usaha ?? '-' }} — Rp {{ number_format($item->nominal, 0, ',', '.') }}</p>
                        </div>
                    </div>
                    <button type="button" onclick="tutupModalPenarikan('modal-tolak-{{ $item->id }}')"
                        aria-label="Tutup"
                        class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors">
                        &times;
                    </button>
                </div>

                <div>
                    <label class="text-xs font-semibold text-gray-700 block mb-1.5">Alasan Penolakan <span class="text-red-500">*</span></label>
                    <input type="text" name="catatan_admin" required placeholder="cth: Rekening tidak valid, silakan perbarui data rekening"
                        class="w-full box-border border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-red-500/25 focus:border-red-500">
                </div>

                <div class="flex gap-2.5 justify-end pt-1">
                    <button type="button" onclick="tutupModalPenarikan('modal-tolak-{{ $item->id }}')"
                        class="px-4 py-2.5 text-sm font-medium rounded-xl border border-gray-200 text-gray-700 hover:bg-gray-50 transition-colors">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-5 py-2.5 text-sm rounded-xl bg-red-600 text-white font-semibold hover:bg-red-700 shadow-sm transition-colors">
                        Tolak Request
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
    @if($item->urlBuktiTransfer())
    <div id="modal-bukti-{{ $item->id }}"
         role="dialog"
         aria-modal="true"
         onclick="if(event.target === this) tutupModalPenarikan(this.id)"
         style="backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);"
         class="fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-900/60 backdrop-blur-md p-4 transition-opacity duration-200">
        <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl ring-1 ring-black/5 overflow-hidden">
            <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
                <div>
                    <h3 class="text-base font-bold text-gray-900">Bukti Transfer Pencairan</h3>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $item->umkm->nama_usaha ?? '-' }} &middot; Rp {{ number_format($item->nominal, 0, ',', '.') }}</p>
                </div>
                <button type="button" onclick="tutupModalPenarikan('modal-bukti-{{ $item->id }}')"
                    aria-label="Tutup"
                    class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors">
                    &times;
                </button>
            </div>
            <div class="p-5 bg-gray-50 flex items-center justify-center">
                <img src="{{ $item->urlBuktiTransfer() }}" alt="Bukti transfer {{ $item->umkm->nama_usaha ?? '' }}"
                    class="max-h-[65vh] w-auto rounded-xl object-contain shadow-sm border border-gray-200 bg-white">
            </div>
            <div class="px-6 py-4 flex items-center justify-between gap-3 border-t border-gray-100 text-xs text-gray-500">
                <span>{{ $item->bank_nama ?? '-' }} &middot; {{ $item->no_rekening ?? '-' }}</span>
                <a href="{{ $item->urlBuktiTransfer() }}" target="_blank" rel="noopener"
                    class="font-semibold text-emerald-600 hover:text-emerald-700 hover:underline">
                    Buka Gambar Penuh &rarr;
                </a>
            </div>
        </div>
    </div>
    @endif
    @if($item->status === 'selesai')
    <div id="modal-upload-bukti-{{ $item->id }}"
         role="dialog"
         aria-modal="true"
         onclick="if(event.target === this) tutupModalPenarikan(this.id)"
         style="backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);"
         class="fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-900/50 backdrop-blur-md p-4 transition-opacity duration-200">
        <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl ring-1 ring-black/5 overflow-hidden max-h-[90vh] overflow-y-auto">
            <form action="{{ route('admin.penarikan.bukti', $item) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-5">
                @csrf
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 leading-snug">
                            {{ $item->urlBuktiTransfer() ? 'Ganti Bukti Transfer' : 'Upload Bukti Transfer' }}
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $item->umkm->nama_usaha ?? '-' }} &middot; Rp {{ number_format($item->nominal, 0, ',', '.') }}</p>
                    </div>
                    <button type="button" onclick="tutupModalPenarikan('modal-upload-bukti-{{ $item->id }}')"
                        aria-label="Tutup"
                        class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors">
                        &times;
                    </button>
                </div>

                <div>
                    <label class="text-xs font-semibold text-gray-700 block mb-1.5">File Gambar Bukti Transfer <span class="text-red-500">*</span></label>
                    <input type="file" name="bukti_transfer" required accept="image/jpeg,image/png,image/webp"
                        onchange="previewBuktiTransfer(this, 'preview-upload-bukti-{{ $item->id }}')"
                        class="w-full box-border text-xs text-gray-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 border border-gray-300 rounded-xl p-1.5 cursor-pointer">
                    <p class="text-[11px] text-gray-400 mt-1">Format JPG, PNG, atau WEBP (maks. 5 MB). Akan tampil di aplikasi UMKM.</p>
                    <div id="preview-upload-bukti-{{ $item->id }}" class="hidden mt-2.5 rounded-xl border border-gray-200 bg-gray-50 p-2">
                        <img src="" alt="Preview bukti transfer" class="max-h-48 w-full object-contain rounded-lg">
                    </div>
                </div>

                <div class="flex gap-2.5 justify-end pt-1">
                    <button type="button" onclick="tutupModalPenarikan('modal-upload-bukti-{{ $item->id }}')"
                        class="px-4 py-2.5 text-sm font-medium rounded-xl border border-gray-200 text-gray-700 hover:bg-gray-50 transition-colors">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-5 py-2.5 text-sm rounded-xl bg-emerald-600 text-white font-semibold hover:bg-emerald-700 shadow-sm transition-colors">
                        Simpan Bukti
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
@endforeach

<script>
function bukaModalPenarikan(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('hidden');
    el.classList.add('flex');
    document.body.style.overflow = 'hidden';
}
function tutupModalPenarikan(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.add('hidden');
    el.classList.remove('flex');
    document.body.style.overflow = '';
}
function previewBuktiTransfer(input, previewId) {
    const wrap = document.getElementById(previewId);
    if (!wrap) return;
    const img = wrap.querySelector('img');
    const file = input.files && input.files[0];
    if (!file) {
        wrap.classList.add('hidden');
        if (img) img.removeAttribute('src');
        return;
    }
    const reader = new FileReader();
    reader.onload = function (e) {
        if (img) img.src = e.target.result;
        wrap.classList.remove('hidden');
    };
    reader.readAsDataURL(file);
}
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('[id^="modal-konfirmasi-"], [id^="modal-tolak-"], [id^="modal-bukti-"], [id^="modal-upload-bukti-"]').forEach(function (el) {
            el.classList.add('hidden');
            el.classList.remove('flex');
        });
        document.body.style.overflow = '';
    }
});
</script>
@endpush
