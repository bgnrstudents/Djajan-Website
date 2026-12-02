@extends('layouts.public')

@section('title', 'Home - Djajan')

@section('content')

<style>

    .slide-bg {
        will-change: transform, opacity;
    }

    .img-zoom {
        transition: transform .6s cubic-bezier(.25, .46, .45, .94);
    }

    .group:hover .img-zoom {
        transform: scale(1.04);
    }

    @media (max-width: 1023px) {

        /* Hero: Keep original hero sizing */
        #home {
            min-height: 640px;
            height: auto;
        }

        /* Section: Consistent spacing */
        section {
            padding-top: 3rem;
            padding-bottom: 3rem;
        }

        /* Cards: Ensure consistent layout in "Mengapa Djajan" */
        .grid.grid-cols-3 {
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem;
        }

        /* Featured product stack */
        .md\:col-span-2,
        .lg\:col-span-2 {
            grid-column: auto;
        }

        /* Card overlap: reset absolute positioning for mobile */
        .lg\:absolute,
        .lg\:-bottom-10,
        .lg\:right-10,
        .lg\:w-\[380px\] {
            position: static;
            width: 100%;
            margin-top: 1.5rem;
        }

        /* CTA: keep original scaling */
        #cta .font-display {
            font-size: 1.875rem;
            line-height: 1.25;
        }
    }

    #detail-modal .dm-card {
        margin: 1rem;
        max-height: calc(100vh - 2rem);
    }

    #detail-modal .dm-body {
        padding: 1rem;
        font-size: 0.875rem;
    }

    #detail-modal .dm-title {
        font-size: 1.5rem;
    }

    @media (min-width: 768px) {
        #detail-modal .dm-body {
            padding: 2rem;
        }

        #detail-modal .dm-title {
            font-size: 2rem;
        }
    }

    :root {
        --ease: cubic-bezier(.22, 1, .36, 1);
    }

    /* Sembunyiin dulu biar nggak kedip sebelum GSAP jalan.
       Class .gsap-on ditambah lewat <script> di <head> layout. */
    .gsap-on .rv {
        opacity: 0;
    }

    /* Dipakai filter kategori: row yang baru muncul tetap kelihatan
       walau belum pernah kena ScrollTrigger */
    .gsap-on .rv.is-in {
        opacity: 1;
    }

    .gsap-on .mask>span {
        visibility: hidden;
    }

    /* Judul reveal per baris */
    .mask {
        display: block;
        overflow: hidden;
        padding-bottom: .1em;
    }

    .mask>span {
        display: block;
    }

    /* Kata raksasa outline di background */
    .bgword {
        position: absolute;
        top: 1rem;
        left: -2rem;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-weight: 800;
        line-height: .8;
        letter-spacing: -.05em;
        font-size: clamp(6rem, 19vw, 17rem);
        color: transparent;
        -webkit-text-stroke: 1.5px rgba(15, 98, 63, .09);
        white-space: nowrap;
        pointer-events: none;
        user-select: none;
        will-change: transform;
    }

    /* Parallax layer: lebih tinggi dari wadahnya supaya tidak ada celah */
    .plx {
        position: absolute;
        left: 0;
        right: 0;
        top: -8%;
        height: 116%;
        will-change: transform;
    }

    .plx img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 1.1s var(--ease);
    }

    /* Link teks dengan garis bawah animasi */
    .link-line {
        position: relative;
        padding-bottom: 4px;
    }

    .link-line::after {
        content: '';
        position: absolute;
        left: 0;
        bottom: 0;
        height: 1.5px;
        width: 100%;
        background: currentColor;
        transform-origin: right;
        transform: scaleX(.35);
        transition: transform .6s var(--ease);
    }

    .link-line:hover::after {
        transform-origin: left;
        transform: scaleX(1);
    }

    /* Filter chip */
    #product-filters {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem;
    }

    .fchip {
        flex: none;
        white-space: nowrap;
        border: 1px solid #DDE3DF;
        border-radius: 999px;
        background: #fff;
        padding: .5rem 1rem;
        font-size: .8125rem;
        font-weight: 600;
        color: #374151;
        transition: all .4s var(--ease);
    }

    .fchip:hover {
        border-color: #0F623F;
        color: #0F623F;
    }

    .fchip.is-active {
        background: #0F623F;
        border-color: #0F623F;
        color: #fff;
    }

    .plist {
        list-style: none;
        margin: 0;
        padding: 0;
        counter-reset: prow;
        border-top: 1px solid #DDE3DF;
    }

    .prow {
        position: relative;
        isolation: isolate;
        overflow: hidden;
        counter-increment: prow;
        display: grid;
        grid-template-columns: 76px 1fr;
        column-gap: 1rem;
        align-items: center;
        padding: 1rem .25rem;
        border-bottom: 1px solid #DDE3DF;
    }

    .prow[hidden] {
        display: none !important;
    }

    .prow.filter-in {
        animation: rowIn .6s var(--ease) var(--d, 0ms) backwards;
    }

    @keyframes rowIn {
        from {
            opacity: 0;
            transform: translateY(16px);
        }

        to {
            opacity: 1;
            transform: none;
        }
    }

    /* area klik seluruh baris */
    .prow-hit {
        position: absolute;
        inset: 0;
        z-index: 3;
        border: 0;
        background: none;
        cursor: pointer;
    }

    .prow-hit:focus-visible {
        outline: 2px solid #0F623F;
        outline-offset: -2px;
        border-radius: .5rem;
    }

    /* sapuan background */
    .prow::before {
        content: '';
        position: absolute;
        inset: 0;
        z-index: -1;
        background: #F1F7F3;
        transform: scaleX(0);
        transform-origin: left;
        transition: transform .7s var(--ease);
    }

    .prow-num {
        display: none;
    }

    .prow-cat {
        display: none;
    }

    .prow-thumb {
        grid-row: 1 / span 2;
        width: 76px;
        height: 76px;
        overflow: hidden;
        border-radius: .75rem;
        background: #E7EFEA;
    }

    .prow-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .prow-main {
        grid-column: 2;
        transition: transform .7s var(--ease);
        min-width: 0;
    }

    .prow-title {
        font-size: 1rem;
        font-weight: 700;
        line-height: 1.3;
        color: #111827;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .prow-meta {
        margin-top: .2rem;
        font-size: .75rem;
        color: #6B7280;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .prow-price {
        grid-column: 2;
        margin-top: .4rem;
        font-size: .9375rem;
        font-weight: 700;
        color: #0F623F;
    }

    /* Desktop */
    @media (min-width: 1024px) {
        .prow {
            grid-template-columns: 3.25rem minmax(0, 1fr) 8.5rem auto;
            padding: 1.6rem 1rem;
        }

        .prow-thumb {
            display: none;
        }

        .prow-num {
            display: block;
            font-size: .8125rem;
            font-weight: 600;
            letter-spacing: .06em;
            color: #9CA3AF;
            transition: color .4s ease;
        }

        .prow-num::before {
            content: counter(prow, decimal-leading-zero);
        }

        .prow-main {
            grid-column: auto;
        }

        .prow-title {
            font-size: 1.375rem;
            -webkit-line-clamp: 1;
        }

        .prow-meta {
            margin-top: .3rem;
            font-size: .8125rem;
        }

        .prow-cat-m {
            display: none;
        }

        .prow-cat {
            display: block;
            font-size: .8125rem;
            color: #6B7280;
        }

        .prow-price {
            grid-column: auto;
            margin: 0;
            font-size: 1.125rem;
            text-align: right;
        }

        .prow.is-current::before {
            transform: scaleX(1);
        }

        .prow.is-current .prow-num {
            color: #0F623F;
        }

        .prow.is-current .prow-main {
            transform: translateX(10px);
        }
    }

    /* Panel pratinjau */
    .pview-sticky {
        position: sticky;
        top: 7rem;
    }

    .pview-frame {
        position: relative;
        overflow: hidden;
        aspect-ratio: 4 / 5;
        border-radius: 1.5rem;
        background: #E7EFEA;
    }

    .pview-slide {
        position: absolute;
        inset: 0;
        z-index: 1;
        clip-path: inset(100% 0 0 0);
    }

    .pview-slide.is-prev {
        z-index: 2;
        clip-path: inset(0);
    }

    .pview-slide.is-active {
        z-index: 3;
        clip-path: inset(0);
        transition: clip-path .9s var(--ease);
    }

    .pview-slide img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transform: scale(1.18);
        transition: transform 1.5s var(--ease);
    }

    .pview-slide.is-active img,
    .pview-slide.is-prev img {
        transform: scale(1);
    }

    .pview-chip {
        position: absolute;
        top: 1rem;
        left: 1rem;
        z-index: 5;
        padding: .4rem .85rem;
        border-radius: 999px;
        font-size: .75rem;
        font-weight: 600;
        color: #0F623F;
        background: rgba(255, 255, 255, .94);
    }

    /* Mobile */
    @media (max-width: 767px) {
        .bgword {
            display: none;
        }

        /* Filter jadi satu baris yang bisa digeser */
        #product-filters {
            flex-wrap: nowrap;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-left: -1.25rem;
            margin-right: -1.25rem;
            padding: 0 1.25rem 4px;
            scrollbar-width: none;
        }

        #product-filters::-webkit-scrollbar {
            display: none;
        }
    }

    @media (max-width: 399px) {
        .pcard-more {
            display: none;
        }
    }

    /* Kartu UMKM
       Hover pakai `translate` (bukan `transform`) supaya nggak bentrok
       sama transform yang dipasang GSAP. */
    .ucard {
        position: relative;
        overflow: hidden;
        border-radius: 1.5rem;
        background: #fff;
        border: 1px solid #EEF0F2;
        transition: translate .6s var(--ease), box-shadow .6s var(--ease), border-color .4s ease;
    }

    .ucard:hover {
        translate: 0 -6px;
        border-color: rgba(15, 98, 63, .35);
        box-shadow: 0 30px 50px -28px rgba(15, 98, 63, .35);
    }

    .ucard::before {
        content: '';
        position: absolute;
        inset: 0;
        z-index: 1;
        pointer-events: none;
        background: radial-gradient(380px circle at var(--mx, 50%) var(--my, 50%), rgba(15, 98, 63, .09), transparent 45%);
        opacity: 0;
        transition: opacity .4s ease;
    }

    .ucard:hover::before {
        opacity: 1;
    }

    .ucard:hover .plx img {
        transform: scale(1.07);
    }

    .ucard-body {
        position: relative;
        z-index: 2;
    }

    .ucard-arrow {
        display: flex;
        height: 2.5rem;
        width: 2.5rem;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        border: 1px solid #E5E7EB;
        color: #111827;
        transition: all .5s var(--ease);
    }

    .ucard:hover .ucard-arrow {
        background: #0F623F;
        border-color: #0F623F;
        color: #fff;
        transform: rotate(-45deg);
    }

    /* Phone mockup showcase (#tentang) */
    .dj-phone-stage {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .dj-phone-wrap {
        position: relative;
        width: 248px;
        max-width: 100%;
    }

    @media (min-width: 640px) {
        .dj-phone-wrap {
            width: 272px;
        }
    }

    .dj-phone-frame {
        position: relative;
        aspect-ratio: 9 / 19.2;
        border-radius: 36px;
        padding: 9px;
        background: linear-gradient(145deg, #134730 0%, #0A2E1E 100%);
        box-shadow:
            0 28px 60px -18px rgba(10, 46, 30, 0.34),
            0 10px 24px -10px rgba(17, 24, 39, 0.16),
            inset 0 0 0 1px rgba(255, 255, 255, 0.14);
        transition: transform 0.5s var(--ease);
    }

    @media (min-width: 1024px) {
        .dj-phone-frame {
            transform: rotate(-1.5deg);
        }

        .dj-phone-wrap:hover .dj-phone-frame {
            transform: rotate(0deg) translateY(-4px);
        }
    }

    .dj-phone-screen {
        position: relative;
        width: 100%;
        height: 100%;
        border-radius: 28px;
        overflow: hidden;
        background: #F8FAF8;
    }

    .dj-phone-notch {
        position: absolute;
        top: 10px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 15;
        width: 64px;
        height: 16px;
        border-radius: 999px;
        background: #0B2519;
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.08);
        pointer-events: none;
    }

    .dj-screen-slide {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: top center;
        opacity: 0;
        transform: scale(0.985);
        transition: opacity 0.35s var(--ease), transform 0.45s var(--ease);
        pointer-events: none;
    }

    .dj-screen-slide.is-active {
        opacity: 1;
        transform: scale(1);
        z-index: 2;
    }

    .dj-callout {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        border-radius: 999px;
        border: 1px solid #E5ECE7;
        background: rgba(255, 255, 255, 0.96);
        padding: 0.5rem 0.875rem;
        font-size: 0.75rem;
        font-weight: 600;
        color: #1F2937;
        box-shadow: 0 12px 28px -8px rgba(15, 98, 63, 0.16);
        backdrop-filter: blur(8px);
        white-space: nowrap;
        z-index: 20;
    }

    @media (min-width: 640px) {
        .dj-callout-top {
            position: absolute;
            top: 24%;
            left: -4.25rem;
        }

        .dj-callout-bottom {
            position: absolute;
            bottom: 18%;
            right: -3.75rem;
        }
    }

    .dj-screen-tab {
        border: 1px solid #E2E8E4;
        background: #FFFFFF;
        color: #4B5563;
        border-radius: 999px;
        padding: 0.425rem 0.95rem;
        font-size: 0.8125rem;
        font-weight: 600;
        transition: all 0.25s var(--ease);
        cursor: pointer;
    }

    .dj-screen-tab:hover {
        border-color: #0F623F;
        color: #0F623F;
    }

    .dj-screen-tab.is-active {
        background: #0F623F;
        border-color: #0F623F;
        color: #FFFFFF;
        box-shadow: 0 8px 18px -6px rgba(15, 98, 63, 0.45);
    }

    /* Fallback reduced motion: pastikan semua konten tetap kelihatan */
    @media (prefers-reduced-motion: reduce) {

        .gsap-on .rv {
            opacity: 1;
        }

        .gsap-on .mask>span {
            visibility: visible;
        }

        .prow.filter-in {
            animation: none;
        }
    }
</style>



<section id="home" class="relative h-screen min-h-[640px] w-full flex items-center overflow-hidden bg-gray-900 isolate">


    <div id="slide-bg-0" class="slide-bg active absolute inset-0 bg-cover bg-center opacity-100"
        style="background-image:url('https://images.unsplash.com/photo-1558005530-a7958896ec60?q=80&w=871&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=NHwxMjA3fDA%3D')"></div>


    <div id="slide-bg-1" class="slide-bg absolute inset-0 bg-cover bg-center opacity-0"
        style="background-image:url('https://images.unsplash.com/photo-1609773036433-e941b471a6b7?q=80&w=870&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=NHwxMjA3fDA%3D')"></div>


    <div id="slide-bg-2" class="slide-bg absolute inset-0 bg-cover bg-center opacity-0"
        style="background-image:url('https://images.unsplash.com/photo-1597129778410-0e4932adbd77?q=80&w=870&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=NHwxMjA3fDA%3D')"></div>


    <div id="slide-bg-3" class="slide-bg absolute inset-0 bg-cover bg-center opacity-0"
        style="background-image:url('https://plus.unsplash.com/premium_photo-1752140697548-999dfafe5b2b?q=80&w=871&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=NHwxMjA3fDA%3D')"></div>


    <div id="slide-bg-4" class="slide-bg absolute inset-0 bg-cover bg-center opacity-0"
        style="background-image:url('https://images.unsplash.com/photo-1696572777898-765c7f33a4d5?q=80&w=1031&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=NHwxMjA3fDA%3D')"></div>

    <div class="absolute inset-0 bg-gradient-to-r from-black/85 via-black/60 to-black/10"></div>
    <div class="absolute inset-x-0 bottom-0 h-40 bg-gradient-to-t from-black/50 to-transparent"></div>
    <div class="relative z-10 mx-auto flex h-full w-full max-w-7xl flex-col justify-center px-6 pb-20 pt-24 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">

            <h1 class="font-hero text-4xl font-semibold leading-[1.15] tracking-[-0.03em] text-white md:text-5xl lg:text-6xl">
                Kenali dan dukung<br>
                <span>UMKM lokal</span><br>
                bersama <span class="font-wordmark italic text-[#4CAF50] font-extrabold">Djajan.</span>
            </h1>

            <p class="mx-auto mt-5 max-w-lg text-base leading-relaxed text-white/75 md:text-lg">
                Temukan berbagai usaha dan produk lokal dari Desa Kreyongan Atas dalam satu platform. Kenali produknya, dukung usahanya, dan ikut menggerakkan ekonomi lokal.
            </p>

            <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a href="#produk" class="group inline-flex items-center gap-2 rounded-full bg-white px-5 py-2.5 text-sm font-medium text-[#022c22] shadow-md transition-all duration-300 hover:bg-emerald-50">
                    Lihat Produk
                    <svg class="h-3.5 w-3.5 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                    </svg>
                </a>
                <a href="#umkm" class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-5 py-2.5 text-sm font-medium text-white backdrop-blur-md transition-all duration-300 hover:bg-white/15">
                    Jelajahi UMKM
                </a>
            </div>

        </div>
    </div>

</section>



@php
    $appScreens = [
        [
            'key' => 'beranda',
            'label' => 'Beranda',
            'image' => asset('img/beranda.jpeg'),
            'alt' => 'Tampilan Beranda aplikasi Djajan',
        ],
        [
            'key' => 'menu',
            'label' => 'Menu',
            'image' => asset('img/menu.jpeg'),
            'alt' => 'Tampilan Menu UMKM di aplikasi Djajan',
        ],
        [
            'key' => 'pesanan',
            'label' => 'Pesanan',
            'image' => asset('img/pesanan.jpeg'),
            'alt' => 'Tampilan Pesanan Saya di aplikasi Djajan',
        ],
        [
            'key' => 'pelacakan',
            'label' => 'Pelacakan',
            'image' => asset('img/pelacakan.jpeg'),
            'alt' => 'Tampilan Pelacakan Status Pesanan di aplikasi Djajan',
        ],
    ];
    $defaultAppScreen = 'pesanan';

    $chatPainPoints = [
        'Menu dan harga ditanyakan satu per satu',
        'Jumlah dan jadwal harus dikonfirmasi berulang',
        'Catatan pesanan tercecer di antara obrolan',
    ];

    $djajanBenefits = [
        'Semua menu, harga, dan UMKM terlihat dalam satu tempat',
        'Jumlah dan total langsung terhitung, tanpa salah catat',
        'Pilih ambil sendiri atau diantar, lalu pantau statusnya',
    ];

    $orderSteps = [
        [
            'number' => '01',
            'title' => 'Pilih menu',
            'description' => 'Jelajahi menu dari berbagai UMKM Desa Kreyongan Atas, lengkap dengan foto dan harga.',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />',
        ],
        [
            'number' => '02',
            'title' => 'Tentukan jumlah',
            'description' => 'Isi jumlah sesuai kebutuhan acara. Menu Pre-Order mencantumkan minimal pesanan dan waktu pengerjaan.',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />',
        ],
        [
            'number' => '03',
            'title' => 'Ambil atau antar',
            'description' => 'Pilih ambil sendiri atau pengantaran, sesuai opsi yang disediakan masing-masing UMKM.',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />',
        ],
        [
            'number' => '04',
            'title' => 'Bayar dan pantau',
            'description' => 'Selesaikan pembayaran lewat metode yang tersedia, lalu pantau status pesanan dari aplikasi.',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />',
        ],
    ];

    $eventUseCases = ['Arisan', 'Rapat & kantor', 'Pengajian', 'Acara keluarga', 'Syukuran'];
@endphp

<section id="tentang" class="relative overflow-hidden bg-gradient-to-b from-white via-white to-[#F7FAF8] px-6 py-20 lg:px-8 lg:py-28">
    <div class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-[#0F623F]/[0.07] blur-3xl"></div>

    <div class="relative mx-auto max-w-7xl">
        {{-- Blok 1: App Showcase --}}
        <div class="grid items-center gap-12 lg:grid-cols-12 lg:gap-14">
            <div class="lg:col-span-6 rv">
                <div class="mb-5 inline-flex items-center gap-2 rounded-full border border-[#DCE8E0] bg-[#F3F8F5] px-3.5 py-1.5 text-xs font-medium text-[#374151]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#0F623F]"></span>
                    UMKM Desa Kreyongan Atas, Jember
                </div>

                <h2 class="font-display text-3xl font-bold leading-[1.12] tracking-tight text-[#111827] sm:text-4xl lg:text-[2.75rem]">
                    Pesan makanan<br>
                    untuk acara, <span class="text-[#0F623F]">tanpa<br class="hidden sm:inline"> chat berulang-ulang.</span>
                </h2>

                <p class="mt-5 max-w-lg text-base leading-relaxed text-[#6B7280]">
                    Arisan, rapat, pengajian, atau acara keluarga: pilih menu dari UMKM desa, tentukan jumlahnya, lalu pesan lewat Djajan. Bisa diambil sendiri atau diantar.
                </p>

                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="#produk" class="group inline-flex items-center gap-2.5 rounded-full bg-[#0F623F] px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-[#0F623F]/20 transition-all duration-300 hover:bg-[#0A4A2F]">
                        Lihat Menu
                        <svg class="h-4 w-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                        </svg>
                    </a>
                    <a href="#cara-pesan" class="inline-flex items-center justify-center rounded-full border border-[#D5DDD8] bg-white px-6 py-3 text-sm font-semibold text-[#111827] transition-colors hover:border-[#0F623F] hover:text-[#0F623F]">
                        Lihat Cara Pesan
                    </a>
                </div>

                <div class="mt-9 flex items-center gap-10 border-t border-gray-200/80 pt-6">
                    <div>
                        <p class="font-display text-2xl font-bold text-[#111827]" data-count="{{ $totalUmkm }}">{{ $totalUmkm }}</p>
                        <p class="text-xs font-medium text-[#6B7280]">UMKM mitra</p>
                    </div>
                    <div>
                        <p class="font-display text-2xl font-bold text-[#111827]" data-count="{{ $totalProducts }}">{{ $totalProducts }}</p>
                        <p class="text-xs font-medium text-[#6B7280]">menu tersedia</p>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-6 rv">
                <div class="dj-phone-stage">
                    <div class="dj-phone-wrap">
                        <div class="dj-phone-frame">
                            <div class="dj-phone-notch" aria-hidden="true"></div>
                            <div class="dj-phone-screen" id="dj-app-screen">
                                @foreach($appScreens as $screen)
                                    <img
                                        src="{{ $screen['image'] }}"
                                        alt="{{ $screen['alt'] }}"
                                        data-screen-img="{{ $screen['key'] }}"
                                        class="dj-screen-slide {{ $screen['key'] === $defaultAppScreen ? 'is-active' : '' }}"
                                        loading="lazy">
                                @endforeach
                            </div>
                        </div>

                        <div class="dj-callout dj-callout-top hidden sm:inline-flex" aria-hidden="true">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#EAF5EE] text-[#0F623F]">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                </svg>
                            </span>
                            Jumlah banyak, sekali pesan
                        </div>

                        <div class="dj-callout dj-callout-bottom hidden sm:inline-flex" aria-hidden="true">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#EAF5EE] text-[#0F623F]">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                                </svg>
                            </span>
                            Ambil sendiri atau diantar
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap justify-center gap-2 sm:hidden">
                        <span class="dj-callout">Jumlah banyak, sekali pesan</span>
                        <span class="dj-callout">Ambil sendiri atau diantar</span>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center justify-center gap-2" role="tablist" aria-label="Pratinjau layar aplikasi Djajan">
                        @foreach($appScreens as $screen)
                            <button
                                type="button"
                                role="tab"
                                aria-selected="{{ $screen['key'] === $defaultAppScreen ? 'true' : 'false' }}"
                                data-screen-tab="{{ $screen['key'] }}"
                                class="dj-screen-tab {{ $screen['key'] === $defaultAppScreen ? 'is-active' : '' }}">
                                {{ $screen['label'] }}
                            </button>
                        @endforeach
                    </div>
                    <p class="mt-2.5 text-center text-xs text-[#6B7280]">Tampilan asli aplikasi Djajan</p>
                </div>
            </div>
        </div>

        {{-- Blok 2: Perbandingan Chat Biasa vs Djajan --}}
        <div class="mt-24 border-t border-gray-200/80 pt-16 lg:mt-28 lg:pt-20">
            <div class="max-w-2xl rv">
                <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#0F623F]">Mengapa Djajan</span>
                <h3 class="mt-2.5 font-display text-3xl font-bold leading-[1.14] tracking-tight text-[#111827] sm:text-4xl">
                    Pesan dalam jumlah banyak,<br>
                    <span class="text-[#0F623F]">tanpa tanya satu per satu.</span>
                </h3>
                <p class="mt-4 text-sm leading-relaxed text-[#6B7280] sm:text-base">
                    Butuh 100 roti sus untuk arisan atau nasi kotak untuk rapat? Lewat chat biasa, Anda harus bertanya menu, harga, dan jumlah berulang kali. Di Djajan semuanya terlihat jelas dalam satu pesanan.
                </p>
            </div>

            <div class="mt-10 grid gap-6 lg:grid-cols-2 lg:gap-8">
                {{-- Card Kiri: Lewat chat biasa --}}
                <div class="flex flex-col justify-between rounded-3xl border border-gray-200 bg-[#F9FAFB] p-6 sm:p-8 rv">
                    <div>
                        <span class="inline-flex items-center rounded-full bg-gray-200/80 px-3.5 py-1 text-xs font-semibold text-[#374151]">
                            Lewat chat biasa
                        </span>

                        <div class="mt-6 space-y-2.5 text-[13px]">
                            <div class="flex justify-end">
                                <div class="max-w-[82%] rounded-2xl rounded-tr-sm bg-[#DCF8C6] px-3.5 py-2 text-[#1F2937] shadow-xs">
                                    Kak, roti sus masih ada?
                                </div>
                            </div>
                            <div class="flex justify-start">
                                <div class="max-w-[82%] rounded-2xl rounded-tl-sm border border-gray-200/80 bg-white px-3.5 py-2 text-[#374151]">
                                    Ada kak, mau berapa?
                                </div>
                            </div>
                            <div class="flex justify-end">
                                <div class="max-w-[82%] rounded-2xl rounded-tr-sm bg-[#DCF8C6] px-3.5 py-2 text-[#1F2937] shadow-xs">
                                    Kalau 100 pcs harganya berapa?
                                </div>
                            </div>
                            <div class="flex justify-start">
                                <div class="max-w-[82%] rounded-2xl rounded-tl-sm border border-gray-200/80 bg-white px-3.5 py-2 text-[#374151]">
                                    Sebentar ya, saya cek dulu
                                </div>
                            </div>
                            <div class="flex justify-end">
                                <div class="max-w-[82%] rounded-2xl rounded-tr-sm bg-[#DCF8C6] px-3.5 py-2 text-[#1F2937] shadow-xs">
                                    Bisa diantar ke rumah hari Jumat?
                                </div>
                            </div>
                        </div>
                    </div>

                    <ul class="mt-7 space-y-2.5 border-t border-gray-200/80 pt-5 text-sm text-[#4B5563]">
                        @foreach($chatPainPoints as $point)
                            <li class="flex items-start gap-2.5">
                                <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border border-gray-300 text-gray-500">
                                    <svg class="h-2.5 w-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </span>
                                <span>{{ $point }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Card Kanan: Lewat Djajan --}}
                <div class="flex flex-col justify-between rounded-3xl border border-[#C6DFCF] bg-[#F2F9F4] p-6 sm:p-8 rv">
                    <div>
                        <span class="inline-flex items-center rounded-full bg-[#0F623F] px-3.5 py-1 text-xs font-semibold text-white">
                            Lewat Djajan
                        </span>

                        <div class="mt-6 rounded-2xl border border-dashed border-[#B7D6C2] bg-white p-5">
                            <div class="space-y-2.5 text-sm">
                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-[#374151]">Roti Sus Isi Vla &times; 100</span>
                                    <span class="font-semibold text-[#111827]">Rp 250.000</span>
                                </div>
                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-[#374151]">Lemper Ayam &times; 50</span>
                                    <span class="font-semibold text-[#111827]">Rp 200.000</span>
                                </div>
                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-[#374151]">Kopi Susu Gula Aren &times; 30</span>
                                    <span class="font-semibold text-[#111827]">Rp 540.000</span>
                                </div>
                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-[#6B7280]">Pengantaran</span>
                                    <span class="font-semibold text-[#111827]">Ke lokasi acara</span>
                                </div>
                            </div>

                            <div class="mt-4 flex items-center justify-between border-t border-dashed border-[#D3E4D9] pt-3.5 text-sm">
                                <span class="font-bold text-[#111827]">Total</span>
                                <span class="font-display text-base font-bold text-[#0F623F]">Rp 990.000</span>
                            </div>
                        </div>
                    </div>

                    <ul class="mt-7 space-y-2.5 pt-5 text-sm text-[#1F2937]">
                        @foreach($djajanBenefits as $benefit)
                            <li class="flex items-start gap-2.5">
                                <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border border-[#0F623F]/40 bg-white text-[#0F623F]">
                                    <svg class="h-2.5 w-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                <span>{{ $benefit }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        {{-- Blok 3: 4 Langkah Cara Pesan & Cocok Untuk --}}
        <div id="cara-pesan" class="mt-24 border-t border-gray-200/80 pt-16 lg:mt-28 lg:pt-20">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between rv">
                <div class="max-w-xl">
                    <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#0F623F]">Cara Pesan</span>
                    <h3 class="mt-2 font-display text-2xl font-bold leading-[1.16] tracking-tight text-[#111827] sm:text-3xl">
                        Empat langkah mudah,<br class="hidden sm:inline">
                        <span class="text-[#0F623F]">dari pilih menu hingga pesanan tiba.</span>
                    </h3>
                </div>
                <p class="max-w-sm text-sm leading-relaxed text-[#6B7280]">
                    Semua proses dilakukan langsung di aplikasi tanpa perlu chat bolak-balik.
                </p>
            </div>

            <div class="relative mt-10">
                <div class="pointer-events-none absolute left-10 right-10 top-11 hidden border-t border-dashed border-[#C6DFCF] lg:block" aria-hidden="true"></div>

                <div class="relative grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($orderSteps as $step)
                        <div class="group relative flex flex-col justify-between rounded-2xl border border-[#DDE8E1] bg-white p-6 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-[#0F623F]/40 hover:shadow-md rv">
                            <div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#EAF5EE] text-[#0F623F] transition-colors group-hover:bg-[#0F623F] group-hover:text-white">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            {!! $step['icon'] !!}
                                        </svg>
                                    </span>
                                    <span class="font-display text-xl font-bold tracking-tight text-[#0F623F]/25 transition-colors group-hover:text-[#0F623F]/60">
                                        {{ $step['number'] }}
                                    </span>
                                </div>

                                <h4 class="mt-5 font-display text-base font-bold text-[#111827]">
                                    {{ $step['title'] }}
                                </h4>
                                <p class="mt-2 text-xs leading-relaxed text-[#6B7280] sm:text-[13px]">
                                    {{ $step['description'] }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-8 flex flex-col gap-5 rounded-2xl border border-[#DCE8E0] bg-[#F2F9F4] p-5 sm:p-6 lg:flex-row lg:items-center lg:justify-between rv">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="mr-1.5 text-xs font-bold uppercase tracking-wider text-[#0F623F]">Cocok untuk</span>
                    @foreach($eventUseCases as $useCase)
                        <span class="rounded-full border border-[#CFE3D5] bg-white px-3.5 py-1.5 text-xs font-medium text-[#1F2937]">
                            {{ $useCase }}
                        </span>
                    @endforeach
                </div>

                <a href="#cta" class="group inline-flex shrink-0 items-center justify-center gap-2.5 rounded-full bg-[#0F623F] px-6 py-3 text-sm font-semibold text-white shadow-md shadow-[#0F623F]/20 transition-all duration-300 hover:bg-[#0A4A2F]">
                    Pesan lewat aplikasi
                    <svg class="h-4 w-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                    </svg>
                </a>
            </div>
        </div>
    </div>
</section>



<section id="about" class="relative px-6 lg:px-8 py-20 lg:py-28 pb-20 lg:pb-40 bg-[#FAFAF9] overflow-hidden isolate">

    <div class="mx-auto max-w-7xl">

        <div class="relative">


            <div class="relative w-full rounded-2xl overflow-hidden shadow-xl" style="aspect-ratio: 16/10;">
                <img src="https://images.unsplash.com/photo-1667380385292-ad611bbe2296?auto=format&amp;fit=crop&amp;w=2000&amp;q=85"
                    alt="Pedagang sayur melayani pembeli di pasar lokal Malang, Jawa Timur"
                    class="w-full h-full object-cover" style="object-position: 50% 40%;" decoding="async">

                <div class="absolute inset-0 bg-gradient-to-t from-black/20 via-transparent to-transparent"></div>

                <div class="absolute top-5 left-5 flex items-center gap-2 bg-white/90 backdrop-blur-sm rounded-full px-3.5 py-1.5 shadow-md">
                    <svg class="w-3.5 h-3.5 text-[#0F623F]" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z" />
                    </svg>
                    <span class="text-[11px] font-semibold text-[#111827]">Kreyongan Atas,Jember, Jawa Timur</span>
                </div>
            </div>


            <div class="relative lg:absolute lg:-bottom-10 lg:right-10 lg:w-[380px] bg-white rounded-2xl shadow-xl p-7 lg:p-8 border border-gray-100">

                <div class="inline-flex items-center gap-2 mb-5">
                    <div class="w-5 h-5 rounded-full bg-[#0F623F] flex items-center justify-center">
                        <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#0F623F]">Tentang Djajan</span>
                </div>

                <h2 class="font-display text-2xl lg:text-3xl font-bold leading-[1.1] text-[#111827] tracking-tight mb-4">
                    Dari Desa,<br>
                    <span class="text-[#0F623F]">Untuk Semua.</span>
                </h2>

                <p class="text-sm text-[#6B7280] leading-relaxed mb-5">
                    Djajan lahir dari kebutuhan nyata — mengenalkan UMKM dan produk masyarakat Desa Kreyongan Atas agar lebih mudah ditemukan.
                </p>

                <div class="space-y-3 mb-6">
                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0 w-5 h-5 rounded-full bg-[#0F623F] flex items-center justify-center mt-0.5">
                            <span class="text-white text-[10px] font-bold">1</span>
                        </div>
                        <div>
                            <h4 class="font-display font-bold text-sm text-[#111827] mb-0.5">Mengenalkan Usaha Desa</h4>
                            <p class="text-xs text-[#6B7280] leading-relaxed">Memberi panggung bagi pelaku UMKM yang sulit dijangkau.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0 w-5 h-5 rounded-full bg-[#0F623F] flex items-center justify-center mt-0.5">
                            <span class="text-white text-[10px] font-bold">2</span>
                        </div>
                        <div>
                            <h4 class="font-display font-bold text-sm text-[#111827] mb-0.5">Memperluas Jangkauan</h4>
                            <p class="text-xs text-[#6B7280] leading-relaxed">Produk lokal tidak lagi hanya dikenal di lingkungan sekitar.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0 w-5 h-5 rounded-full bg-[#0F623F] flex items-center justify-center mt-0.5">
                            <span class="text-white text-[10px] font-bold">3</span>
                        </div>
                        <div>
                            <h4 class="font-display font-bold text-sm text-[#111827] mb-0.5">Mendorong Ekonomi Lokal</h4>
                            <p class="text-xs text-[#6B7280] leading-relaxed">Setiap transaksi adalah dukungan nyata bagi desa.</p>
                        </div>
                    </div>
                </div>

                <div class="border-l-2 border-[#0F623F] pl-4">
                    <p class="font-display text-sm font-medium text-[#111827] leading-snug italic">
                        Mengenalkan usaha lokal hari ini untuk membuka peluang di masa depan.
                    </p>
                    <p class="text-[10px] text-[#6B7280] mt-1.5 font-bold uppercase tracking-wider">— Visi Djajan</p>
                </div>

            </div>

        </div>

    </div>
</section>



@php
$displayProducts = $products->take(8);
$kategoriList = $displayProducts->pluck('kategori')->filter()->unique()->values();
@endphp
<section id="produk" class="relative overflow-hidden bg-white px-5 py-16 sm:px-6 lg:px-8 lg:py-28">

    <span class="bgword" data-parallax-x="0.1" aria-hidden="true">Produk</span>

    <div class="relative mx-auto max-w-7xl">

        <div class="mb-8 flex flex-col gap-5 lg:mb-14 lg:flex-row lg:items-end lg:justify-between lg:gap-8">
            <div class="rv-group max-w-2xl">
                <p class="rv mb-4 text-xs font-bold uppercase tracking-[.2em] text-[#0F623F]">Produk Lokal</p>

                <h2 class="font-display text-3xl font-bold leading-[1.1] tracking-tight text-[#111827] sm:text-4xl lg:text-5xl">
                    <span class="mask"><span>Dari dapur desa,</span></span>
                    <span class="mask"><span style="--i:1">untuk <em class="not-italic text-[#0F623F]">meja Anda.</em></span></span>
                </h2>

                <p class="rv mt-4 max-w-xl text-sm leading-relaxed text-[#4B5563] sm:text-base lg:mt-5 lg:text-lg" style="--i:2">
                    Produk pilihan dari UMKM Desa Kreyongan Atas, dibuat dengan tangan dan ditanam dengan hati.
                </p>
            </div>

        </div>

        <link rel="stylesheet" href="{{ asset('css/menu-book.css') }}">


        @if($products->isNotEmpty())
        @include('public.partials.menu-book')
        @endif

        {{-- Daftar produk klasik: tetap ada sebagai cadangan bila buku gagal dimuat / JavaScript mati. --}}
        <div id="product-classic" @if($products->isNotEmpty()) data-has-book @endif>


        @if($kategoriList->count() > 1)
        <div class="rv mb-6 lg:mb-8" id="product-filters" role="tablist" aria-label="Filter kategori produk">
            <button type="button" class="fchip is-active" data-filter="all">Semua</button>
            @foreach($kategoriList as $kat)
            <button type="button" class="fchip" data-filter="{{ \Illuminate\Support\Str::slug($kat) }}">{{ $kat }}</button>
            @endforeach
        </div>
        @endif

        @if($displayProducts->isNotEmpty())
        <div class="lg:grid lg:grid-cols-12 lg:gap-14">


            <ol id="product-list" class="plist lg:col-span-7">
                @foreach($displayProducts as $product)
                <li class="prow rv" style="--i: {{ $loop->index % 6 }}"
                    data-slide="{{ $loop->index }}"
                    data-kategori="{{ \Illuminate\Support\Str::slug($product->kategori ?: 'produk') }}">

                    <button type="button" data-detail-modal class="prow-hit"
                        data-modal-title="{{ $product->nama_produk }}"
                        data-modal-category="{{ $product->kategori ?: 'Produk' }}"
                        data-modal-description="{{ $product->deskripsi ?: 'Produk lokal dari UMKM Desa Kreyongan Atas.' }}"
                        data-modal-price="Rp {{ number_format($product->harga, 0, ',', '.') }}"
                        data-modal-label="Harga"
                        data-modal-image="{{ $product->gambar_produk ? $product->urlGambar() : '' }}">
                        <span class="sr-only">Lihat detail {{ $product->nama_produk }}</span>
                    </button>

                    <span class="prow-num" aria-hidden="true"></span>

                    <div class="prow-thumb">
                        @if($product->gambar_produk)
                        <img src="{{ $product->urlGambar() }}" alt="" loading="lazy">
                        @endif
                    </div>

                    <div class="prow-main">
                        <h3 class="prow-title font-display">{{ $product->nama_produk }}</h3>
                        <p class="prow-meta">
                            {{ $product->umkm?->nama_usaha ?? 'UMKM Lokal' }}<span class="prow-cat-m"> &middot; {{ $product->kategori ?: 'Produk' }}</span>
                        </p>
                    </div>

                    <p class="prow-cat">{{ $product->kategori ?: 'Produk' }}</p>
                    <p class="prow-price font-display">Rp {{ number_format($product->harga, 0, ',', '.') }}</p>
                </li>
                @endforeach
            </ol>


            <aside class="hidden lg:col-span-5 lg:block" aria-hidden="true">
                <div class="pview-sticky">
                    <div class="pview-frame">
                        @foreach($displayProducts as $product)
                        <div class="pview-slide"
                            data-name="{{ $product->nama_produk }}"
                            data-umkm="{{ $product->umkm?->nama_usaha ?? 'UMKM Lokal' }}"
                            data-cat="{{ $product->kategori ?: 'Produk' }}">
                            @if($product->gambar_produk)
                            <img src="{{ $product->urlGambar() }}" alt="" loading="lazy">
                            @else
                            <div class="flex h-full w-full items-center justify-center text-sm text-[#8AA093]">Belum ada gambar</div>
                            @endif
                        </div>
                        @endforeach
                        <span class="pview-chip" id="pview-chip"></span>
                    </div>

                    <div class="mt-5 flex items-baseline justify-between gap-4 border-t border-[#DDE3DF] pt-4">
                        <p id="pview-name" class="font-display font-bold text-[#111827]"></p>
                        <p id="pview-umkm" class="text-sm text-[#6B7280]"></p>
                    </div>
                </div>
            </aside>
        </div>
        @else
        <div class="rounded-3xl border border-dashed border-gray-200 bg-[#FAFAF9] px-6 py-16 text-center">
            <h3 class="mb-2 font-display text-xl font-semibold text-[#111827]">Belum Ada Produk</h3>
            <p class="text-sm text-[#6B7280]">Produk UMKM Desa Kreyongan Atas akan ditampilkan di sini.</p>
        </div>
        @endif

        </div>

    </div>
</section>



<section id="umkm" class="relative overflow-hidden bg-[#FAFAF9] px-6 py-20 lg:px-8 lg:py-28">

    <span class="bgword" data-parallax-x="0.1" aria-hidden="true" style="left:auto;right:-2rem">LOKASI</span>

    <div class="relative mx-auto max-w-7xl">

        <style>
            #village-map { width: 100%; height: min(62vh, 560px); min-height: 420px; background: #e7ece8; }
            .maplibregl-map { font-family: Inter, sans-serif; }
            .maplibregl-ctrl-group { overflow: hidden; border: 1px solid rgba(15,98,63,.14) !important; border-radius: 12px !important; box-shadow: 0 4px 16px rgba(2,44,34,.12) !important; }
            .maplibregl-ctrl-group button { width: 36px !important; height: 36px !important; }
            .maplibregl-ctrl-attrib { border-radius: 8px 0 0 0; font-size: 10px; }
            .map-destination-pin { position: relative; width: 30px; height: 30px; border: 3px solid #fff; border-radius: 50% 50% 50% 0; background: #0f623f; box-shadow: 0 4px 12px rgba(2,44,34,.35); transform: rotate(-45deg); }
            .map-destination-pin::after { position: absolute; top: 7px; left: 7px; width: 10px; height: 10px; border-radius: 50%; background: #fff; content: ''; }
            .map-user-pin { position: relative; width: 20px; height: 20px; border: 3px solid #fff; border-radius: 50%; background: #2879d0; box-shadow: 0 2px 10px rgba(2,44,34,.35); }
            .map-user-pin::after { position: absolute; inset: -8px; border: 1px solid rgba(40,121,208,.45); border-radius: 50%; content: ''; }
            @media (max-width: 767px) { #village-map { height: 380px; min-height: 340px; } }
        </style>
        <div class="mb-9 max-w-3xl">
            <p class="mb-4 text-xs font-bold uppercase tracking-[.2em] text-[#0F623F]">Peta </p>
            <h2 class="font-display text-4xl font-bold leading-[1.08] tracking-tight text-[#111827] lg:text-5xl">Kreongan Atas,<br><span class="text-[#0F623F]">Jemberlor.</span></h2>
            <p class="mt-5 max-w-2xl text-base leading-relaxed text-[#4B5563] lg:text-lg">Jelajahi lokasi Kreongan Atas, Kecamatan Patrang, Kabupaten Jember melalui peta jalan dan bangunan</p>
        </div>
        <div class="grid gap-5 lg:grid-cols-[minmax(0,1.55fr)_minmax(300px,.75fr)] lg:gap-6">
            <div class="relative overflow-hidden rounded-[1.5rem] border border-[#DDE3DF] bg-white shadow-[0_20px_60px_rgba(2,44,34,.12)]">
                <div id="village-map" role="application" aria-label="Peta 3D Kreongan Atas, Jemberlor, Kabupaten Jember"></div>
                <div class="pointer-events-none absolute left-4 top-4 z-10 rounded-full border border-white/60 bg-white/90 px-3.5 py-2 text-[11px] font-bold uppercase tracking-[.12em] text-[#0F623F] shadow-sm backdrop-blur-md">Peta</div>
                <div id="map-load-message" class="absolute inset-0 z-20 flex items-center justify-center bg-[#edf1ed] px-6 text-center text-sm font-medium text-[#52635a]">Memuat peta 3D Kreongan Atas...</div>
                <div id="map-load-error" class="absolute inset-0 z-20 hidden flex-col items-center justify-center gap-3 bg-[#edf1ed] px-6 text-center">
                    <p class="text-sm font-semibold text-[#163f30]">Peta 3D tidak dapat dimuat saat ini.</p>
                    <a href="https://www.google.com/maps/search/?api=1&query=-8.1506695%2C113.7019339" target="_blank" rel="noopener" class="text-sm font-semibold text-[#0F623F] underline">Buka lokasi di Google Maps</a>
                </div>
            </div>
            <aside class="flex flex-col justify-between rounded-[1.5rem] border border-[#E1E7E2] bg-white p-6 shadow-[0_16px_44px_rgba(2,44,34,.08)] sm:p-7">
                <div>
                    <div class="mb-5 flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-[#E9F4ED] text-[#0F623F]" aria-hidden="true"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
                        <div><h3 class="font-display text-xl font-bold text-[#111827]">Kreongan Atas</h3><p class="text-sm text-[#6B7280]">Jemberlor, Patrang, Jember</p></div>
                    </div>
                    <p class="mb-6 text-sm leading-relaxed text-[#6B7280]">Titik lokasi berdasarkan pin Kreongan Atas di Google Maps. Lokasi perangkat hanya digunakan setelah Anda memilih tombol di bawah.</p>
                    <button id="locate-me" type="button" class="inline-flex min-h-12 w-full items-center justify-center gap-2.5 rounded-full bg-[#0F623F] px-5 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#0A4A2F] disabled:cursor-wait disabled:opacity-70" aria-describedby="location-help">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3"/><circle cx="12" cy="12" r="8"/></svg><span id="locate-label">Lokasi Saya</span>
                    </button>
                    <p id="location-help" class="mt-3 text-xs leading-relaxed text-[#6B7280]">Browser akan meminta izin GPS. Anda tetap dapat menjelajahi peta tanpa membagikan lokasi.</p>
                </div>
                <div class="mt-7 border-t border-[#E8ECE9] pt-5">
                    <p id="map-distance" class="text-sm font-semibold leading-relaxed text-[#163f30]" aria-live="polite">Aktifkan lokasi untuk menghitung jarak Anda ke Kreongan Atas.</p>
                    <p id="map-status" class="mt-2 text-xs leading-relaxed text-[#6B7280]" role="status" aria-live="polite">Rute jalan dan estimasi waktu ditampilkan jika layanan routing tersedia.</p>
                    <a href="https://www.google.com/maps/search/?api=1&query=-8.1506695%2C113.7019339" target="_blank" rel="noopener" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-[#0F623F] hover:underline">Buka lokasi di Google Maps<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg></a>
                    <p class="mt-4 text-[10px] leading-relaxed text-[#8A948E]">Peta © OpenStreetMap contributors · Data vektor © OpenMapTiles</p>
                </div>
            </aside>
        </div>
        @if(false)
        <div class="mb-12 flex flex-col gap-8 lg:mb-16 lg:flex-row lg:items-end lg:justify-between">
            <div class="rv-group max-w-2xl">
                <p class="rv mb-4 text-xs font-bold uppercase tracking-[.2em] text-[#0F623F]">Produk Lokal</p>
                <h2 class="font-display text-4xl font-bold leading-[1.08] tracking-tight text-[#111827] lg:text-5xl">
                    <span class="mask"><span>Wajah-wajah di balik</span></span>
                    <span class="mask"><span style="--i:1" class="text-[#0F623F]">UMKM Kreyongan.</span></span>
                </h2>

                <p class="rv mt-5 max-w-xl text-base leading-relaxed text-[#4B5563] lg:text-lg" style="--i:2">
                    Setiap usaha punya cerita. Kenali pelaku UMKM Desa Kreyongan Atas dan dukung perjalanan mereka.
                </p>
            </div>

            <a href="#" class="rv group inline-flex items-center gap-3 self-start text-sm font-semibold text-[#111827] transition-colors hover:text-[#0F623F] lg:self-auto">
                Lihat semua UMKM
                <span class="flex h-9 w-9 items-center justify-center rounded-full border border-gray-200 transition-all duration-500 group-hover:border-[#0F623F] group-hover:bg-[#0F623F] group-hover:text-white">
                    <svg class="h-4 w-4 transition-transform duration-500 group-hover:-rotate-45" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                    </svg>
                </span>
            </a>
        </div>


        @if($featuredUmkm)
        <article class="rv relative mb-8 overflow-hidden rounded-[2rem] bg-[#0B1512] text-white">
            <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-[#0F623F]/30 blur-3xl"></div>

            <div class="relative grid lg:grid-cols-12">
                <div class="relative aspect-[16/11] overflow-hidden lg:col-span-7 lg:aspect-auto lg:min-h-[500px]">
                    <div class="plx" data-parallax="0.09">
                        @if($featuredUmkm->foto_profil)
                        <img src="{{ $featuredUmkm->urlFotoProfil() }}" alt="{{ $featuredUmkm->nama_usaha }}" class="h-full w-full object-cover">
                        @else
                        <div class="flex h-full w-full items-center justify-center bg-[#12201B] text-sm text-white/40">Belum ada gambar</div>
                        @endif
                    </div>
                    <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent lg:bg-gradient-to-r lg:from-transparent lg:via-transparent lg:to-[#0B1512]"></div>

                    <span class="absolute left-5 top-5 rounded-full bg-white px-4 py-1.5 text-xs font-semibold text-[#0F623F] shadow-lg">UMKM Unggulan</span>
                </div>

                <div class="relative flex flex-col justify-between p-8 lg:col-span-5 lg:p-12">
                    <div>
                        <p class="mb-4 text-[11px] font-bold uppercase tracking-[.18em] text-[#4CAF50]">
                            {{ $featuredUmkm->spesialis ?: 'UMKM Lokal' }}
                        </p>
                        <h3 class="mb-4 font-display text-3xl font-bold leading-tight tracking-tight lg:text-4xl">{{ $featuredUmkm->nama_usaha }}</h3>
                        <p class="line-clamp-4 leading-relaxed text-white/65">{{ $featuredUmkm->deskripsi_usaha ?: 'UMKM lokal Desa Kreyongan Atas.' }}</p>
                    </div>

                    <div class="mt-10">
                        <div class="mb-8 grid grid-cols-2 gap-6 border-t border-white/10 pt-8">
                            <div>
                                <p class="font-display text-4xl font-bold" data-count="{{ $featuredUmkm->produk_count }}">0</p>
                                <p class="mt-1 text-xs text-white/50">Produk</p>
                            </div>
                            @if($featuredUmkm->spesialis)
                            <div class="border-l border-white/10 pl-6">
                                <p class="line-clamp-2 font-display text-sm font-bold leading-snug">{{ $featuredUmkm->spesialis }}</p>
                                <p class="mt-1 text-xs text-white/50">Spesialisasi</p>
                            </div>
                            @endif
                        </div>

                        <button type="button" data-detail-modal
                            data-modal-title="{{ $featuredUmkm->nama_usaha }}"
                            data-modal-category="{{ $featuredUmkm->spesialis ?: 'UMKM Lokal' }}"
                            data-modal-description="{{ $featuredUmkm->deskripsi_usaha ?: 'UMKM lokal Desa Kreyongan Atas.' }}"
                            data-modal-price="{{ $featuredUmkm->produk_count }} Produk"
                            data-modal-label="Etalase"
                            data-modal-image="{{ $featuredUmkm->foto_profil ? $featuredUmkm->urlFotoProfil() : '' }}"
                            class="group/btn flex w-full items-center justify-between rounded-full bg-white py-2 pl-7 pr-2 text-sm font-semibold text-[#111827] transition-colors duration-500 hover:bg-[#E7F4EC]">
                            Kunjungi UMKM
                            <span class="flex h-11 w-11 items-center justify-center rounded-full bg-[#0F623F] text-white transition-transform duration-500 group-hover/btn:-rotate-45">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                                </svg>
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </article>
        @endif


        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3 lg:gap-8">
            @php
            $otherUmkms = $umkms->filter(fn ($umkm) => !$featuredUmkm || $umkm->id_umkm !== $featuredUmkm->id_umkm);
            @endphp

            @forelse($otherUmkms as $umkm)
            <article class="ucard rv" style="--i: {{ $loop->index % 3 }}">
                <div class="relative aspect-[16/10] overflow-hidden bg-gray-100">
                    <div class="plx" data-parallax="0.07">
                        @if($umkm->foto_profil)
                        <img src="{{ $umkm->urlFotoProfil() }}" alt="{{ $umkm->nama_usaha }}" loading="lazy" class="h-full w-full object-cover">
                        @else
                        <div class="flex h-full w-full items-center justify-center bg-[#F3F4F6] text-sm text-gray-400">Belum ada gambar</div>
                        @endif
                    </div>

                    @if($umkm->status_verifikasi === 'terverifikasi')
                    <span class="absolute left-4 top-4 z-[2] inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-[#0F623F] shadow-sm">
                        <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" />
                        </svg>
                        Terverifikasi
                    </span>
                    @elseif($umkm->spesialis)
                    <span class="absolute left-4 top-4 z-[2] rounded-full bg-white/90 px-3 py-1.5 text-xs font-semibold text-[#374151] shadow-sm backdrop-blur">{{ $umkm->spesialis }}</span>
                    @endif
                </div>

                <div class="ucard-body p-6">
                    <h3 class="mb-2 font-display text-xl font-bold leading-snug text-[#111827]">{{ $umkm->nama_usaha }}</h3>
                    <p class="mb-5 line-clamp-2 text-sm leading-relaxed text-[#6B7280]">{{ $umkm->deskripsi_usaha ?: 'UMKM lokal Desa Kreyongan Atas.' }}</p>

                    <div class="flex items-center justify-between border-t border-gray-100 pt-5">
                        <div class="flex items-center gap-4 text-xs text-[#6B7280]">
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5S10.62 6.5 12 6.5s2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z" />
                                </svg>
                                Kreyongan Atas
                            </span>
                            <span><b class="font-semibold text-[#111827]" data-count="{{ $umkm->produk_count }}">0</b> Produk</span>
                        </div>

                        <button type="button" data-detail-modal class="pcard-hit ucard-link"
                            data-modal-title="{{ $umkm->nama_usaha }}"
                            data-modal-category="{{ $umkm->spesialis ?: 'UMKM Lokal' }}"
                            data-modal-description="{{ $umkm->deskripsi_usaha ?: 'UMKM lokal Desa Kreyongan Atas.' }}"
                            data-modal-price="{{ $umkm->produk_count }} Produk"
                            data-modal-label="Etalase"
                            data-modal-image="{{ $umkm->foto_profil ? $umkm->urlFotoProfil() : '' }}">
                            <span class="ucard-arrow">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                                </svg>
                            </span>
                            <span class="sr-only">Lihat {{ $umkm->nama_usaha }}</span>
                        </button>
                    </div>
                </div>
            </article>
            @empty
            <div class="rounded-3xl border border-dashed border-gray-200 bg-white px-6 py-12 text-center md:col-span-2 lg:col-span-3">
                <h3 class="mb-2 font-display text-xl font-semibold text-[#111827]">Belum Ada UMKM Lain</h3>
                <p class="text-sm text-[#6B7280]">UMKM lainnya akan ditampilkan di sini.</p>
            </div>
            @endforelse
        </div>
        @endif
    </div>
</section>



<section id="cta" class="relative py-24 lg:py-32 px-6 lg:px-8 overflow-hidden isolate">
    <div class="absolute inset-0">
        <img src="https://images.unsplash.com/photo-1593113598332-cd288d649433?w=1920&q=80" alt="" class="w-full h-full object-cover">
        <div class="absolute inset-0 bg-[#0B1512]/85"></div>
    </div>

    <div class="relative mx-auto max-w-3xl">
        <div class="text-center">


            <div class="inline-flex items-center gap-2.5 mb-6">
                <div class="w-1.5 h-1.5 rounded-full bg-[#F59E0B]"></div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#F59E0B]">Aplikasi Mobile</span>
            </div>


            <h2 class="font-display text-4xl md:text-5xl lg:text-6xl font-bold leading-[1.05] text-white tracking-tight mb-5">
                Belanja Lebih Mudah<br class="hidden md:block">
                dengan <span class="text-[#F59E0B]">Aplikasi Djajan.</span>
            </h2>


            <p class="text-base md:text-lg text-white/70 leading-relaxed max-w-xl mx-auto mb-8">
                Download aplikasi kami untuk pengalaman belanja yang lebih cepat. Temukan produk lokal Desa Kreyongan Atas langsung dari genggaman tangan Anda.
            </p>


            <div class="mb-4">
                <a href="https://github.com/bgnrstudents/djajan-mobile/releases/latest/download/djajan.apk"
                    download="djajan.apk"
                    rel="noopener noreferrer"
                    class="group inline-flex items-center gap-3 rounded-full bg-white px-8 py-4 text-sm font-semibold text-[#111827] hover:bg-gray-100 transition-all duration-300 shadow-xl">
                    <svg class="w-5 h-5 transition-transform group-hover:translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Download Aplikasi (Android)
                </a>
            </div>


            <p class="text-sm text-white/50">
                Versi 1.0.0 &middot; 73 MB &middot; Android 5.0+
            </p>

        </div>
    </div>
</section>



<div id="detail-modal" role="dialog" aria-modal="true" aria-labelledby="detail-modal-title">
    <div class="dm-card">
        <button type="button" class="dm-close" data-modal-close aria-label="Tutup">&times;</button>

        <div class="dm-media">
            <img id="detail-modal-image" alt="" style="display:none">
            <span id="detail-modal-placeholder" class="dm-empty">Belum ada gambar</span>
        </div>

        <div class="dm-body">
            <span id="detail-modal-category" class="dm-chip"></span>
            <h2 id="detail-modal-title" class="dm-title"></h2>
            <p id="detail-modal-description" class="dm-desc"></p>

            <div class="dm-footer">
                <div class="dm-info">
                    <div>
                        <p id="detail-modal-label" class="dm-label">Harga</p>
                        <p id="detail-modal-price" class="dm-value"></p>
                    </div>
                </div>
                <button type="button" class="dm-btn" data-modal-close>Tutup</button>
            </div>
        </div>
    </div>
</div>

@endsection


@push('scripts')
<style>

    #detail-modal {
        position: fixed;
        inset: 0;
        z-index: 9999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(15, 23, 42, .55);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        opacity: 0;
        transition: opacity .2s ease
    }

    #detail-modal.is-open {
        display: flex
    }

    #detail-modal.is-visible {
        opacity: 1
    }

    #detail-modal .dm-card {
        position: relative;
        display: grid;
        grid-template-columns: 1fr;
        width: 100%;
        max-width: 880px;
        max-height: calc(100vh - 32px);
        overflow: hidden;
        background: #fff;
        border-radius: 28px;
        box-shadow: 0 30px 80px -20px rgba(0, 0, 0, .45);
        transform: translateY(16px) scale(.98);
        transition: transform .25s ease
    }

    #detail-modal.is-visible .dm-card {
        transform: none
    }

    #detail-modal .dm-media {
        position: relative;
        background: #ECF3EF;
        min-height: 240px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden
    }

    #detail-modal .dm-media img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        max-height: 320px
    }

    #detail-modal .dm-empty {
        color: #8AA093;
        font-size: 14px
    }

    #detail-modal .dm-body {
        padding: 28px 26px 26px;
        overflow-y: auto;
        display: flex;
        flex-direction: column
    }

    #detail-modal .dm-chip {
        align-self: flex-start;
        padding: 6px 12px;
        border-radius: 999px;
        background: #E7F4EC;
        color: #0F623F;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: .02em;
        margin-bottom: 14px
    }

    #detail-modal .dm-title {
        font-family: 'Plus Jakarta Sans', sans-serif;
        letter-spacing: -.02em;
        font-size: 28px;
        line-height: 1.2;
        font-weight: 800;
        color: #111827;
        margin: 0 0 12px
    }

    #detail-modal .dm-desc {
        color: #4B5563;
        line-height: 1.7;
        font-size: 15px;
        margin: 0;
        white-space: pre-line
    }

    #detail-modal .dm-footer {
        margin-top: auto;
        padding-top: 22px
    }

    #detail-modal .dm-info {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 18px;
        border-radius: 18px;
        background: #F4F8F5;
        border: 1px solid #E1EDE5
    }

    #detail-modal .dm-label {
        font-size: 12px;
        color: #6B7280;
        margin: 0 0 2px
    }

    #detail-modal .dm-value {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 22px;
        font-weight: 800;
        color: #0F623F;
        margin: 0
    }

    #detail-modal .dm-close {
        position: absolute;
        top: 14px;
        right: 14px;
        z-index: 3;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: 0;
        cursor: pointer;
        background: #fff;
        color: #111827;
        font-size: 22px;
        line-height: 1;
        box-shadow: 0 4px 14px rgba(0, 0, 0, .18);
        transition: transform .15s ease, background .15s ease
    }

    #detail-modal .dm-close:hover {
        background: #F3F4F6;
        transform: scale(1.06)
    }

    #detail-modal .dm-btn {
        margin-top: 12px;
        width: 100%;
        padding: 13px 16px;
        border: 0;
        border-radius: 14px;
        cursor: pointer;
        background: #0F623F;
        color: #fff;
        font-weight: 600;
        font-size: 14px;
        transition: background .15s ease
    }

    #detail-modal .dm-btn:hover {
        background: #0A4A2F
    }

    @media (min-width:768px) {
        #detail-modal .dm-card {
            grid-template-columns: 1fr 1fr
        }

        #detail-modal .dm-media img {
            max-height: none;
            min-height: 460px
        }

        #detail-modal .dm-body {
            padding: 44px 40px 36px
        }

        #detail-modal .dm-title {
            font-size: 32px
        }
    }
</style>

<script>

    (function() {
        const modal = document.getElementById('detail-modal');
        if (!modal) return;

        const image = document.getElementById('detail-modal-image');
        const placeholder = document.getElementById('detail-modal-placeholder');
        const $ = (id) => document.getElementById(id);

        const showImage = (src) => {
            if (!src) {
                image.style.display = 'none';
                image.removeAttribute('src');
                placeholder.style.display = '';
                return;
            }
            image.onerror = () => {
                image.style.display = 'none';
                placeholder.style.display = '';
            };
            image.onload = () => {
                image.style.display = 'block';
                placeholder.style.display = 'none';
            };
            image.src = src;
        };

        const open = (d) => {
            $('detail-modal-title').textContent = d.modalTitle || '';
            $('detail-modal-category').textContent = d.modalCategory || '';
            $('detail-modal-description').textContent = d.modalDescription || '';
            $('detail-modal-label').textContent = d.modalLabel || 'Informasi';
            $('detail-modal-price').textContent = d.modalPrice || '';
            image.alt = d.modalTitle || '';
            showImage(d.modalImage);
            modal.classList.add('is-open');
            requestAnimationFrame(() => modal.classList.add('is-visible'));
            window.djajanModalIn?.(); 
            document.body.style.overflow = 'hidden';
        };

        const close = () => {
            modal.classList.remove('is-visible');
            setTimeout(() => modal.classList.remove('is-open'), 200);
            document.body.style.overflow = '';
        };

        // Delegasi event: tombol detail di buku menu (yang dibuat/dikloning
        // StPageFlip) maupun di daftar klasik sama-sama memakai modal ini.
        document.addEventListener('click', e => {
            const btn = e.target.closest('[data-detail-modal]');
            if (btn) open(btn.dataset);
        });
        modal.querySelectorAll('[data-modal-close]').forEach(b => b.addEventListener('click', close));
        modal.addEventListener('click', e => {
            if (e.target === modal) close();
        });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape' && modal.classList.contains('is-open')) close();
        });
    })();
</script>
<script>
    (function() {
        /* Katalog produk: preview + filter */
        (function() {
            const list = document.getElementById('product-list');
            if (!list) return;

            const rows = [...list.querySelectorAll('.prow')];
            const slides = [...document.querySelectorAll('.pview-slide')];
            const chip = document.getElementById('pview-chip');
            const nameEl = document.getElementById('pview-name');
            const umkmEl = document.getElementById('pview-umkm');
            let current = -1;

            const setActive = (i) => {
                if (i === current || !slides[i]) return;
                slides.forEach(s => s.classList.remove('is-prev'));
                if (slides[current]) {
                    slides[current].classList.remove('is-active');
                    slides[current].classList.add('is-prev');
                }
                slides[i].classList.remove('is-prev');
                slides[i].classList.add('is-active');
                rows.forEach(r => r.classList.toggle('is-current', +r.dataset.slide === i));
                const d = slides[i].dataset;
                if (chip) chip.textContent = d.cat;
                if (nameEl) nameEl.textContent = d.name;
                if (umkmEl) umkmEl.textContent = d.umkm;
                current = i;
            };

            if (matchMedia('(min-width: 1024px)').matches) {
                rows.forEach(r => {
                    const i = +r.dataset.slide;
                    r.addEventListener('mouseenter', () => setActive(i));
                    r.addEventListener('focusin', () => setActive(i));
                });
            }
            setActive(0);

            const filters = document.getElementById('product-filters');
            if (!filters) return;
            filters.addEventListener('click', (ev) => {
                const btn = ev.target.closest('.fchip');
                if (!btn) return;
                filters.querySelectorAll('.fchip').forEach(b => b.classList.toggle('is-active', b === btn));

                const key = btn.dataset.filter;
                let n = 0,
                    first = null;
                rows.forEach(row => {
                    const show = key === 'all' || row.dataset.kategori === key;
                    row.hidden = !show;
                    if (!show) return;
                    row.classList.add('is-in');
                    row.classList.remove('filter-in');
                    void row.offsetWidth;
                    row.style.setProperty('--d', (n++ * 60) + 'ms');
                    row.classList.add('filter-in');
                    if (first === null) first = +row.dataset.slide;
                });
                if (first !== null) setActive(first);
                if (window.ScrollTrigger) ScrollTrigger.refresh();
            });
        })();

        /* Filter kategori grid */
        const filters = document.getElementById('product-filters');
        if (filters) {
            const cards = [...document.querySelectorAll('#product-grid .pcard')];
            if (cards.length) {
                filters.addEventListener('click', (ev) => {
                    const btn = ev.target.closest('.fchip');
                    if (!btn) return;
                    filters.querySelectorAll('.fchip').forEach(b => b.classList.toggle('is-active', b === btn));
                    const key = btn.dataset.filter;
                    let n = 0;
                    cards.forEach(card => {
                        const show = key === 'all' || card.dataset.kategori === key;
                        card.hidden = !show;
                        if (!show) return;
                        card.classList.add('is-in');
                        card.classList.remove('filter-in');
                        void card.offsetWidth;
                        card.style.setProperty('--d', (n++ * 60) + 'ms');
                        card.classList.add('filter-in');
                    });
                    if (window.ScrollTrigger) ScrollTrigger.refresh();
                });
            }
        }

        /* Pratinjau layar aplikasi interaktif (#tentang) */
        const appScreenTabs = [...document.querySelectorAll('[data-screen-tab]')];
        const appScreenImgs = [...document.querySelectorAll('[data-screen-img]')];
        if (appScreenTabs.length && appScreenImgs.length) {
            const setAppScreen = (key) => {
                appScreenTabs.forEach((tab) => {
                    const active = tab.dataset.screenTab === key;
                    tab.classList.toggle('is-active', active);
                    tab.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                appScreenImgs.forEach((img) => {
                    img.classList.toggle('is-active', img.dataset.screenImg === key);
                });
            };

            appScreenTabs.forEach((tab, idx) => {
                tab.addEventListener('click', () => setAppScreen(tab.dataset.screenTab));
                tab.addEventListener('keydown', (e) => {
                    if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
                    e.preventDefault();
                    const nextIdx = e.key === 'ArrowRight'
                        ? (idx + 1) % appScreenTabs.length
                        : (idx - 1 + appScreenTabs.length) % appScreenTabs.length;
                    appScreenTabs[nextIdx].focus();
                    setAppScreen(appScreenTabs[nextIdx].dataset.screenTab);
                });
            });
        }

        /* Glow kartu UMKM ngikutin kursor */
        document.querySelectorAll('.ucard').forEach(card => {
            card.addEventListener('mousemove', (e) => {
                const r = card.getBoundingClientRect();
                card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
                card.style.setProperty('--my', (e.clientY - r.top) + 'px');
            });
        });
    })();
</script>

<!-- Buku Menu 3D: StPageFlip (MIT) + logika -->
<script src="{{ asset('js/vendor/page-flip.browser.js') }}"></script>
<script src="{{ asset('js/menu-book.js') }}"></script>
<script>
    // Jaring pengaman: bila skrip buku tidak termuat, tampilkan daftar klasik.
    if (!window.djajanMenuBook) document.documentElement.classList.add('mb-failed');
</script>


<script src="{{ asset('js/home-gsap.js') }}"></script>


<link rel="stylesheet" href="https://unpkg.com/maplibre-gl@5.6.1/dist/maplibre-gl.css">
<script src="https://unpkg.com/maplibre-gl@5.6.1/dist/maplibre-gl.js"></script>
<script>
    (() => {
        const mapElement = document.getElementById('village-map');
        if (!mapElement) return;

        const destination = { latitude: -8.1506695, longitude: 113.7019339 };
        const loadMessage = document.getElementById('map-load-message');
        const loadError = document.getElementById('map-load-error');
        const locateButton = document.getElementById('locate-me');
        const locateLabel = document.getElementById('locate-label');
        const distanceText = document.getElementById('map-distance');
        const statusText = document.getElementById('map-status');
        let map;
        let userMarker;

        const showMapError = (message) => {
            loadMessage.classList.add('hidden');
            loadError.classList.remove('hidden');
            loadError.classList.add('flex');
            statusText.textContent = message;
        };

        if (!window.maplibregl) {
            showMapError('Library peta tidak dapat dimuat. Coba buka lokasi melalui Google Maps.');
            return;
        }

        try {
            map = new maplibregl.Map({
                container: mapElement,
                style: 'https://tiles.openfreemap.org/styles/liberty',
                center: [destination.longitude, destination.latitude],
                zoom: 14,
                pitch: 55,
                bearing: -18,
                maxPitch: 60,
                attributionControl: true,
            });
            map.addControl(new maplibregl.NavigationControl({ visualizePitch: true }), 'top-right');
            map.addControl(new maplibregl.ScaleControl({ unit: 'metric' }), 'bottom-left');
        } catch (error) {
            console.error('MapLibre initialization failed:', error);
            showMapError('Peta gagal diinisialisasi pada browser ini.');
            return;
        }

        map.on('error', (event) => {
            if (!map.isStyleLoaded()) showMapError('Peta 3D tidak dapat dimuat. Periksa koneksi internet Anda.');
        });

        map.once('load', () => {
            map.resize();
            loadMessage.classList.add('hidden');
            statusText.textContent = 'Geser peta untuk menjelajah; gunakan kontrol kemiringan untuk melihat bangunan 3D.';

            if (map.getLayer('building-3d')) {
                map.setPaintProperty('building-3d', 'fill-extrusion-color', '#cdd9ce');
                map.setPaintProperty('building-3d', 'fill-extrusion-opacity', 0.88);
            }

            map.addSource('user-route', {
                type: 'geojson',
                data: { type: 'FeatureCollection', features: [] }
            });
            map.addLayer({
                id: 'user-route-casing',
                type: 'line',
                source: 'user-route',
                layout: { 'line-cap': 'round', 'line-join': 'round' },
                paint: { 'line-color': '#ffffff', 'line-width': 8, 'line-opacity': 0.9 }
            });
            map.addLayer({
                id: 'user-route-line',
                type: 'line',
                source: 'user-route',
                layout: { 'line-cap': 'round', 'line-join': 'round' },
                paint: { 'line-color': '#0f623f', 'line-width': 4.5, 'line-opacity': 0.95 }
            });

            const destinationElement = document.createElement('div');
            destinationElement.className = 'map-destination-pin';
            destinationElement.setAttribute('aria-label', 'Lokasi Kreongan Atas');
            new maplibregl.Marker({ element: destinationElement, anchor: 'bottom' })
                .setLngLat([destination.longitude, destination.latitude])
                .setPopup(new maplibregl.Popup({ offset: 24 }).setText('Kreongan Atas, Jemberlor'))
                .addTo(map);
        });

        const formatKm = (meters) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(meters / 1000);
        const formatDuration = (seconds) => {
            const minutes = Math.max(1, Math.round(seconds / 60));
            return minutes >= 60 ? `${Math.floor(minutes / 60)} jam ${minutes % 60} menit` : `${minutes} menit`;
        };

        const straightLineMeters = (first, second) => {
            const radians = (value) => value * Math.PI / 180;
            const latitudeDelta = radians(second.latitude - first.latitude);
            const longitudeDelta = radians(second.longitude - first.longitude);
            const arc = Math.sin(latitudeDelta / 2) ** 2
                + Math.cos(radians(first.latitude)) * Math.cos(radians(second.latitude))
                * Math.sin(longitudeDelta / 2) ** 2;
            return 6371000 * 2 * Math.atan2(Math.sqrt(arc), Math.sqrt(1 - arc));
        };

        const drawLine = (coordinates, dashed = false) => {
            const source = map.getSource('user-route');
            if (!source) return;
            source.setData({
                type: 'FeatureCollection',
                features: [{ type: 'Feature', properties: {}, geometry: { type: 'LineString', coordinates } }]
            });
            map.setPaintProperty('user-route-line', 'line-dasharray', dashed ? [2, 1.5] : [1, 0]);
        };

        const handlePosition = async (position) => {
            const user = {
                latitude: position.coords.latitude,
                longitude: position.coords.longitude
            };
            const userCoordinates = [user.longitude, user.latitude];
            const directDistance = straightLineMeters(user, destination);
            const userElement = document.createElement('div');
            userElement.className = 'map-user-pin';
            userElement.setAttribute('aria-label', 'Lokasi Anda');

            if (userMarker) userMarker.remove();
            userMarker = new maplibregl.Marker({ element: userElement, anchor: 'center' })
                .setLngLat(userCoordinates)
                .setPopup(new maplibregl.Popup({ offset: 14 }).setText('Lokasi Anda'))
                .addTo(map);

            locateButton.disabled = true;
            locateLabel.textContent = 'Menghitung rute...';
            distanceText.textContent = 'Menghitung jarak ke Kreongan Atas...';
            const bounds = [
                [Math.min(user.longitude, destination.longitude), Math.min(user.latitude, destination.latitude)],
                [Math.max(user.longitude, destination.longitude), Math.max(user.latitude, destination.latitude)]
            ];
            map.fitBounds(bounds, {
                padding: window.matchMedia('(max-width: 767px)').matches ? 60 : 90,
                maxZoom: 14,
                duration: 900
            });

            try {
                const coordinates = `${user.longitude},${user.latitude};${destination.longitude},${destination.latitude}`;
                const response = await fetch(`https://router.project-osrm.org/route/v1/driving/${coordinates}?overview=full&geometries=geojson&steps=false`);
                if (!response.ok) throw new Error('Routing service unavailable');
                const result = await response.json();
                const route = result.routes?.[0];
                if (result.code !== 'Ok' || !route) throw new Error('No road route found');

                drawLine(route.geometry.coordinates);
                distanceText.textContent = `Lokasi Anda berjarak sekitar ${formatKm(route.distance)} km melalui jalan raya menuju Kreongan Atas.`;
                statusText.textContent = `Estimasi berkendara: sekitar ${formatDuration(route.duration)}. Rute dihitung oleh OSRM.`;
            } catch (error) {
                drawLine([userCoordinates, [destination.longitude, destination.latitude]], true);
                distanceText.textContent = `Lokasi Anda berjarak sekitar ${formatKm(directDistance)} km garis lurus dari Kreongan Atas.`;
                statusText.textContent = 'Jarak ini bukan jarak perjalanan melalui jalan raya; layanan rute jalan tidak tersedia.';
            } finally {
                locateButton.disabled = false;
                locateLabel.textContent = 'Lokasi Saya';
            }
        };

        locateButton.addEventListener('click', () => {
            if (!window.isSecureContext) {
                statusText.textContent = 'GPS memerlukan koneksi HTTPS atau localhost. Peta tetap dapat digunakan tanpa lokasi.';
                return;
            }
            if (!navigator.geolocation) {
                statusText.textContent = 'Browser ini tidak mendukung lokasi perangkat. Peta tetap dapat digunakan.';
                return;
            }

            locateButton.disabled = true;
            locateLabel.textContent = 'Meminta izin GPS...';
            statusText.textContent = 'Izinkan akses lokasi pada prompt browser untuk menghitung jarak.';
            navigator.geolocation.getCurrentPosition(handlePosition, (error) => {
                locateButton.disabled = false;
                locateLabel.textContent = 'Lokasi Saya';
                const messages = {
                    1: 'Izin lokasi ditolak. Peta tetap dapat digunakan tanpa GPS.',
                    2: 'Lokasi perangkat tidak dapat ditemukan. Periksa pengaturan GPS Anda.',
                    3: 'Permintaan lokasi terlalu lama. Silakan coba lagi.'
                };
                statusText.textContent = messages[error.code] || 'Lokasi tidak tersedia. Silakan coba lagi nanti.';
            }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 });
        });
    })();
</script>

@endpush