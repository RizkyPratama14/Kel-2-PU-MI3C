<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap &amp; Laporan Transaksi — Admin Digicam Padang</title>

    {{-- Google Fonts: Plus Jakarta Sans --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Tailwind CSS CDN --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        cream: {
                            50: '#FFFDFB',
                            100: '#FAF7F5',
                            200: '#F3ECE7',
                        },
                        blush: {
                            50: '#FFF5F8',
                            100: '#FFE8EF',
                            400: '#FF9AB6',
                            500: '#FF7FA2',
                            600: '#E8658B',
                        },
                    },
                },
            },
        };
    </script>

    {{-- Alpine.js CDN --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-[#FFFDFB] via-[#FAF7F5] to-[#FFF3F7] font-sans text-[#3E2C27] antialiased">

@php
    // Data default untuk preview langsung (dapat ditimpa oleh Controller jika tersedia)
    $defaultPerorangan = [
        [
            'nama' => 'Alivia Ananda',
            'kontak' => '0812-6789-3410',
            'frekuensi' => 5,
            'kamera_terakhir' => 'Canon EOS M50',
            'total_nominal' => 650000,
            'status_pembayaran' => 'Lunas',
        ],
        [
            'nama' => 'Rizky Pratama',
            'kontak' => '0821-7011-8842',
            'frekuensi' => 4,
            'kamera_terakhir' => 'Sony A6400',
            'total_nominal' => 840000,
            'status_pembayaran' => 'Lunas',
        ],
        [
            'nama' => 'Tri Wulan Dari',
            'kontak' => '0852-6344-1920',
            'frekuensi' => 3,
            'kamera_terakhir' => 'Fujifilm X-A5',
            'total_nominal' => 375000,
            'status_pembayaran' => 'DP 50%',
        ],
        [
            'nama' => 'Rahmad Irwanda',
            'kontak' => '0813-7450-2201',
            'frekuensi' => 3,
            'kamera_terakhir' => 'Canon EOS M10',
            'total_nominal' => 300000,
            'status_pembayaran' => 'Lunas',
        ],
        [
            'nama' => 'Ririn Alifia',
            'kontak' => '0831-8112-5461',
            'frekuensi' => 2,
            'kamera_terakhir' => 'Kodak Pixpro FZ55',
            'total_nominal' => 160000,
            'status_pembayaran' => 'Menunggu Verifikasi',
        ],
        [
            'nama' => 'Nadia Putri',
            'kontak' => '0822-8891-4510',
            'frekuensi' => 2,
            'kamera_terakhir' => 'Sony Cyber-shot W320',
            'total_nominal' => 140000,
            'status_pembayaran' => 'Lunas',
        ],
    ];

    $defaultKamera = [
        [
            'nama' => 'Sony A6400',
            'tipe' => 'Mirrorless APS-C 4K',
            'thumbnail' => asset('images/sony-cybershot-w320.jpg'),
            'total_hari' => 14,
            'jumlah_transaksi' => 9,
            'total_pendapatan' => 2100000,
        ],
        [
            'nama' => 'Canon EOS M50',
            'tipe' => 'Mirrorless Vlog Kit',
            'thumbnail' => asset('images/canon-eos-m10.jpg'),
            'total_hari' => 16,
            'jumlah_transaksi' => 11,
            'total_pendapatan' => 1920000,
        ],
        [
            'nama' => 'Fujifilm X-A5',
            'tipe' => 'Mirrorless Retro Compact',
            'thumbnail' => asset('images/placeholder.svg'),
            'total_hari' => 11,
            'jumlah_transaksi' => 7,
            'total_pendapatan' => 1375000,
        ],
        [
            'nama' => 'Canon EOS M10',
            'tipe' => 'Mirrorless Flip Screen',
            'thumbnail' => asset('images/canon-eos-m10.jpg'),
            'total_hari' => 13,
            'jumlah_transaksi' => 10,
            'total_pendapatan' => 1300000,
        ],
        [
            'nama' => 'Kodak Pixpro FZ55',
            'tipe' => 'Digital Pocket Camera',
            'thumbnail' => asset('images/kodak-pixpro-fz55.jpg'),
            'total_hari' => 9,
            'jumlah_transaksi' => 8,
            'total_pendapatan' => 720000,
        ],
        [
            'nama' => 'Sony Cyber-shot W320',
            'tipe' => 'Digicam Vintage CCD',
            'thumbnail' => asset('images/sony-cybershot-w320.jpg'),
            'total_hari' => 10,
            'jumlah_transaksi' => 8,
            'total_pendapatan' => 700000,
        ],
    ];

    $rekapPerorangan = $rekapPerorangan ?? $defaultPerorangan;
    $rekapKamera = $rekapKamera ?? $defaultKamera;

    $pdfExportUrl = \Illuminate\Support\Facades\Route::has('owner.laporan.export-pdf')
        ? route('owner.laporan.export-pdf')
        : '#';
@endphp

<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8"
     x-data="rekapTransaksiApp({
        perorangan: @js($rekapPerorangan),
        kamera: @js($rekapKamera),
        pdfUrl: @js($pdfExportUrl)
     })">

    {{-- Top Breadcrumb / Panel Info --}}
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            @if(\Illuminate\Support\Facades\Route::has('admin.dashboard'))
                <a href="{{ route('admin.dashboard') }}"
                   class="inline-flex items-center gap-1.5 rounded-full border border-[#EAE0DA] bg-white px-3.5 py-1.5 text-xs font-bold text-[#6B554E] shadow-sm transition hover:border-[#FF7FA2] hover:text-[#D94E78]">
                    &larr; Kembali ke Dashboard
                </a>
            @endif
            <div class="inline-flex items-center gap-2 rounded-full border border-[#F3DCE3] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#C94F74] shadow-sm">
                <span class="h-2 w-2 rounded-full bg-[#FF7FA2]"></span>
                Panel Pengelolaan · Digicam Padang
            </div>
        </div>
        <div class="text-xs font-medium text-[#8C746C]">
            Periode Aktif:
            <span class="font-bold text-[#3E2C27]" x-text="periodeLabel"></span>
        </div>
    </div>

    {{-- 1. HEADER & PANEL FILTER LAPORAN (US-2004) --}}
    <section class="mb-6 rounded-2xl border border-[#EFE4DE] bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-[#2E1C15] sm:text-3xl">
                    Rekap &amp; Laporan Transaksi
                </h1>
                <p class="mt-1.5 text-sm text-[#7D665E]">
                    Pantau performa pendapatan rental kamera, rincian penyewa aktif, serta laporan berkala secara terpusat.
                </p>
            </div>

            {{-- Tombol Ekspor Laporan (Pojok Kanan Atas Panel Filter) --}}
            <div class="flex flex-wrap items-center gap-2.5">
                <a :href="buildPdfLink()"
                   @click="handlePdfExport($event)"
                   class="inline-flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100 active:scale-[0.99]">
                    <svg class="h-4 w-4 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-6 4h4" />
                    </svg>
                    Unduh PDF
                </a>

                <button type="button"
                        @click="exportExcel()"
                        class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100 active:scale-[0.99]">
                    <svg class="h-4 w-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18M9 4v16m6-16v16M5 4h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z" />
                    </svg>
                    Unduh Excel
                </button>
            </div>
        </div>

        <hr class="my-5 border-[#F4ECE7]">

        {{-- Filter Periode Cepat & Rentang Tanggal Custom --}}
        <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
            {{-- Filter Periode Cepat (Segmented Control / Pill Buttons) --}}
            <div>
                <span class="mb-2 block text-xs font-bold uppercase tracking-wider text-[#8C746C]">
                    Filter Periode Cepat
                </span>
                <div class="inline-flex rounded-xl border border-[#EFE4DE] bg-[#FAF7F5] p-1">
                    <template x-for="opt in ['harian', 'bulanan', 'tahunan']" :key="opt">
                        <button type="button"
                                @click="setPeriode(opt)"
                                :class="periode === opt
                                    ? 'bg-[#FF7FA2] text-white shadow-sm'
                                    : 'text-[#6B554E] hover:text-[#2E1C15]'"
                                class="rounded-lg px-4 py-2 text-xs font-bold capitalize transition"
                                x-text="opt">
                        </button>
                    </template>
                </div>
            </div>

            {{-- Filter Rentang Tanggal Custom --}}
            <form @submit.prevent="applyDateFilter()"
                  class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:items-end">
                <div>
                    <label for="tanggalMulai" class="mb-1.5 block text-xs font-semibold text-[#6B554E]">
                        Tanggal Mulai
                    </label>
                    <input type="date"
                           id="tanggalMulai"
                           x-model="tanggalMulai"
                           class="w-full rounded-xl border border-[#E9DCD5] bg-[#FFFDFB] px-3.5 py-2 text-sm text-[#3E2C27] focus:border-[#FF7FA2] focus:outline-none focus:ring-2 focus:ring-[#FF7FA2]/25">
                </div>

                <div>
                    <label for="tanggalSelesai" class="mb-1.5 block text-xs font-semibold text-[#6B554E]">
                        Tanggal Selesai
                    </label>
                    <input type="date"
                           id="tanggalSelesai"
                           x-model="tanggalSelesai"
                           class="w-full rounded-xl border border-[#E9DCD5] bg-[#FFFDFB] px-3.5 py-2 text-sm text-[#3E2C27] focus:border-[#FF7FA2] focus:outline-none focus:ring-2 focus:ring-[#FF7FA2]/25">
                </div>

                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#FF7FA2] px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#E8658B] active:scale-[0.99]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    Terapkan Filter
                </button>
            </form>
        </div>

        {{-- Notifikasi Toast Ringan --}}
        <div x-show="toastMessage"
             x-cloak
             x-transition
             class="mt-4 flex items-center justify-between rounded-xl border border-[#FFD1DF] bg-[#FFF5F8] px-4 py-2.5 text-xs font-semibold text-[#B93E63]">
            <span x-text="toastMessage"></span>
            <button type="button" @click="toastMessage = ''" class="ml-3 text-base leading-none">&times;</button>
        </div>
    </section>

    {{-- 2. RINGKASAN METRIK UTAMA (4 SUMMARY CARDS) --}}
    <section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {{-- Card 1: Total Pendapatan --}}
        <div class="rounded-2xl border border-[#EFE4DE] bg-white p-5 shadow-sm transition hover:border-[#FF7FA2]/50">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#8C746C]">Total Pendapatan</p>
                    <p class="mt-2 text-2xl font-extrabold text-[#2E1C15]" x-text="formatRupiah(metrics.pendapatan)"></p>
                </div>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#FFF0F5] text-[#FF7FA2]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-xs text-[#8C746C]">Akumulasi transaksi valid periode terpilih</p>
        </div>

        {{-- Card 2: Total Transaksi Selesai --}}
        <div class="rounded-2xl border border-[#EFE4DE] bg-white p-5 shadow-sm transition hover:border-[#FF7FA2]/50">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#8C746C]">Total Transaksi Selesai</p>
                    <p class="mt-2 text-2xl font-extrabold text-[#2E1C15]" x-text="metrics.transaksi + ' Transaksi'"></p>
                </div>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#FAF7F5] text-[#E8658B]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-xs text-[#8C746C]">Status Disetujui &amp; Selesai dikembalikan</p>
        </div>

        {{-- Card 3: Total Unit Kamera Disewa --}}
        <div class="rounded-2xl border border-[#EFE4DE] bg-white p-5 shadow-sm transition hover:border-[#FF7FA2]/50">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#8C746C]">Total Unit Kamera Disewa</p>
                    <p class="mt-2 text-2xl font-extrabold text-[#2E1C15]" x-text="metrics.unitDisewa + ' Unit / Hari'"></p>
                </div>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#FFF0F5] text-[#FF7FA2]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                        <circle cx="12" cy="13" r="3" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-xs text-[#8C746C]">Total pemakaian unit aktif Digicam Padang</p>
        </div>

        {{-- Card 4: Rata-rata Nilai Transaksi --}}
        <div class="rounded-2xl border border-[#EFE4DE] bg-white p-5 shadow-sm transition hover:border-[#FF7FA2]/50">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#8C746C]">Rata-rata Nilai Transaksi</p>
                    <p class="mt-2 text-2xl font-extrabold text-[#2E1C15]" x-text="formatRupiah(metrics.rataRata)"></p>
                </div>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#FAF7F5] text-[#E8658B]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-xs text-[#8C746C]">Rata-rata nominal per booking terselesaikan</p>
        </div>
    </section>

    {{-- 3. NAVIGASI TAB RINCIAN REKAP (US-2005) & TABEL DATA --}}
    <section class="overflow-hidden rounded-2xl border border-[#EFE4DE] bg-white shadow-sm">
        {{-- Header Tab + Search Bar --}}
        <div class="flex flex-col gap-4 border-b border-[#F2E8E3] bg-[#FFFDFB] px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
            {{-- Tab Buttons --}}
            <div class="flex flex-wrap gap-2" role="tablist" aria-label="Tab Rincian Rekap">
                <button type="button"
                        role="tab"
                        :aria-selected="activeTab === 'perorangan'"
                        @click="switchTab('perorangan')"
                        :class="activeTab === 'perorangan'
                            ? 'bg-[#FF7FA2] text-white border-[#FF7FA2] shadow-sm'
                            : 'bg-white text-[#6B554E] border-[#EAE0DA] hover:border-[#FF7FA2]/60'"
                        class="inline-flex items-center gap-2 rounded-xl border px-4 py-2.5 text-xs font-bold transition sm:text-sm">
                    <span>👤</span>
                    Rincian Perorangan (Penyewa)
                    <span :class="activeTab === 'perorangan' ? 'bg-white/25 text-white' : 'bg-[#FAF7F5] text-[#8C746C]'"
                          class="rounded-full px-2 py-0.5 text-[11px]"
                          x-text="filteredPerorangan.length"></span>
                </button>

                <button type="button"
                        role="tab"
                        :aria-selected="activeTab === 'kamera'"
                        @click="switchTab('kamera')"
                        :class="activeTab === 'kamera'
                            ? 'bg-[#FF7FA2] text-white border-[#FF7FA2] shadow-sm'
                            : 'bg-white text-[#6B554E] border-[#EAE0DA] hover:border-[#FF7FA2]/60'"
                        class="inline-flex items-center gap-2 rounded-xl border px-4 py-2.5 text-xs font-bold transition sm:text-sm">
                    <span>📷</span>
                    Rincian Per Kamera
                    <span :class="activeTab === 'kamera' ? 'bg-white/25 text-white' : 'bg-[#FAF7F5] text-[#8C746C]'"
                          class="rounded-full px-2 py-0.5 text-[11px]"
                          x-text="filteredKamera.length"></span>
                </button>
            </div>

            {{-- Search Bar Cepat --}}
            <div class="relative w-full lg:w-80">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-[#9E8780]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <input type="text"
                       x-model="searchQuery"
                       @input="currentPage = 1"
                       :placeholder="activeTab === 'perorangan' ? 'Cari nama penyewa, WA, atau kamera...' : 'Cari nama atau tipe kamera...'"
                       class="w-full rounded-xl border border-[#E9DCD5] bg-[#FAF7F5] py-2.5 pl-10 pr-9 text-sm text-[#3E2C27] placeholder-[#9E8780] transition focus:border-[#FF7FA2] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#FF7FA2]/25">
                <button type="button"
                        x-show="searchQuery"
                        x-cloak
                        @click="searchQuery = ''; currentPage = 1"
                        class="absolute inset-y-0 right-3 flex items-center text-sm text-[#9E8780] hover:text-[#3E2C27]"
                        aria-label="Hapus pencarian">&times;</button>
            </div>
        </div>

        {{-- TAB 1: RINCIAN PERORANGAN (PENYEWA) --}}
        <div x-show="activeTab === 'perorangan'" x-cloak>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#F2E8E3] text-left text-sm">
                    <thead class="bg-[#FAF7F5] text-xs font-bold uppercase tracking-wider text-[#7D665E]">
                        <tr>
                            <th class="px-5 py-3.5">No</th>
                            <th class="px-5 py-3.5">Nama Penyewa</th>
                            <th class="px-5 py-3.5">No. WhatsApp / Kontak</th>
                            <th class="px-5 py-3.5 text-center">Total Frekuensi Sewa</th>
                            <th class="px-5 py-3.5">Kamera Terakhir Disewa</th>
                            <th class="px-5 py-3.5 text-right">Total Nominal Transaksi</th>
                            <th class="px-5 py-3.5 text-center">Status Pembayaran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F6EFEC] bg-white">
                        <template x-if="paginatedRows.length === 0">
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-sm text-[#8C746C]">
                                    Data penyewa tidak ditemukan untuk kata kunci "<span class="font-semibold" x-text="searchQuery"></span>".
                                </td>
                            </tr>
                        </template>

                        <template x-for="(row, idx) in paginatedRows" :key="row.nama + idx">
                            <tr class="transition hover:bg-[#FFF9FB]">
                                <td class="whitespace-nowrap px-5 py-4 font-semibold text-[#8C746C]"
                                    x-text="((currentPage - 1) * perPage) + idx + 1"></td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#FFE8EF] text-xs font-bold text-[#D94E78]"
                                              x-text="row.nama.charAt(0).toUpperCase()"></span>
                                        <span class="font-bold text-[#2E1C15]" x-text="row.nama"></span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-[#5D4942]" x-text="row.kontak"></td>
                                <td class="whitespace-nowrap px-5 py-4 text-center">
                                    <span class="inline-flex items-center rounded-lg bg-[#FAF7F5] px-2.5 py-1 text-xs font-bold text-[#3E2C27]"
                                          x-text="row.frekuensi + 'x Sewa'"></span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 font-medium text-[#5D4942]" x-text="row.kamera_terakhir"></td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-extrabold text-[#2E1C15]"
                                    x-text="formatRupiah(row.total_nominal)"></td>
                                <td class="whitespace-nowrap px-5 py-4 text-center">
                                    <span :class="statusBadgeClass(row.status_pembayaran)"
                                          class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-bold"
                                          x-text="row.status_pembayaran"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 2: RINCIAN PER KAMERA --}}
        <div x-show="activeTab === 'kamera'" x-cloak>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#F2E8E3] text-left text-sm">
                    <thead class="bg-[#FAF7F5] text-xs font-bold uppercase tracking-wider text-[#7D665E]">
                        <tr>
                            <th class="px-5 py-3.5">No</th>
                            <th class="px-5 py-3.5">Foto / Thumbnail</th>
                            <th class="px-5 py-3.5">Nama &amp; Tipe Kamera</th>
                            <th class="px-5 py-3.5 text-center">Total Hari Disewa</th>
                            <th class="px-5 py-3.5 text-center">Jumlah Transaksi</th>
                            <th class="px-5 py-3.5 text-right">Total Pendapatan Kamera</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F6EFEC] bg-white">
                        <template x-if="paginatedRows.length === 0">
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-sm text-[#8C746C]">
                                    Data kamera tidak ditemukan untuk kata kunci "<span class="font-semibold" x-text="searchQuery"></span>".
                                </td>
                            </tr>
                        </template>

                        <template x-for="(cam, idx) in paginatedRows" :key="cam.nama + idx">
                            <tr class="transition hover:bg-[#FFF9FB]">
                                <td class="whitespace-nowrap px-5 py-4 font-semibold text-[#8C746C]"
                                    x-text="((currentPage - 1) * perPage) + idx + 1"></td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <div class="h-12 w-14 overflow-hidden rounded-xl border border-[#EFE4DE] bg-[#FAF7F5]">
                                        <img :src="cam.thumbnail"
                                             :alt="cam.nama"
                                             class="h-full w-full object-cover"
                                             onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 64 48%22%3E%3Crect width=%2264%22 height=%2248%22 fill=%22%23FAF7F5%22/%3E%3Cpath d=%22M20 18h6l2-3h8l2 3h6a2 2 0 012 2v14a2 2 0 01-2 2H20a2 2 0 01-2-2V20a2 2 0 012-2zm12 13a5 5 0 100-10 5 5 0 000 10z%22 fill=%22%23FF7FA2%22/%3E%3C/svg%3E';">
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="font-bold text-[#2E1C15]" x-text="cam.nama"></div>
                                    <div class="text-xs text-[#8C746C]" x-text="cam.tipe"></div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-center">
                                    <span class="inline-flex items-center rounded-lg bg-[#FFF5F8] px-3 py-1 text-xs font-bold text-[#D94E78]"
                                          x-text="cam.total_hari + ' Hari'"></span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-center font-semibold text-[#5D4942]"
                                    x-text="cam.jumlah_transaksi + ' Transaksi'"></td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-extrabold text-[#2E1C15]"
                                    x-text="formatRupiah(cam.total_pendapatan)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 4. PAGINATION SEDERHANA --}}
        <div class="flex flex-col items-center justify-between gap-3 border-t border-[#F2E8E3] bg-[#FFFDFB] px-5 py-4 sm:flex-row">
            <p class="text-xs font-medium text-[#8C746C]">
                Menampilkan
                <span class="font-bold text-[#2E1C15]" x-text="activeRows.length === 0 ? 0 : ((currentPage - 1) * perPage) + 1"></span>
                –
                <span class="font-bold text-[#2E1C15]" x-text="Math.min(currentPage * perPage, activeRows.length)"></span>
                dari
                <span class="font-bold text-[#2E1C15]" x-text="activeRows.length"></span>
                data
            </p>

            <div class="inline-flex items-center gap-1.5">
                <button type="button"
                        @click="if (currentPage > 1) currentPage--"
                        :disabled="currentPage <= 1"
                        class="rounded-lg border border-[#E9DCD5] bg-white px-3 py-1.5 text-xs font-bold text-[#6B554E] transition hover:border-[#FF7FA2] disabled:cursor-not-allowed disabled:opacity-45">
                    &larr; Prev
                </button>

                <template x-for="page in totalPages" :key="page">
                    <button type="button"
                            @click="currentPage = page"
                            :class="currentPage === page
                                ? 'bg-[#FF7FA2] text-white border-[#FF7FA2]'
                                : 'bg-white text-[#6B554E] border-[#E9DCD5] hover:border-[#FF7FA2]'"
                            class="rounded-lg border px-3 py-1.5 text-xs font-bold transition"
                            x-text="page">
                    </button>
                </template>

                <button type="button"
                        @click="if (currentPage < totalPages) currentPage++"
                        :disabled="currentPage >= totalPages"
                        class="rounded-lg border border-[#E9DCD5] bg-white px-3 py-1.5 text-xs font-bold text-[#6B554E] transition hover:border-[#FF7FA2] disabled:cursor-not-allowed disabled:opacity-45">
                    Next &rarr;
                </button>
            </div>
        </div>
    </section>
</div>

<script>
    function rekapTransaksiApp({ perorangan, kamera, pdfUrl }) {
        return {
            periode: 'bulanan',
            tanggalMulai: new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().slice(0, 10),
            tanggalSelesai: new Date().toISOString().slice(0, 10),
            activeTab: 'perorangan',
            searchQuery: '',
            currentPage: 1,
            perPage: 5,
            toastMessage: '',
            peroranganData: perorangan,
            kameraData: kamera,
            pdfEndpoint: pdfUrl,

            metricsByPeriode: {
                harian: { pendapatan: 480000, transaksi: 4, unitDisewa: 4, rataRata: 120000 },
                bulanan: { pendapatan: 8115000, transaksi: 53, unitDisewa: 73, rataRata: 153113 },
                tahunan: { pendapatan: 64250000, transaksi: 412, unitDisewa: 548, rataRata: 155946 },
            },

            get periodeLabel() {
                if (this.periode === 'custom') {
                    return `${this.tanggalMulai} s/d ${this.tanggalSelesai}`;
                }
                return this.periode.charAt(0).toUpperCase() + this.periode.slice(1);
            },

            get metrics() {
                return this.metricsByPeriode[this.periode] || this.metricsByPeriode.bulanan;
            },

            get filteredPerorangan() {
                const q = this.searchQuery.trim().toLowerCase();
                if (!q) return this.peroranganData;
                return this.peroranganData.filter((item) =>
                    item.nama.toLowerCase().includes(q)
                    || item.kontak.toLowerCase().includes(q)
                    || item.kamera_terakhir.toLowerCase().includes(q)
                    || item.status_pembayaran.toLowerCase().includes(q)
                );
            },

            get filteredKamera() {
                const q = this.searchQuery.trim().toLowerCase();
                if (!q) return this.kameraData;
                return this.kameraData.filter((item) =>
                    item.nama.toLowerCase().includes(q)
                    || item.tipe.toLowerCase().includes(q)
                );
            },

            get activeRows() {
                return this.activeTab === 'perorangan'
                    ? this.filteredPerorangan
                    : this.filteredKamera;
            },

            get totalPages() {
                return Math.max(1, Math.ceil(this.activeRows.length / this.perPage));
            },

            get paginatedRows() {
                const start = (this.currentPage - 1) * this.perPage;
                return this.activeRows.slice(start, start + this.perPage);
            },

            setPeriode(opt) {
                this.periode = opt;
                this.currentPage = 1;
                this.toastMessage = `Menampilkan ringkasan transaksi periode ${this.periodeLabel}.`;
            },

            switchTab(tab) {
                this.activeTab = tab;
                this.currentPage = 1;
            },

            applyDateFilter() {
                if (!this.tanggalMulai || !this.tanggalSelesai) {
                    this.toastMessage = 'Harap isi Tanggal Mulai dan Tanggal Selesai terlebih dahulu.';
                    return;
                }
                if (this.tanggalSelesai < this.tanggalMulai) {
                    this.toastMessage = 'Tanggal Selesai tidak boleh lebih awal dari Tanggal Mulai.';
                    return;
                }
                this.periode = 'custom';
                this.metricsByPeriode.custom = {
                    pendapatan: 4250000,
                    transaksi: 28,
                    unitDisewa: 37,
                    rataRata: 151786,
                };
                this.toastMessage = `Filter diterapkan untuk rentang ${this.tanggalMulai} s/d ${this.tanggalSelesai}.`;
            },

            buildPdfLink() {
                if (!this.pdfEndpoint || this.pdfEndpoint === '#') return '#';
                const params = new URLSearchParams({
                    tanggal_mulai: this.tanggalMulai,
                    tanggal_selesai: this.tanggalSelesai,
                });
                return `${this.pdfEndpoint}?${params.toString()}`;
            },

            handlePdfExport(event) {
                if (!this.pdfEndpoint || this.pdfEndpoint === '#') {
                    event.preventDefault();
                    window.print();
                }
            },

            exportExcel() {
                const rows = this.activeTab === 'perorangan'
                    ? [['No', 'Nama Penyewa', 'Kontak', 'Frekuensi Sewa', 'Kamera Terakhir', 'Total Nominal', 'Status Pembayaran'],
                        ...this.filteredPerorangan.map((r, i) => [i + 1, r.nama, r.kontak, r.frekuensi, r.kamera_terakhir, r.total_nominal, r.status_pembayaran])]
                    : [['No', 'Nama Kamera', 'Tipe', 'Total Hari Disewa', 'Jumlah Transaksi', 'Total Pendapatan'],
                        ...this.filteredKamera.map((c, i) => [i + 1, c.nama, c.tipe, c.total_hari, c.jumlah_transaksi, c.total_pendapatan])];

                const csv = rows.map(r => r.map(v => `"${String(v).replace(/"/g, '""')}"`).join(',')).join('\n');
                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `rekap-${this.activeTab}-digicam-padang.csv`;
                a.click();
                URL.revokeObjectURL(url);
                this.toastMessage = `Laporan ${this.activeTab} berhasil diekspor ke format Excel (CSV).`;
            },

            statusBadgeClass(status) {
                const s = String(status).toLowerCase();
                if (s === 'lunas') {
                    return 'border-emerald-200 bg-emerald-50 text-emerald-700';
                }
                if (s.includes('dp')) {
                    return 'border-[#FFD1DF] bg-[#FFF5F8] text-[#D94E78]';
                }
                return 'border-amber-200 bg-amber-50 text-amber-700';
            },

            formatRupiah(value) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(value || 0));
            },
        };
    }
</script>
</body>
</html>
