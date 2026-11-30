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
        ], [
            'bukti_transfer.image' => 'Bukti transfer harus berupa file gambar.',
            'bukti_transfer.mimes' => 'Format bukti transfer harus JPG, PNG, atau WEBP.',
            'bukti_transfer.max'   => 'Ukuran bukti transfer maksimal 5 MB.',
        ]);

        $catatan = $request->input('catatan_admin');
        $buktiTransfer = $penarikan->bukti_transfer;

        if ($request->hasFile('bukti_transfer')) {
            UploadFoto::hapus($penarikan->bukti_transfer, 'bukti_transfer');
            $buktiTransfer = UploadFoto::simpan($request, 'bukti_transfer', 'bukti_transfer', 'bukti');
        }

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
