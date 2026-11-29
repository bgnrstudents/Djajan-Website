<?php

namespace App\Models;

use App\Support\UploadFoto;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;use Laravel\Sanctum\HasApiTokens;

class Umkm extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'umkm';
    protected $primaryKey = 'id_umkm';

    protected $fillable = [
        'id_pelanggan', 'nama_usaha', 'spesialis', 'deskripsi_usaha', 'alamat',
        'alasan_penghapusan', 'dihapus_pada',
        'no_telp_usaha', 'email_usaha', 'password', 'foto_profil', 'status_verifikasi',
        'toko_aktif', 'transfer_bank_aktif', 'bank_kode', 'bank_nama', 'no_rekening',
        'atas_nama', 'cod_aktif', 'skema_po', 'pickup_aktif', 'kurir_warga_aktif',
        'biaya_pengantaran', 'tarif_per_km', 'latitude', 'longitude', 'radius_gratis_km', 'jarak_maksimal_km',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'toko_aktif' => 'boolean',
            'transfer_bank_aktif' => 'boolean',
            'cod_aktif' => 'boolean',
            'pickup_aktif' => 'boolean',
            'kurir_warga_aktif' => 'boolean',
            'biaya_pengantaran' => 'integer',
            'tarif_per_km' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_gratis_km' => 'float',
            'jarak_maksimal_km' => 'float',
            'dihapus_pada' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function produk(): HasMany
    {
        return $this->hasMany(Produk::class, 'id_umkm', 'id_umkm');
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'id_umkm', 'id_umkm');
    }

    public function zonaOngkir(): HasMany
    {
        return $this->hasMany(UmkmZonaOngkir::class, 'id_umkm', 'id_umkm');
    }

    public function riwayatVerifikasi(): HasMany
    {
        return $this->hasMany(VerifikasiUmkm::class, 'id_umkm', 'id_umkm')
            ->orderByDesc('tanggal_verifikasi');
    }

    public function ulasan(): HasMany
    {
        return $this->hasMany(UlasanPesanan::class, 'id_umkm', 'id_umkm');
    }

    public function penarikanSaldo(): HasMany
    {
        return $this->hasMany(PenarikanSaldo::class, 'id_umkm', 'id_umkm');
    }

    public function urlFotoProfil(): ?string
    {
        return UploadFoto::url($this->foto_profil, 'profil');
    }

    /**
     * Bentuk JSON persis sama dengan formatUmkm() di format.php (PHP Native lama),
     * supaya Flutter (umkm_models.dart -> UmkmProfile.fromJson) tidak perlu diubah.
     */
    public function keFormatJson(): array
    {
        return [
            'id_umkm'             => (int) $this->id_umkm,
            'nama_usaha'          => $this->nama_usaha,
            'spesialis'           => $this->spesialis ?? '',
            'deskripsi_usaha'     => $this->deskripsi_usaha ?? '',
            'alamat'              => $this->alamat ?? '',
            'no_telp_usaha'       => $this->no_telp_usaha ?? '',
            'email_usaha'         => $this->email_usaha ?? '',
            'foto_profil'         => $this->foto_profil,
            'foto_profil_url'     => UploadFoto::url($this->foto_profil, 'profil'),
            'status_verifikasi'   => $this->status_verifikasi,
            'has_password'        => !empty($this->password) || !empty($this->pelanggan?->password),
            'toko_aktif'          => (bool) $this->toko_aktif,
            'transfer_bank_aktif' => (bool) $this->transfer_bank_aktif,
            'bank_kode'           => $this->bank_kode,
            'bank_nama'           => $this->bank_nama,
            'no_rekening'         => $this->no_rekening,
            'atas_nama'           => $this->atas_nama,
            'cod_aktif'           => (bool) $this->cod_aktif,
            'skema_po'            => $this->skema_po,
            'pickup_aktif'        => (bool) $this->pickup_aktif,
            'kurir_warga_aktif'   => (bool) $this->kurir_warga_aktif,
            'biaya_pengantaran'   => (int) $this->biaya_pengantaran,
            'tarif_per_km'        => (int) ($this->tarif_per_km ?? 0),
            'latitude'            => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude'           => $this->longitude !== null ? (float) $this->longitude : null,
            'radius_gratis_km'    => (float) ($this->radius_gratis_km ?? 0),
            'jarak_maksimal_km'   => $this->jarak_maksimal_km !== null ? (float) $this->jarak_maksimal_km : null,
            'zona_ongkir'         => $this->zonaOngkir
                ->map(fn (UmkmZonaOngkir $zona) => $zona->keFormatJson())
                ->values()
                ->all(),
        ];
    }
}
