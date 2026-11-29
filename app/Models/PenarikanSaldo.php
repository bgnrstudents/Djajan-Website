<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenarikanSaldo extends Model
{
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

    public function keFormatJson(): array
    {
        return [
            'id'                => $this->id,
            'nominal'           => (int) $this->nominal,
            'status'            => $this->status,
            'label_status'      => $this->labelStatus(),
            'catatan_umkm'      => $this->catatan_umkm,
            'catatan_admin'     => $this->catatan_admin,
            'bank_kode'         => $this->bank_kode,
            'bank_nama'         => $this->bank_nama,
            'no_rekening'       => $this->no_rekening,
            'atas_nama'         => $this->atas_nama,
            'dikonfirmasi_pada' => $this->dikonfirmasi_pada?->toIso8601String(),
            'dibuat_pada'       => $this->created_at?->toIso8601String(),
            'diperbarui_pada'   => $this->updated_at?->toIso8601String(),
        ];
    }
}
