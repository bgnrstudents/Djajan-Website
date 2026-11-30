<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PenarikanSaldo;
use App\Models\Umkm;
use App\Support\UploadFoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenarikanSaldoController extends Controller
{
    /**
     * GET /admin/penarikan — daftar semua request penarikan
     */
    public function index(Request $request)
    {
        $status = $request->query('status', 'menunggu');

        $query = PenarikanSaldo::with('umkm')
            ->orderByDesc('created_at');

        if (in_array($status, ['menunggu', 'diproses', 'selesai', 'ditolak'], true)) {
            $query->where('status', $status);
        }

        $penarikan = $query->paginate(20)->withQueryString();

        $jumlah = [
            'menunggu' => PenarikanSaldo::where('status', 'menunggu')->count(),
            'diproses' => PenarikanSaldo::where('status', 'diproses')->count(),
            'selesai'  => PenarikanSaldo::where('status', 'selesai')->count(),
            'ditolak'  => PenarikanSaldo::where('status', 'ditolak')->count(),
        ];

        return view('admin.penarikan.index', compact('penarikan', 'status', 'jumlah'));
    }

    /**
     * POST /admin/penarikan/{id}/konfirmasi — admin konfirmasi sudah transfer
     */
    public function konfirmasi(Request $request, PenarikanSaldo $penarikan)
    {
        if (!in_array($penarikan->status, ['menunggu', 'diproses'])) {
            return back()->with('error', 'Request ini sudah selesai atau ditolak.');
        }

        $request->validate([
            'catatan_admin'  => 'nullable|string|max:255',
            'bukti_transfer' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], $this->pesanValidasiBukti());

        $catatan = $request->input('catatan_admin');
        $buktiTransfer = $this->simpanBuktiJikaAda($request, $penarikan);

        DB::transaction(function () use ($penarikan, $catatan, $buktiTransfer) {
            $penarikan->update([
                'status'            => 'selesai',
                'catatan_admin'     => $catatan,
                'bukti_transfer'    => $buktiTransfer,
                'dikonfirmasi_pada' => now(),
            ]);
        });

        return back()->with('sukses', "Pencairan Rp " . number_format($penarikan->nominal, 0, ',', '.') .
            " untuk {$penarikan->umkm->nama_usaha} berhasil dikonfirmasi.");
    }

    /**
     * POST /admin/penarikan/{id}/bukti — unggah atau ganti bukti transfer untuk request selesai
     */
    public function uploadBukti(Request $request, PenarikanSaldo $penarikan)
    {
        if ($penarikan->status !== 'selesai') {
            return back()->with('error', 'Bukti susulan hanya bisa diunggah untuk pencairan yang sudah selesai.');
        }

        $request->validate([
            'bukti_transfer' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], array_merge($this->pesanValidasiBukti(), [
            'bukti_transfer.required' => 'Pilih file gambar bukti transfer terlebih dahulu.',
        ]));

        $buktiTransfer = $this->simpanBuktiJikaAda($request, $penarikan);
        $penarikan->update(['bukti_transfer' => $buktiTransfer]);

        return back()->with('sukses', "Bukti transfer untuk {$penarikan->umkm->nama_usaha} berhasil disimpan.");
    }

    private function pesanValidasiBukti(): array
    {
        return [
            'bukti_transfer.image' => 'Bukti transfer harus berupa file gambar.',
            'bukti_transfer.mimes' => 'Format bukti transfer harus JPG, PNG, atau WEBP.',
            'bukti_transfer.max'   => 'Ukuran bukti transfer maksimal 5 MB.',
        ];
    }

    private function simpanBuktiJikaAda(Request $request, PenarikanSaldo $penarikan): ?string
    {
        if (!$request->hasFile('bukti_transfer')) {
            return $penarikan->bukti_transfer;
        }

        UploadFoto::hapus($penarikan->bukti_transfer, 'bukti_transfer');
        return UploadFoto::simpan($request, 'bukti_transfer', 'bukti_transfer', 'bukti');
    }

    /**
     * POST /admin/penarikan/{id}/tolak — admin menolak request
     */
    public function tolak(Request $request, PenarikanSaldo $penarikan)
    {
        if ($penarikan->status !== 'menunggu') {
            return back()->with('error', 'Hanya request berstatus "Menunggu" yang bisa ditolak.');
        }

        $request->validate([
            'catatan_admin' => 'required|string|max:255',
        ], [
            'catatan_admin.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $penarikan->update([
            'status'        => 'ditolak',
            'catatan_admin' => $request->input('catatan_admin'),
        ]);

        return back()->with('sukses', "Request penarikan dari {$penarikan->umkm->nama_usaha} ditolak.");
    }

    /**
     * POST /admin/penarikan/{id}/proses — admin tandai sedang diproses
     */
    public function proses(PenarikanSaldo $penarikan)
    {
        if ($penarikan->status !== 'menunggu') {
            return back()->with('error', 'Hanya request berstatus "Menunggu" yang bisa diubah ke diproses.');
        }

        $penarikan->update(['status' => 'diproses']);

        return back()->with('sukses', "Request ditandai sedang diproses.");
    }
}
