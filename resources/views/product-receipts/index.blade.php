@extends('layouts.adminlte')

@section('title', 'Filter Resi Produk')
@section('page_title', 'Filter Resi Produk')

@section('page_actions')
    <div class="d-inline-flex align-items-center flex-wrap" style="gap: 6px;">
        @if(!empty($visibleTrackingNumbers))
            <button type="button" class="btn btn-outline-primary btn-sm font-weight-bold shadow-xs" onclick="copyTrackingNumbers(@js($visibleTrackingNumbers), 'Semua resi yang tampil')">
                <i class="fas fa-copy mr-1"></i> Salin Resi ({{ count($visibleTrackingNumbers) }})
            </button>
        @endif
        @if(auth()->user()->hasPermission('packing_station'))
            <a href="{{ route('packing.index') }}" class="btn btn-danger btn-sm font-weight-bold shadow-xs">
                <i class="fas fa-barcode mr-1"></i> Stasiun Packing
            </a>
        @endif
        <a href="{{ route('product-receipts.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-sync-alt mr-1"></i> Segarkan
        </a>
    </div>
@endsection

@push('styles')
<style>
    .pr-kpi-card {
        border-radius: 10px;
        transition: all 0.2s ease;
        border: 1px solid #e2e8f0;
        text-decoration: none !important;
        display: block;
    }
    .pr-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.06);
    }
    .pr-status-pill {
        border-radius: 20px;
        padding: 6px 14px;
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        transition: all 0.18s ease;
        border: 1.5px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
    }
    .pr-status-pill:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #0f172a;
    }
    .pr-status-pill.active {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff !important;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.25);
    }
    .pr-status-pill.pill-pending {
        border-color: #fcd34d;
        color: #b45309;
    }
    .pr-status-pill.pill-pending:hover {
        background: #fffbeb;
    }
    .pr-status-pill.pill-pending.active {
        background: #d97706;
        border-color: #d97706;
        color: #ffffff !important;
        box-shadow: 0 2px 6px rgba(217, 119, 6, 0.3);
    }
    .pr-status-pill.pill-done {
        border-color: #6ee7b7;
        color: #047857;
    }
    .pr-status-pill.pill-done:hover {
        background: #ecfdf5;
    }
    .pr-status-pill.pill-done.active {
        background: #059669;
        border-color: #059669;
        color: #ffffff !important;
        box-shadow: 0 2px 6px rgba(5, 150, 105, 0.3);
    }
    .pr-status-pill.pill-cancel {
        border-color: #fda4af;
        color: #be123c;
    }
    .pr-status-pill.pill-cancel:hover {
        background: #fff1f2;
    }
    .pr-status-pill.pill-cancel.active {
        background: #e11d48;
        border-color: #e11d48;
        color: #ffffff !important;
        box-shadow: 0 2px 6px rgba(225, 29, 72, 0.3);
    }
    .pr-pill-count {
        background: rgba(15, 23, 42, 0.08);
        color: inherit;
        font-size: 11px;
        padding: 1px 7px;
        border-radius: 12px;
        margin-left: 6px;
        font-weight: 700;
    }
    .pr-status-pill.active .pr-pill-count {
        background: rgba(255, 255, 255, 0.25);
        color: #ffffff;
    }
    .pr-product-list {
        max-height: 680px;
        overflow-y: auto;
    }
    .pr-product-item {
        display: flex;
        align-items: flex-start;
        padding: 10px 12px;
        border-bottom: 1px solid #f1f5f9;
        text-decoration: none !important;
        color: #1e293b;
        transition: background 0.15s ease;
        border-left: 3px solid transparent;
    }
    .pr-product-item:hover {
        background: #f8fafc;
        color: #0f172a;
    }
    .pr-product-item.active {
        background: #eff6ff;
        border-left-color: #2563eb;
    }
    .pr-product-thumb {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        object-fit: cover;
        flex-shrink: 0;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .pr-product-thumb-placeholder {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        flex-shrink: 0;
        background: #f1f5f9;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e2e8f0;
    }
    .pr-group-card {
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #e2e8f0;
    }
    .pr-group-header {
        background: linear-gradient(90deg, #f8fafc 0%, #ffffff 100%);
        border-bottom: 1px solid #e2e8f0;
    }
    .pr-mini-badge {
        font-size: 10.5px;
        padding: 2px 6px;
        border-radius: 6px;
        font-weight: 600;
        display: inline-block;
    }
    .pr-date-chip {
        border-radius: 16px;
        padding: 3px 10px;
        font-size: 11.5px;
        font-weight: 600;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        transition: all 0.15s ease;
    }
    .pr-date-chip:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .pr-date-chip.active {
        background: #1e293b;
        border-color: #1e293b;
        color: #ffffff !important;
    }
    #prVideoModal {
        z-index: 1060 !important;
    }
</style>
@endpush

@section('content')

@php
    $dateParams = array_filter([
        'date_from' => $dateFrom ?: null,
        'date_to' => $dateTo ?: null,
    ]);
    $todayStr = now()->toDateString();
    $yesterdayStr = now()->subDay()->toDateString();
    $last7Str = now()->subDays(6)->toDateString();
    $monthStartStr = now()->startOfMonth()->toDateString();
@endphp

<!-- KPI Summary Cards -->
<div class="row mb-3">
    <div class="col-xl-3 col-lg-6 col-md-6 col-6 mb-2">
        <a href="{{ route('product-receipts.index', $dateParams) }}" class="card shadow-sm border-0 pr-kpi-card h-100 bg-white">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="rounded-circle d-flex align-items-center justify-content-center mr-3 flex-shrink-0" style="width: 44px; height: 44px; background: #eff6ff; color: #2563eb; font-size: 18px;">
                    <i class="fas fa-boxes-stacked"></i>
                </div>
                <div class="min-width-0">
                    <span class="text-xs font-weight-bold text-uppercase text-muted d-block">Total Produk</span>
                    <h3 class="font-weight-bold mb-0 text-dark">{{ number_format($totalProductsCount) }}</h3>
                    <small class="text-muted text-xs d-none d-sm-inline">Produk yang memiliki resi</small>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-lg-6 col-md-6 col-6 mb-2">
        <a href="{{ route('product-receipts.index', array_merge($dateParams, ['status' => 'all'])) }}" class="card shadow-sm border-0 pr-kpi-card h-100 bg-white">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="rounded-circle d-flex align-items-center justify-content-center mr-3 flex-shrink-0" style="width: 44px; height: 44px; background: #f1f5f9; color: #334155; font-size: 18px;">
                    <i class="fas fa-receipt"></i>
                </div>
                <div class="min-width-0">
                    <span class="text-xs font-weight-bold text-uppercase text-muted d-block">Total Resi</span>
                    <h3 class="font-weight-bold mb-0 text-dark">{{ number_format($totalOrdersCount) }}</h3>
                    <small class="text-muted text-xs d-none d-sm-inline">Semua pesanan tercatat</small>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-lg-6 col-md-6 col-6 mb-2">
        <a href="{{ route('product-receipts.index', array_filter(array_merge($dateParams, ['product' => $selectedProductKey ?: null, 'status' => 'belum_proses']))) }}" class="card shadow-sm border-0 pr-kpi-card h-100" style="background: {{ $belumProsesCount > 0 ? '#fffbeb' : '#ffffff' }}; border-color: {{ $belumProsesCount > 0 ? '#fcd34d' : '#e2e8f0' }} !important;">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="rounded-circle d-flex align-items-center justify-content-center mr-3 flex-shrink-0" style="width: 44px; height: 44px; background: #fef3c7; color: #d97706; font-size: 18px;">
                    <i class="fas fa-hourglass-half"></i>
                </div>
                <div class="min-width-0">
                    <span class="text-xs font-weight-bold text-uppercase d-block" style="color: #b45309;">Belum Proses</span>
                    <h3 class="font-weight-bold mb-0" style="color: #92400e;">{{ number_format($belumProsesCount) }}</h3>
                    <small class="text-xs d-none d-sm-inline" style="color: #b45309;">Menunggu packing / proses</small>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-lg-6 col-md-6 col-6 mb-2">
        <a href="{{ route('product-receipts.index', array_filter(array_merge($dateParams, ['product' => $selectedProductKey ?: null, 'status' => 'sudah_selesai']))) }}" class="card shadow-sm border-0 pr-kpi-card h-100 bg-white">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="rounded-circle d-flex align-items-center justify-content-center mr-3 flex-shrink-0" style="width: 44px; height: 44px; background: #ecfdf5; color: #059669; font-size: 18px;">
                    <i class="fas fa-circle-check"></i>
                </div>
                <div class="min-width-0">
                    <span class="text-xs font-weight-bold text-uppercase text-success d-block">Sudah Selesai</span>
                    <h3 class="font-weight-bold mb-0 text-dark">{{ number_format($sudahSelesaiCount) }}</h3>
                    <small class="text-muted text-xs d-none d-sm-inline">Sudah dipacking / selesai</small>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Main Workspace: Product Selector (Left) + Filtered Receipts (Right) -->
<div class="row">
    <!-- Left Column: Daftar Produk (Desktop) -->
    <div class="col-lg-4 col-xl-3 mb-3 d-none d-lg-block">
        <div class="card shadow-sm border-0 mb-0">
            <div class="card-header bg-white py-2 px-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="font-weight-bold text-dark" style="font-size: 13px;">
                        <i class="fas fa-tags text-primary mr-1"></i> Daftar Produk ({{ $totalProductsCount }})
                    </span>
                    @if($selectedProductKey !== '')
                        <a href="{{ route('product-receipts.index', array_filter(array_merge($dateParams, ['status' => $statusFilter !== 'all' ? $statusFilter : null, 'carrier' => $carrierFilter ?: null, 'search' => $searchQuery ?: null]))) }}" class="text-xs font-weight-bold text-primary">
                            Lihat Semua
                        </a>
                    @endif
                </div>
                <div class="input-group input-group-sm">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-light border-right-0"><i class="fas fa-search text-muted"></i></span>
                    </div>
                    <input type="text" id="sidebarProductSearch" class="form-control bg-light border-left-0" placeholder="Cari produk atau SKU..." autocomplete="off">
                </div>
            </div>

            <div class="pr-product-list" id="sidebarProductList">
                <!-- Option: Semua Produk -->
                <a href="{{ route('product-receipts.index', array_filter(array_merge($dateParams, ['status' => $statusFilter !== 'all' ? $statusFilter : null, 'carrier' => $carrierFilter ?: null, 'search' => $searchQuery ?: null]))) }}"
                   class="pr-product-item {{ $selectedProductKey === '' ? 'active' : '' }}"
                   data-product-search="semua produk">
                    <div class="pr-product-thumb-placeholder mr-2" style="background: #eff6ff; color: #2563eb; border-color: #bfdbfe;">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div class="flex-grow-1" style="min-width: 0;">
                        <div class="font-weight-bold text-dark text-sm">Semua Produk</div>
                        <div class="text-xs text-muted mb-1">{{ $totalProductsCount }} produk • {{ $totalOrdersCount }} resi</div>
                        <div class="d-flex flex-wrap" style="gap: 4px;">
                            <span class="pr-mini-badge" style="background: #fef3c7; color: #b45309;">Belum: {{ $belumProsesCount }}</span>
                            <span class="pr-mini-badge" style="background: #d1fae5; color: #047857;">Selesai: {{ $sudahSelesaiCount }}</span>
                        </div>
                    </div>
                </a>

                @forelse($productCatalog as $pItem)
                    @php
                        $isSelected = $selectedProductKey === $pItem['key'];
                        $productUrl = route('product-receipts.index', array_filter(array_merge($dateParams, [
                            'product' => $pItem['key'],
                            'status' => $statusFilter !== 'all' ? $statusFilter : null,
                            'carrier' => $carrierFilter ?: null,
                            'search' => $searchQuery ?: null,
                        ])));
                    @endphp
                    <a href="{{ $productUrl }}"
                       class="pr-product-item {{ $isSelected ? 'active' : '' }}"
                       data-product-search="{{ strtolower($pItem['name'].' '.$pItem['sku']) }}">
                        @if(!empty($pItem['image_url']))
                            <img src="{{ $pItem['image_url'] }}" alt="{{ $pItem['name'] }}" class="pr-product-thumb mr-2" loading="lazy">
                        @else
                            <div class="pr-product-thumb-placeholder mr-2">
                                <i class="fas fa-box"></i>
                            </div>
                        @endif
                        <div class="flex-grow-1" style="min-width: 0;">
                            <div class="font-weight-bold text-dark text-xs" style="line-height: 1.3; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;" title="{{ $pItem['name'] }}">
                                {{ $pItem['name'] }}
                            </div>
                            <div class="text-muted mt-1" style="font-size: 11px;">
                                <span class="font-weight-semibold">{{ $pItem['sku'] }}</span>
                                <span class="mx-1">•</span>
                                <span>{{ $pItem['total_orders'] }} Resi ({{ $pItem['total_qty'] }} Pcs)</span>
                            </div>
                            <div class="d-flex flex-wrap mt-1" style="gap: 4px;">
                                @if($pItem['belum_proses_count'] > 0)
                                    <span class="pr-mini-badge" style="background: #fef3c7; color: #b45309;">Belum: {{ $pItem['belum_proses_count'] }}</span>
                                @endif
                                @if($pItem['sudah_selesai_count'] > 0)
                                    <span class="pr-mini-badge" style="background: #d1fae5; color: #047857;">Selesai: {{ $pItem['sudah_selesai_count'] }}</span>
                                @endif
                                @if($pItem['dibatalkan_count'] > 0)
                                    <span class="pr-mini-badge" style="background: #ffe4e6; color: #be123c;">Batal: {{ $pItem['dibatalkan_count'] }}</span>
                                @endif
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="text-center py-4 px-3 text-muted text-xs">
                        Belum ada data produk dari pesanan.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Right Column: Filter Bar + Daftar Resi per Produk -->
    <div class="col-lg-8 col-xl-9">
        <!-- Context Header & Inner Status Filter Card -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-body p-3">
                <!-- Selected Product Context Banner -->
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom" style="gap: 10px;">
                    @if($selectedProduct)
                        <div class="d-flex align-items-center" style="min-width: 0;">
                            @if(!empty($selectedProduct['image_url']))
                                <img src="{{ $selectedProduct['image_url'] }}" alt="{{ $selectedProduct['name'] }}" class="pr-product-thumb mr-2" style="width: 44px; height: 44px;">
                            @else
                                <div class="pr-product-thumb-placeholder mr-2" style="width: 44px; height: 44px;">
                                    <i class="fas fa-box"></i>
                                </div>
                            @endif
                            <div style="min-width: 0;">
                                <span class="badge badge-primary mb-1" style="font-size: 10px;">Produk Dipilih</span>
                                <h6 class="font-weight-bold text-dark mb-0">{{ $selectedProduct['name'] }}</h6>
                                <small class="text-muted">SKU: <strong>{{ $selectedProduct['sku'] }}</strong> • Total {{ $selectedProduct['total_orders'] }} Resi ({{ $selectedProduct['total_qty'] }} Pcs)</small>
                            </div>
                        </div>
                        <a href="{{ route('product-receipts.index', array_filter(array_merge($dateParams, ['status' => $statusFilter !== 'all' ? $statusFilter : null]))) }}" class="btn btn-xs btn-outline-secondary font-weight-bold">
                            <i class="fas fa-arrow-left mr-1"></i> Semua Produk
                        </a>
                    @else
                        <div>
                            <h6 class="font-weight-bold text-dark mb-0">
                                <i class="fas fa-filter text-primary mr-1"></i> Daftar Resi Dikelompokkan per Produk
                            </h6>
                            <small class="text-muted">
                                Menampilkan <strong>{{ count($displayedGroups) }}</strong> produk • <strong>{{ $displayedReceiptsTotal }}</strong> baris resi ({{ number_format($displayedQtyTotal) }} Pcs)
                                @if($dateFrom !== '' || $dateTo !== '')
                                    <span class="badge badge-dark ml-1">
                                        <i class="far fa-calendar-alt mr-1"></i>
                                        {{ $dateFrom !== '' ? \Carbon\Carbon::parse($dateFrom)->format('d M Y') : '...' }}
                                        —
                                        {{ $dateTo !== '' ? \Carbon\Carbon::parse($dateTo)->format('d M Y') : '...' }}
                                    </span>
                                @endif
                            </small>
                        </div>
                    @endif
                </div>

                <!-- Status Filter Pills (Sudah Selesai / Belum Proses / Dibatalkan) -->
                <div class="mb-3">
                    <div class="text-xs font-weight-bold text-uppercase text-muted mb-2">Filter Status Proses:</div>
                    <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                        @php
                            $baseParams = array_filter(array_merge($dateParams, [
                                'product' => $selectedProductKey ?: null,
                                'carrier' => $carrierFilter ?: null,
                                'search' => $searchQuery ?: null,
                            ]));
                            $nonDateParams = array_filter([
                                'product' => $selectedProductKey ?: null,
                                'status' => $statusFilter !== 'all' ? $statusFilter : null,
                                'carrier' => $carrierFilter ?: null,
                                'search' => $searchQuery ?: null,
                            ]);
                        @endphp

                        <a href="{{ route('product-receipts.index', array_merge($baseParams, ['status' => 'all'])) }}"
                           class="pr-status-pill {{ $statusFilter === 'all' ? 'active' : '' }}">
                            <i class="fas fa-list mr-1"></i> Semua
                            <span class="pr-pill-count">{{ $statusCounts['all'] }}</span>
                        </a>

                        <a href="{{ route('product-receipts.index', array_merge($baseParams, ['status' => 'belum_proses'])) }}"
                           class="pr-status-pill pill-pending {{ $statusFilter === 'belum_proses' ? 'active' : '' }}">
                            <i class="fas fa-hourglass-half mr-1"></i> Belum Proses
                            <span class="pr-pill-count">{{ $statusCounts['belum_proses'] }}</span>
                        </a>

                        <a href="{{ route('product-receipts.index', array_merge($baseParams, ['status' => 'sudah_selesai'])) }}"
                           class="pr-status-pill pill-done {{ $statusFilter === 'sudah_selesai' ? 'active' : '' }}">
                            <i class="fas fa-circle-check mr-1"></i> Sudah Selesai
                            <span class="pr-pill-count">{{ $statusCounts['sudah_selesai'] }}</span>
                        </a>

                        <a href="{{ route('product-receipts.index', array_merge($baseParams, ['status' => 'dibatalkan'])) }}"
                           class="pr-status-pill pill-cancel {{ $statusFilter === 'dibatalkan' ? 'active' : '' }}">
                            <i class="fas fa-ban mr-1"></i> Dibatalkan
                            <span class="pr-pill-count">{{ $statusCounts['dibatalkan'] }}</span>
                        </a>
                    </div>
                </div>

                <!-- Quick Date Preset Chips -->
                <div class="mb-3">
                    <div class="text-xs font-weight-bold text-uppercase text-muted mb-2">Filter Tanggal Cepat:</div>
                    <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                        <a href="{{ route('product-receipts.index', $nonDateParams) }}"
                           class="pr-date-chip {{ $activeDatePreset === 'all' ? 'active' : '' }}">
                            <i class="far fa-calendar mr-1"></i> Semua Tanggal
                        </a>
                        <a href="{{ route('product-receipts.index', array_merge($nonDateParams, ['date_from' => $todayStr, 'date_to' => $todayStr])) }}"
                           class="pr-date-chip {{ $activeDatePreset === 'today' ? 'active' : '' }}">
                            Hari Ini
                        </a>
                        <a href="{{ route('product-receipts.index', array_merge($nonDateParams, ['date_from' => $yesterdayStr, 'date_to' => $yesterdayStr])) }}"
                           class="pr-date-chip {{ $activeDatePreset === 'yesterday' ? 'active' : '' }}">
                            Kemarin
                        </a>
                        <a href="{{ route('product-receipts.index', array_merge($nonDateParams, ['date_from' => $last7Str, 'date_to' => $todayStr])) }}"
                           class="pr-date-chip {{ $activeDatePreset === 'last_7_days' ? 'active' : '' }}">
                            7 Hari Terakhir
                        </a>
                        <a href="{{ route('product-receipts.index', array_merge($nonDateParams, ['date_from' => $monthStartStr, 'date_to' => $todayStr])) }}"
                           class="pr-date-chip {{ $activeDatePreset === 'this_month' ? 'active' : '' }}">
                            Bulan Ini
                        </a>
                    </div>
                </div>

                <!-- Search, Date Range, Product Select, & Ekspedisi Form -->
                <form action="{{ route('product-receipts.index') }}" method="GET">
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                    <div class="row align-items-end">
                        <!-- Product Select Dropdown -->
                        <div class="col-12 col-md-4 mb-2">
                            <label class="text-xs text-muted font-weight-bold mb-1">Produk</label>
                            <select name="product" class="form-control form-control-sm" onchange="this.form.submit()">
                                <option value="">-- Semua Produk ({{ $totalProductsCount }}) --</option>
                                @foreach($productCatalog as $pOption)
                                    <option value="{{ $pOption['key'] }}" {{ $selectedProductKey === $pOption['key'] ? 'selected' : '' }}>
                                        {{ $pOption['name'] }} [{{ $pOption['sku'] }}] ({{ $pOption['total_orders'] }} resi)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Date From -->
                        <div class="col-6 col-md-3 mb-2">
                            <label class="text-xs text-muted font-weight-bold mb-1">Dari Tanggal</label>
                            <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom }}">
                        </div>

                        <!-- Date To -->
                        <div class="col-6 col-md-3 mb-2">
                            <label class="text-xs text-muted font-weight-bold mb-1">Sampai Tanggal</label>
                            <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $dateTo }}">
                        </div>

                        <!-- Carrier Dropdown -->
                        <div class="col-12 col-md-2 mb-2">
                            <label class="text-xs text-muted font-weight-bold mb-1">Ekspedisi</label>
                            <select name="carrier" class="form-control form-control-sm" onchange="this.form.submit()">
                                <option value="">Semua</option>
                                @foreach($carriersList as $cName)
                                    <option value="{{ $cName }}" {{ $carrierFilter === $cName ? 'selected' : '' }}>{{ $cName }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Search Input -->
                        <div class="col-12 col-md-9 mb-2 mb-md-0">
                            <div class="input-group input-group-sm">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted"></i></span>
                                </div>
                                <input type="text" name="search" class="form-control border-left-0"
                                       placeholder="Cari resi, Order SN, produk, SKU, varian, atau pembeli..."
                                       value="{{ $searchQuery }}">
                            </div>
                        </div>

                        <!-- Submit & Reset -->
                        <div class="col-12 col-md-3 d-flex" style="gap: 4px;">
                            <button type="submit" class="btn btn-sm btn-primary btn-block font-weight-bold">
                                <i class="fas fa-filter mr-1"></i> Terapkan
                            </button>
                            @if($selectedProductKey !== '' || $statusFilter !== 'all' || $carrierFilter !== '' || $searchQuery !== '' || $dateFrom !== '' || $dateTo !== '')
                                <a href="{{ route('product-receipts.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Semua Filter">
                                    <i class="fas fa-undo"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Product-Grouped Receipt Cards -->
        @if(empty($displayedGroups))
            <div class="card shadow-sm border-0">
                <div class="card-body text-center py-5 text-muted">
                    <i class="fas fa-box-open fa-3x mb-3 text-secondary"></i>
                    <h6 class="font-weight-bold text-dark">Tidak Ada Resi Produk yang Cocok</h6>
                    <p class="text-sm mb-3">
                        Coba ubah filter status (Belum Proses / Sudah Selesai), pilih produk lain, atau reset kata kunci pencarian.
                    </p>
                    <a href="{{ route('product-receipts.index') }}" class="btn btn-sm btn-outline-primary font-weight-bold">
                        <i class="fas fa-undo mr-1"></i> Reset Filter
                    </a>
                </div>
            </div>
        @else
            @foreach($displayedGroups as $group)
                <div class="card shadow-sm pr-group-card mb-3">
                    <!-- Product Group Header -->
                    <div class="card-header pr-group-header py-2 px-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
                            <div class="d-flex align-items-center" style="min-width: 0; flex: 1;">
                                @if(!empty($group['image_url']))
                                    <img src="{{ $group['image_url'] }}" alt="{{ $group['name'] }}" class="pr-product-thumb mr-2" loading="lazy">
                                @else
                                    <div class="pr-product-thumb-placeholder mr-2">
                                        <i class="fas fa-box"></i>
                                    </div>
                                @endif
                                <div style="min-width: 0;">
                                    <div class="font-weight-bold text-dark" style="font-size: 13.5px; line-height: 1.3;">
                                        @if($selectedProductKey !== $group['key'])
                                            <a href="{{ route('product-receipts.index', array_filter(array_merge($dateParams, ['product' => $group['key'], 'status' => $statusFilter !== 'all' ? $statusFilter : null]))) }}" class="text-dark">
                                                {{ $group['name'] }}
                                            </a>
                                        @else
                                            {{ $group['name'] }}
                                        @endif
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center mt-1" style="gap: 6px; font-size: 11.5px;">
                                        <span class="badge badge-light border text-dark">SKU: {{ $group['sku'] }}</span>
                                        <span class="badge badge-primary">{{ $group['filtered_count'] }} Resi</span>
                                        <span class="badge badge-info">{{ number_format($group['filtered_qty']) }} Pcs</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Quick Per-Product Actions -->
                            <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                                @if($selectedProductKey === '')
                                    <a href="{{ route('product-receipts.index', array_merge($dateParams, ['product' => $group['key'], 'status' => 'belum_proses'])) }}"
                                       class="btn btn-xs {{ $group['belum_proses_count'] > 0 ? 'btn-outline-warning' : 'btn-outline-secondary' }} font-weight-bold"
                                       title="Lihat hanya resi Belum Proses untuk produk ini">
                                        Belum: {{ $group['belum_proses_count'] }}
                                    </a>
                                    <a href="{{ route('product-receipts.index', array_merge($dateParams, ['product' => $group['key'], 'status' => 'sudah_selesai'])) }}"
                                       class="btn btn-xs {{ $group['sudah_selesai_count'] > 0 ? 'btn-outline-success' : 'btn-outline-secondary' }} font-weight-bold"
                                       title="Lihat hanya resi Sudah Selesai untuk produk ini">
                                        Selesai: {{ $group['sudah_selesai_count'] }}
                                    </a>
                                @endif

                                @if(!empty($group['filtered_tracking_numbers']))
                                    <button type="button"
                                            class="btn btn-xs btn-outline-primary font-weight-bold"
                                            onclick="copyTrackingNumbers(@js($group['filtered_tracking_numbers']), @js($group['name']))"
                                            title="Salin semua nomor resi produk ini">
                                        <i class="fas fa-copy mr-1"></i> Salin ({{ count($group['filtered_tracking_numbers']) }})
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Product Receipts Table -->
                    <div class="card-body p-0 table-responsive">
                        @if(empty($group['filtered_receipts']))
                            <div class="text-center py-4 px-3 text-muted">
                                <i class="fas fa-check-double fa-2x mb-2 text-secondary"></i>
                                <div class="font-weight-bold text-dark text-sm">
                                    Tidak ada resi dengan status
                                    @if($statusFilter === 'belum_proses')
                                        "Belum Proses"
                                    @elseif($statusFilter === 'sudah_selesai')
                                        "Sudah Selesai"
                                    @elseif($statusFilter === 'dibatalkan')
                                        "Dibatalkan"
                                    @else
                                        tersebut
                                    @endif
                                    untuk produk ini.
                                </div>
                                <a href="{{ route('product-receipts.index', array_merge($dateParams, ['product' => $group['key'], 'status' => 'all'])) }}" class="btn btn-xs btn-outline-primary mt-2 font-weight-bold">
                                    Tampilkan Semua Status Produk Ini
                                </a>
                            </div>
                        @else
                            <table class="table table-hover table-striped mb-0 text-sm align-middle table-mobile-responsive">
                                <thead class="bg-light text-muted">
                                    <tr>
                                        <th style="width: 230px;">No. Resi & Order SN</th>
                                        <th>Varian & Qty</th>
                                        <th style="width: 170px;">Pembeli & Ekspedisi</th>
                                        <th style="width: 175px;" class="text-center">Status Proses</th>
                                        <th style="width: 130px;" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($group['filtered_receipts'] as $receipt)
                                        @php
                                            /** @var \App\Models\ShopeeOrder $order */
                                            $order = $receipt['order'];
                                            $processInfo = $receipt['process_info'];
                                            $carrierStyle = $order->carrier_style;
                                            $hasVideo = $receipt['has_video'];
                                            $latestPacking = $receipt['latest_packing'];
                                            $resiValue = $order->tracking_number ?: '';
                                        @endphp
                                        <tr>
                                            <!-- No. Resi & Order SN -->
                                            <td>
                                                <div class="d-flex align-items-center mb-1">
                                                    <span class="font-weight-bold text-dark" style="font-family: monospace; font-size: 13px;">
                                                        {{ $resiValue !== '' ? $resiValue : 'Belum ada resi' }}
                                                    </span>
                                                    @if($resiValue !== '')
                                                        <button type="button"
                                                                class="btn btn-link btn-xs text-muted p-0 ml-2"
                                                                onclick="copySingleResi(@js($resiValue))"
                                                                title="Salin Nomor Resi">
                                                            <i class="fas fa-copy"></i>
                                                        </button>
                                                    @endif
                                                </div>
                                                <div class="text-xs text-muted">{{ $order->order_sn }}</div>
                                                <div class="text-xs text-muted">
                                                    <i class="far fa-clock mr-1"></i>{{ $order->created_at?->format('d/m/Y H:i') ?? '-' }}
                                                </div>
                                            </td>

                                            <!-- Varian & Qty -->
                                            <td>
                                                <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                                                    <span class="badge badge-dark font-weight-bold px-2 py-1">
                                                        x{{ $receipt['qty'] }} Pcs
                                                    </span>
                                                    @if(!empty($receipt['variants']))
                                                        @foreach($receipt['variants'] as $variant)
                                                            <span class="badge badge-light border text-dark">{{ $variant }}</span>
                                                        @endforeach
                                                    @else
                                                        <span class="text-muted text-xs">Standar</span>
                                                    @endif
                                                </div>
                                                @if($receipt['other_items_count'] > 0)
                                                    <div class="mt-1">
                                                        <span class="badge badge-info" style="font-size: 10.5px;">
                                                            <i class="fas fa-boxes mr-1"></i> +{{ $receipt['other_items_count'] }} produk lain di resi ini
                                                        </span>
                                                    </div>
                                                @endif
                                            </td>

                                            <!-- Pembeli & Ekspedisi -->
                                            <td>
                                                <div class="font-weight-semibold text-dark text-xs mb-1">
                                                    <i class="fas fa-user-circle text-muted mr-1"></i>{{ $order->buyer_username ?? '-' }}
                                                </div>
                                                <span class="badge py-1 px-2 font-weight-bold"
                                                      style="background-color: {{ $carrierStyle['bg'] }}; color: {{ $carrierStyle['color'] }}; font-size: 10.5px; border-radius: 4px;">
                                                    {{ $carrierStyle['name'] }}
                                                </span>
                                            </td>

                                            <!-- Status Proses -->
                                            <td class="text-center">
                                                <span class="badge badge-{{ $processInfo['badge'] }} px-2 py-1 font-weight-bold text-xs d-inline-block">
                                                    <i class="fas {{ $processInfo['icon'] }} mr-1"></i> {{ $processInfo['label'] }}
                                                </span>
                                                <div class="text-muted mt-1" style="font-size: 11px;">
                                                    {{ $processInfo['detail'] }}
                                                </div>
                                                @if($hasVideo)
                                                    <div class="mt-1">
                                                        <button type="button"
                                                                class="btn btn-xs btn-outline-success py-0 px-2 rounded-pill font-weight-bold"
                                                                onclick="openPrVideoModal(@js([
                                                                    'order_sn' => $order->order_sn,
                                                                    'tracking_number' => $order->tracking_number ?? '-',
                                                                    'video_url' => $latestPacking->video_url,
                                                                    'packer_name' => $latestPacking->packer_name ?? 'Staff Packing',
                                                                    'duration' => $latestPacking->duration_formatted,
                                                                    'packed_at' => $latestPacking->created_at?->format('d/m/Y H:i') ?? '-',
                                                                ]))">
                                                            <i class="fas fa-video mr-1"></i> Video Packing
                                                        </button>
                                                    </div>
                                                @endif
                                            </td>

                                            <!-- Aksi -->
                                            <td class="text-center">
                                                <div class="d-inline-flex align-items-center" style="gap: 4px;">
                                                    @if($receipt['process_status'] === 'belum_proses' && auth()->user()->hasPermission('packing_station'))
                                                        <a href="{{ route('packing.index', ['search' => $resiValue !== '' ? $resiValue : $order->order_sn]) }}"
                                                           class="btn btn-xs btn-primary font-weight-bold shadow-2xs"
                                                           title="Proses Packing Pesanan Ini">
                                                            <i class="fas fa-box-open mr-1"></i> Proses
                                                        </a>
                                                    @endif

                                                    @if(auth()->user()->hasPermission('courier_tracking'))
                                                        <a href="{{ route('courier.index', ['search' => $resiValue !== '' ? $resiValue : $order->order_sn]) }}"
                                                           class="btn btn-xs btn-outline-secondary"
                                                           title="Lihat di Lacak Kurir">
                                                            <i class="fas fa-truck-fast"></i>
                                                        </a>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</div>

<!-- Modal Pemutar Video Packing -->
<div class="modal fade" id="prVideoModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-dark text-white py-2 px-3 border-0">
                <div class="d-flex align-items-center">
                    <span class="badge badge-danger mr-2 px-2 py-1">
                        <i class="fas fa-video mr-1"></i> Video Packing
                    </span>
                    <h6 class="modal-title font-weight-bold mb-0 text-white" id="prVideoModalTitle">Bukti Video Packing</h6>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" onclick="stopPrVideo()">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0 bg-black text-center" style="background-color: #000000;">
                <video id="prVideoPlayer" controls playsinline webkit-playsinline preload="auto" style="max-height: 460px; width: 100%; object-fit: contain; background: #000;"></video>
            </div>
            <div class="modal-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                <div class="text-xs text-muted">
                    <span class="badge badge-secondary mr-1"><i class="fas fa-user mr-1"></i><span id="prVideoPacker">-</span></span>
                    <span class="badge badge-info mr-1"><i class="fas fa-clock mr-1"></i><span id="prVideoDuration">00:00</span></span>
                    <span id="prVideoDate">-</span>
                    <div class="mt-1" id="prVideoResi" style="font-family: monospace;">-</div>
                </div>
                <div>
                    <a id="prVideoDownload" href="#" download class="btn btn-outline-primary btn-sm font-weight-bold mr-1">
                        <i class="fas fa-download mr-1"></i> Unduh
                    </a>
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" onclick="stopPrVideo()">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    function showCopyToast(message) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: message,
                showConfirmButton: false,
                timer: 2000,
                timerProgressBar: true
            });
        } else {
            alert(message);
        }
    }

    function copyTextToClipboard(text, successMsg) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function() {
                showCopyToast(successMsg);
            }).catch(function() {
                fallbackCopyText(text, successMsg);
            });
        } else {
            fallbackCopyText(text, successMsg);
        }
    }

    function fallbackCopyText(text, successMsg) {
        var textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        try {
            document.execCommand('copy');
            showCopyToast(successMsg);
        } catch (e) {}
        document.body.removeChild(textarea);
    }

    function copySingleResi(resi) {
        copyTextToClipboard(resi, 'Resi disalin: ' + resi);
    }

    function copyTrackingNumbers(list, label) {
        if (!Array.isArray(list) || list.length === 0) {
            return;
        }
        copyTextToClipboard(list.join('\n'), list.length + ' nomor resi (' + label + ') disalin');
    }

    function openPrVideoModal(meta) {
        var player = document.getElementById('prVideoPlayer');
        document.getElementById('prVideoModalTitle').textContent = 'Order ' + meta.order_sn;
        document.getElementById('prVideoPacker').textContent = meta.packer_name;
        document.getElementById('prVideoDuration').textContent = meta.duration;
        document.getElementById('prVideoDate').textContent = meta.packed_at;
        document.getElementById('prVideoResi').textContent = 'Resi: ' + meta.tracking_number;
        document.getElementById('prVideoDownload').setAttribute('href', meta.video_url);

        player.src = meta.video_url;
        player.load();
        $('#prVideoModal').modal('show');
    }

    function stopPrVideo() {
        var player = document.getElementById('prVideoPlayer');
        if (player) {
            player.pause();
            player.removeAttribute('src');
            player.load();
        }
    }

    $(document).ready(function() {
        $('#prVideoModal').on('hidden.bs.modal', function() {
            stopPrVideo();
        });

        $('#sidebarProductSearch').on('input', function() {
            var q = $(this).val().toString().toLowerCase().trim();
            $('#sidebarProductList .pr-product-item').each(function() {
                var hay = ($(this).data('product-search') || '').toString();
                if (q === '' || hay === 'semua produk' || hay.indexOf(q) !== -1) {
                    $(this).css('display', 'flex');
                } else {
                    $(this).css('display', 'none');
                }
            });
        });
    });
</script>
@endpush
