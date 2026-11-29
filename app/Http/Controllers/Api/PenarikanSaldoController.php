<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PenarikanSaldo;
use App\Models\Umkm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenarikanSaldoController extends Controller
{
    /**
     * GET /penarikan/riwayat
     * Daftar riwayat penarikan milik UMKM yang login.
     */
    public function riwayat(Request $request): JsonResponse
    {
        $umkm = $request->user();
        $idUmkm = $umkm->id_umkm;

        $riwayat = PenarikanSaldo::where('id_umkm', $idUmkm)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn ($p) => $p->keFormatJson());

        // Hitung saldo menunggu (sedang diajukan)
        $sedangDiajukan = PenarikanSaldo::where('id_umkm', $idUmkm)
            ->whereIn('status', ['menunggu', 'diproses'])
            ->sum('nominal');

        return response()->json([
            'sukses' => true,
            'data' => [
                'riwayat'          => $riwayat,
                'sedang_diajukan'  => (int) $sedangDiajukan,
            ],
        ]);
    }

    /**
     * POST /penarikan/ajukan
     * UMKM mengajukan permintaan tarik saldo.
     */
    public function ajukan(Request $request): JsonResponse
    {
        $umkm = $request->user();
        $idUmkm = $umkm->id_umkm;

        // Validasi input
        $nominal = (int) $request->input('nominal', 0);
        if ($nominal < 10000) {
            return response()->json([
                'sukses' => false,
                'pesan'  => 'Nominal minimal penarikan adalah Rp 10.000',
            ], 422);
        }

        // Cek rekening sudah diisi
        if (empty($umkm->no_rekening) || empty($umkm->bank_nama)) {
            return response()->json([
                'sukses' => false,
                'pesan'  => 'Lengkapi data rekening bank di Pengaturan terlebih dahulu.',
            ], 422);
        }

        // Cek apakah ada request yang masih menunggu/diproses
        $masihAda = PenarikanSaldo::where('id_umkm', $idUmkm)
            ->whereIn('status', ['menunggu', 'diproses'])
            ->exists();
        if ($masihAda) {
            return response()->json([
                'sukses' => false,
                'pesan'  => 'Masih ada permintaan penarikan yang belum selesai diproses.',
            ], 422);
        }

        // Hitung saldo tersedia (omzet digital selesai - yang sudah dicairkan)
        $saldoTersedia = $this->hitungSaldoTersedia($idUmkm);
        if ($nominal > $saldoTersedia) {
            return response()->json([
                'sukses' => false,
                'pesan'  => 'Nominal melebihi saldo yang tersedia (Rp ' . number_format($saldoTersedia, 0, ',', '.') . ').',
            ], 422);
        }

        // Simpan request penarikan
        $penarikan = DB::transaction(function () use ($umkm, $idUmkm, $nominal, $request) {
            return PenarikanSaldo::create([
                'id_umkm'       => $idUmkm,
                'nominal'       => $nominal,
                'status'        => 'menunggu',
                'catatan_umkm'  => $request->input('catatan'),
                // Snapshot rekening saat ini
                'bank_kode'     => $umkm->bank_kode,
                'bank_nama'     => $umkm->bank_nama,
                'no_rekening'   => $umkm->no_rekening,
                'atas_nama'     => $umkm->atas_nama,
            ]);
        });

        return response()->json([
            'sukses' => true,
            'pesan'  => 'Permintaan penarikan berhasil diajukan. Admin akan memproses dalam 1-2 hari kerja.',
            'data'   => $penarikan->keFormatJson(),
        ], 201);
    }

    /**
     * GET /penarikan/saldo
     * Saldo tersedia untuk ditarik.
     */
    public function saldo(Request $request): JsonResponse
    {
        $umkm = $request->user();
        $idUmkm = $umkm->id_umkm;

        $saldoTersedia   = $this->hitungSaldoTersedia($idUmkm);
        $sedangDiajukan  = (int) PenarikanSaldo::where('id_umkm', $idUmkm)
            ->whereIn('status', ['menunggu', 'diproses'])
            ->sum('nominal');
        $totalDicairkan  = (int) PenarikanSaldo::where('id_umkm', $idUmkm)
            ->where('status', 'selesai')
            ->sum('nominal');
        $rekeningLengkap = !empty($umkm->no_rekening) && !empty($umkm->bank_nama);

        return response()->json([
            'sukses' => true,
            'data' => [
                'saldo_tersedia'    => $saldoTersedia,
                'sedang_diajukan'   => $sedangDiajukan,
                'total_dicairkan'   => $totalDicairkan,
                'rekening_lengkap'  => $rekeningLengkap,
                'bank_nama'         => $umkm->bank_nama,
                'no_rekening'       => $umkm->no_rekening,
                'atas_nama'         => $umkm->atas_nama,
            ],
        ]);
    }

    /**
     * Hitung saldo yang bisa ditarik:
     * omzet digital selesai - total yang sudah selesai dicairkan - yang sedang diproses
     */
    private function hitungSaldoTersedia(int $idUmkm): int
    {
        // Omzet digital dari pesanan selesai
        $pesananSelesaiDigital = DB::table('pesanan')
            ->where('id_umkm', $idUmkm)
            ->where('status_pesanan', 'selesai')
            ->where('metode_pembayaran', '!=', 'cod')
            ->select('id_pesanan');

        $omzetDigital = (int) DB::table('detail_pesanan')
            ->whereIn('id_pesanan', $pesananSelesaiDigital)
            ->sum('subtotal');

        // Total yang sudah/sedang dicairkan
        $totalDicairkan = (int) PenarikanSaldo::where('id_umkm', $idUmkm)
            ->whereIn('status', ['menunggu', 'diproses', 'selesai'])
            ->sum('nominal');

        return max(0, $omzetDigital - $totalDicairkan);
    }
}
