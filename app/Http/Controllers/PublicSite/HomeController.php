<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use App\Models\Umkm;

class HomeController extends Controller
{
    public function index()
    {
        // Tampilkan UMKM terverifikasi yang aktif; unggulan ditentukan dari jumlah produk.
        $umkms = Umkm::where('status_verifikasi', 'terverifikasi')
            ->where('toko_aktif', true)
            ->withCount('produk')
            ->latest('created_at')
            ->get();

        $featuredUmkm = $umkms->sortByDesc('produk_count')->first();

        $products = Produk::where('status_ketersediaan', true)
            ->whereHas('umkm', function ($query) {
                $query->where('status_verifikasi', 'terverifikasi')
                    ->where('toko_aktif', true);
            })
            ->with(['umkm', 'kategoriMaster'])
            ->latest()
            ->get();

        $totalUmkm = $umkms->count();

        $totalProducts = $products->count();

        $totalCategories = $products
            ->pluck('kategori')
            ->filter()
            ->unique()
            ->count();

        return view('public.home', compact(
            'umkms',
            'featuredUmkm',
            'products',
            'totalUmkm',
            'totalProducts',
            'totalCategories'
        ));
    }
}
