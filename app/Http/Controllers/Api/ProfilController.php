<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use App\Support\UploadFoto;
use App\Support\ValidasiUmkm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\UmkmZonaOngkir;

/**
 * Pengganti backend/api/profil_get.php & profil_update.php.
 *
 * PERUBAHAN DIBANDING VERSI LAMA (konsekuensi memakai Sanctum, poin 3 diskusi
 * awal): UMKM yang dibaca/diubah SEKARANG berasal dari token
 * ($request->user()), bukan dari parameter id_umkm yang dikirim polos oleh
 * Flutter. Ini otomatis menutup celah "UMKM A bisa baca/ubah profil UMKM B
 * cuma dengan mengganti angka id_umkm di request".
 */
class ProfilController extends Controller
{
    use ApiResponse;

    public function show(Request $request): JsonResponse
    {
        return $this->sukses('Profil usaha berhasil dimuat.', $request->user()->keFormatJson());
    }

    public function update(Request $request): JsonResponse
    {
        $umkm = $request->user();

        $kolomTeks = [
            'nama_usaha', 'spesialis', 'deskripsi_usaha', 'alamat', 
            'no_telp_usaha',
            'bank_kode', 'bank_nama', 'no_rekening', 'atas_nama', 'skema_po',
        ];
        $kolomAngka   = ['biaya_pengantaran', 'tarif_per_km'];
        $kolomBoolean = ['toko_aktif', 'cod_aktif', 'pickup_aktif', 'kurir_warga_aktif'];
        $umkm->transfer_bank_aktif = false;

        $adaPerubahan = false;

        foreach ($kolomTeks as $k) {
            if ($request->has($k)) {
                $umkm->{$k}   = trim((string) $request->input($k));
                $adaPerubahan = true;
            }
        }
        foreach ($kolomAngka as $k) {
            if ($request->has($k)) {
                $umkm->{$k}   = max(0, (int) $request->input($k));
                $adaPerubahan = true;
            }
        }
        foreach ($kolomBoolean as $k) {
            if ($request->has($k)) {
                $nilai        = $request->input($k);
                $umkm->{$k}   = in_array($nilai, [true, 1, '1', 'true'], true) ? 1 : 0;
                $adaPerubahan = true;
            }

            if ($umkm->kurir_warga_aktif
                && ($umkm->latitude === null || $umkm->longitude === null)) {
                return $this->gagal(
                    'Lokasi UMKM wajib diisi sebelum layanan kurir diaktifkan.',
                    422
                );
            }
        }

        $fotoBaru = UploadFoto::simpan($request, 'foto_profil', 'profil', 'profil');
        if ($fotoBaru !== null) {
            UploadFoto::hapus($umkm->foto_profil, 'profil');
            $umkm->foto_profil = $fotoBaru;
            $adaPerubahan      = true;
        }

        if (!$adaPerubahan) {
            return $this->gagal('Tidak ada data yang dikirim untuk diperbarui.', 400);
        }

        if ($request->has('nama_usaha') && trim((string) $request->input('nama_usaha')) === '') {
            return $this->gagal('Nama usaha tidak boleh kosong.', 400);
        }

        if ($request->has('no_telp_usaha') && trim((string) $request->input('no_telp_usaha')) !== '') {
            $nomorNormal = ValidasiUmkm::normalisasiNomor((string) $request->input('no_telp_usaha'));
            if (! preg_match('/^08[1-9][0-9]{6,12}$/', $nomorNormal)) {
                return $this->gagal('Nomor WhatsApp usaha harus berupa angka valid (contoh: 081234567890).', 400, ['field' => 'no_telp_usaha']);
            }
            $umkm->no_telp_usaha = $nomorNormal;
        }

        // Cek duplikasi identitas hanya saat nama atau nomor berubah.
        $namaBerubah  = $request->has('nama_usaha')
            && ValidasiUmkm::normalisasiNama((string) $umkm->nama_usaha) !== ValidasiUmkm::normalisasiNama((string) $umkm->getOriginal('nama_usaha'));
        $nomorBerubah = $request->has('no_telp_usaha')
            && ValidasiUmkm::normalisasiNomor((string) $umkm->no_telp_usaha) !== ValidasiUmkm::normalisasiNomor((string) $umkm->getOriginal('no_telp_usaha'));

        if ($namaBerubah || $nomorBerubah) {
            $bentrok = ValidasiUmkm::bentrok(
                $namaBerubah ? (string) $umkm->nama_usaha : null,
                $nomorBerubah ? (string) $umkm->no_telp_usaha : null,
                null,
                (int) $umkm->id_umkm
            );
            if ($bentrok) {
                return $this->gagal($bentrok['pesan'], 409, ['field' => $bentrok['field']]);
            }
        }

        $umkm->save();

        return $this->sukses('Pengaturan usaha berhasil disimpan ke database.', $umkm->fresh()->keFormatJson());
    }

    public function simpanOngkir(Request $request): JsonResponse
    {
        $umkm = $request->user();

        $radiusGratis  = max(0, (float) $request->input('radius_gratis_km', 0));
        $jarakMaksimal = max(0, (float) $request->input('jarak_maksimal_km', 0));
        $biayaPengantaran = $request->has('biaya_pengantaran')
            ? max(0, (int) $request->input('biaya_pengantaran'))
            : null;
        $tarifPerKm = $request->has('tarif_per_km')
            ? max(0, (int) $request->input('tarif_per_km'))
            : null;

        if ($request->has('latitude')) {
            $umkm->latitude = $request->input('latitude') !== null
                ? (float) $request->input('latitude')
                : null;
        }
        if ($request->has('longitude')) {
            $umkm->longitude = $request->input('longitude') !== null
                ? (float) $request->input('longitude')
                : null;
        }

        $rawZona = $request->input('zona', '[]');
        $zona = is_array($rawZona) ? $rawZona : json_decode((string) $rawZona, true);
        if (!is_array($zona)) {
            return $this->gagal('Format zona ongkir tidak valid.', 400);
        }
        $batasSebelumnya = $radiusGratis;
        $normalZona = [];
        foreach ($zona as $baris) {
            if (!is_array($baris)) {
                return $this->gagal('Data zona ongkir tidak valid.', 400);
            }
            $min = (float) ($baris['jarak_min'] ?? -1);
            $max = (float) ($baris['jarak_max'] ?? -1);
            $biaya = (int) ($baris['biaya'] ?? -1);
            if ($min < $batasSebelumnya || $max <= $min || $biaya < 0) {
                return $this->gagal('Rentang zona ongkir harus berurutan dan tarif tidak boleh negatif.', 400);
            }
            $normalZona[] = ['jarak_min' => $min, 'jarak_max' => $max, 'biaya' => $biaya];
            $batasSebelumnya = $max;
        }
        if ($normalZona !== [] && abs($batasSebelumnya - $jarakMaksimal) > 0.001) {
            return $this->gagal('Jarak maksimal harus sama dengan akhir zona terakhir.', 400);
        }

        DB::transaction(function () use ($umkm, $radiusGratis, $jarakMaksimal, $normalZona, $biayaPengantaran, $tarifPerKm): void {
            $umkm->radius_gratis_km = $radiusGratis;
            $umkm->jarak_maksimal_km = $jarakMaksimal;
            if ($biayaPengantaran !== null) {
                $umkm->biaya_pengantaran = $biayaPengantaran;
            }
            if ($tarifPerKm !== null) {
                $umkm->tarif_per_km = $tarifPerKm;
            }
            $umkm->save();
            UmkmZonaOngkir::where('id_umkm', $umkm->id_umkm)->delete();
            foreach ($normalZona as $baris) {
                UmkmZonaOngkir::create(['id_umkm' => $umkm->id_umkm] + $baris);
            }
        });

        return $this->sukses('Pengaturan ongkir berhasil disimpan ke database.', $umkm->fresh()->keFormatJson());
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $umkm = $request->user();
        $pelanggan = $umkm->pelanggan;

        $umkmHash = (string) ($umkm->password ?? '');
        $pelangganHash = (string) ($pelanggan->password ?? '');
        $hasExistingPassword = $umkmHash !== '' || $pelangganHash !== '';

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'password_lama' => $hasExistingPassword ? ['required', 'string'] : ['nullable', 'string'],
            'password_baru' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validator->fails()) {
            return $this->gagal($validator->errors()->first(), 400);
        }

        if ($hasExistingPassword) {
            $lama = (string) $request->input('password_lama', '');
            $isLegacySha256 = strlen($umkmHash) === 64
                && ctype_xdigit($umkmHash)
                && hash_equals($umkmHash, hash('sha256', $lama));
            $validUmkm = $isLegacySha256 || ($umkmHash !== '' && Hash::check($lama, $umkmHash));
            $validPelanggan = $pelangganHash !== '' && Hash::check($lama, $pelangganHash);

            if (! $validUmkm && ! $validPelanggan) {
                return $this->gagal('Kata sandi lama tidak sesuai.', 400);
            }
        }

        $newHash = Hash::make((string) $request->input('password_baru'));
        $umkm->update(['password' => $newHash]);
        if ($pelanggan) {
            $pelanggan->update(['password' => $newHash]);
        }

        return $this->sukses('Kata sandi berhasil diperbarui.');
    }
}
