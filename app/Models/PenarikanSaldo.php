<?php

namespace App\Models;

use App\Support\UploadFoto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class PenarikanSaldo extends Model
{
    public const MINIMAL_PENARIKAN = 25000;

    protected $table = 'penarikan_saldo';

    protected $fillable = [
        'id_umkm',
        'nominal',
        'status',
        'catatan_umkm',
        'catatan_admin',
        'bukti_transfer',
        'bank_kode',
        'bank_nama',
        'no_rekening',
        'atas_nama',
        'dikonfirmasi_pada',
    ];

    protected function casts(): array
    {
        return [
            'nominal'          => 'integer',
            'dikonfirmasi_pada'=> 'datetime',
            'created_at'       => 'datetime',
            'updated_at'       => 'datetime',
        ];
    }

    public function umkm(): BelongsTo
    {
        return $this->belongsTo(Umkm::class, 'id_umkm', 'id_umkm');
    }

    /** Label status yang ramah pengguna */
    public function labelStatus(): string
    {
        return match ($this->status) {
            'menunggu'  => 'Menunggu Diproses',
            'diproses'  => 'Sedang Diproses',
            'selesai'   => 'Selesai',
            'ditolak'   => 'Ditolak',
            default     => $this->status,
        };
    }

    public function urlBuktiTransfer(): ?string
    {
        return UploadFoto::url($this->bukti_transfer, 'bukti_transfer');
    }

    public function keFormatJson(): array
    {
        return [
            'id'                 => $this->id,
            'nominal'            => (int) $this->nominal,
            'status'             => $this->status,
            'label_status'       => $this->labelStatus(),
            'catatan_umkm'       => $this->catatan_umkm,
            'catatan_admin'      => $this->catatan_admin,
            'bukti_transfer'     => $this->bukti_transfer,
            'bukti_transfer_url' => $this->urlBuktiTransfer(),
            'bank_kode'          => $this->bank_kode,
            'bank_nama'          => $this->bank_nama,
            'no_rekening'        => $this->no_rekening,
            'atas_nama'          => $this->atas_nama,
            'dikonfirmasi_pada'  => $this->dikonfirmasi_pada?->toIso8601String(),
            'dibuat_pada'        => $this->created_at?->toIso8601String(),
            'diperbarui_pada'    => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Sumber tunggal perhitungan saldo digital UMKM agar Dashboard dan halaman Tarik Saldo selalu identik.
     *
     * @return array{omzet_digital: int, saldo_tersedia: int, sedang_diajukan: int, total_dicairkan: int}
     */
    public static function hitungSaldoUmkm(int $idUmkm, ?int $omzetDigitalSemuaWaktu = null): array
    {
        if ($omzetDigitalSemuaWaktu === null) {
            $idPesananDigital = Pesanan::where('id_umkm', $idUmkm)
                ->where('status_pesanan', 'selesai')
                ->where('metode_pembayaran', '!=', 'cod')
                ->where(function ($query): void {
                    $query->whereIn('payment_status', ['paid', 'settlement', 'capture'])
                        ->orWhereIn('status_pembayaran', ['lunas', 'paid', 'settlement', 'capture']);
                })
                ->where(function ($query): void {
                    $query->whereNull('status_refund')
                        ->orWhere('status_refund', 'none');
                })
                ->whereHas('items')
                ->select('id_pesanan');

            $omzetDigitalSemuaWaktu = (int) DB::table('detail_pesanan')
                ->whereIn('id_pesanan', $idPesananDigital)
                ->sum('subtotal');
        }

        $sedangDiajukan = (int) self::where('id_umkm', $idUmkm)
            ->whereIn('status', ['menunggu', 'diproses'])
            ->sum('nominal');

        $totalDicairkan = (int) self::where('id_umkm', $idUmkm)
            ->where('status', 'selesai')
            ->sum('nominal');

        $saldoTersedia = max(0, $omzetDigitalSemuaWaktu - ($sedangDiajukan + $totalDicairkan));

        return [
            'omzet_digital'   => $omzetDigitalSemuaWaktu,
            'saldo_tersedia'  => $saldoTersedia,
            'sedang_diajukan' => $sedangDiajukan,
            'total_dicairkan' => $totalDicairkan,
        ];
    }
}
