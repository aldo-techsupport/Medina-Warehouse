<?php

namespace App\Http\Controllers;

use App\Models\ShopeeOrder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductReceiptController extends Controller
{
    /**
     * Display product-grouped receipts with process status filtering (Sudah Selesai / Belum Proses).
     */
    public function index(Request $request): View
    {
        $allowedStatuses = ['all', 'perlu_dikirim', 'belum_proses', 'sudah_dipacking', 'sudah_selesai', 'dibatalkan'];
        $statusFilter = (string) $request->input('status', 'all');
        if (! in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = 'all';
        }

        $selectedProductKey = trim((string) $request->input('product', ''));
        $carrierFilter = trim((string) $request->input('carrier', ''));
        $searchQuery = trim((string) $request->input('search', ''));
        $searchLower = Str::lower($searchQuery);

        $dateFromCarbon = $this->parseDateFilter($request->input('date_from'));
        $dateToCarbon = $this->parseDateFilter($request->input('date_to'));

        if ($dateFromCarbon && $dateToCarbon && $dateFromCarbon->gt($dateToCarbon)) {
            [$dateFromCarbon, $dateToCarbon] = [$dateToCarbon, $dateFromCarbon];
        }

        $dateFrom = $dateFromCarbon ? $dateFromCarbon->toDateString() : '';
        $dateTo = $dateToCarbon ? $dateToCarbon->toDateString() : '';
        $activeDatePreset = $this->resolveDatePreset($dateFrom, $dateTo);

        $ordersQuery = ShopeeOrder::query()
            ->select([
                'id',
                'order_sn',
                'tracking_number',
                'shipping_carrier',
                'order_status',
                'logistics_status',
                'total_amount',
                'buyer_username',
                'items_data',
                'created_at',
                'shipped_at',
                'delivered_at',
            ])
            ->with(['packingRecords:id,shopee_order_id,status,packer_name,video_path,video_duration,created_at']);

        if ($dateFromCarbon) {
            $ordersQuery->where('created_at', '>=', $dateFromCarbon->copy()->startOfDay());
        }

        if ($dateToCarbon) {
            $ordersQuery->where('created_at', '<=', $dateToCarbon->copy()->endOfDay());
        }

        $orders = $ordersQuery->latest()->get();

        // Unique carriers for filter dropdown
        $carriersList = $orders
            ->pluck('shipping_carrier')
            ->filter(fn ($carrier) => is_string($carrier) && trim($carrier) !== '')
            ->map(fn (string $carrier) => trim($carrier))
            ->unique()
            ->sort()
            ->values()
            ->all();

        // Global KPI counts (unique orders)
        $totalOrdersCount = $orders->count();
        $perluDikirimCount = 0;
        $belumProsesCount = 0;
        $sudahDipackingCount = 0;
        $sudahSelesaiCount = 0;
        $dibatalkanCount = 0;

        /** @var array<string, array<string, mixed>> $productCatalog */
        $productCatalog = [];

        foreach ($orders as $order) {
            $processStatus = $order->process_status;
            $processInfo = $order->process_status_info;
            $latestPacking = $order->latest_packing_record;
            $hasVideo = $latestPacking !== null && $latestPacking->hasVideo();

            $isPerluDikirim = $order->matchesReceiptStatusFilter('perlu_dikirim');
            $isBelumProses = $order->matchesReceiptStatusFilter('belum_proses');
            $isSudahDipacking = $order->matchesReceiptStatusFilter('sudah_dipacking');
            $isSudahSelesai = $order->matchesReceiptStatusFilter('sudah_selesai');
            $isDibatalkan = $order->matchesReceiptStatusFilter('dibatalkan');

            if ($isPerluDikirim) {
                $perluDikirimCount++;
            }
            if ($isBelumProses) {
                $belumProsesCount++;
            }
            if ($isSudahDipacking) {
                $sudahDipackingCount++;
            }
            if ($isSudahSelesai) {
                $sudahSelesaiCount++;
            }
            if ($isDibatalkan) {
                $dibatalkanCount++;
            }

            $groupedOrderItems = $this->extractOrderProducts($order);
            $distinctProductCountInOrder = count($groupedOrderItems);

            foreach ($groupedOrderItems as $productKey => $itemSummary) {
                if (! isset($productCatalog[$productKey])) {
                    $productCatalog[$productKey] = [
                        'key' => $productKey,
                        'name' => $itemSummary['name'],
                        'sku' => $itemSummary['sku'],
                        'image_url' => $itemSummary['image_url'],
                        'total_orders' => 0,
                        'total_qty' => 0,
                        'perlu_dikirim_count' => 0,
                        'belum_proses_count' => 0,
                        'sudah_dipacking_count' => 0,
                        'sudah_selesai_count' => 0,
                        'dibatalkan_count' => 0,
                        'perlu_dikirim_qty' => 0,
                        'belum_proses_qty' => 0,
                        'sudah_dipacking_qty' => 0,
                        'sudah_selesai_qty' => 0,
                        'dibatalkan_qty' => 0,
                        'receipts' => [],
                    ];
                } elseif (empty($productCatalog[$productKey]['image_url']) && ! empty($itemSummary['image_url'])) {
                    $productCatalog[$productKey]['image_url'] = $itemSummary['image_url'];
                }

                $productCatalog[$productKey]['total_orders']++;
                $productCatalog[$productKey]['total_qty'] += $itemSummary['qty'];

                if ($isPerluDikirim) {
                    $productCatalog[$productKey]['perlu_dikirim_count']++;
                    $productCatalog[$productKey]['perlu_dikirim_qty'] += $itemSummary['qty'];
                }
                if ($isBelumProses) {
                    $productCatalog[$productKey]['belum_proses_count']++;
                    $productCatalog[$productKey]['belum_proses_qty'] += $itemSummary['qty'];
                }
                if ($isSudahDipacking) {
                    $productCatalog[$productKey]['sudah_dipacking_count']++;
                    $productCatalog[$productKey]['sudah_dipacking_qty'] += $itemSummary['qty'];
                }
                if ($isSudahSelesai) {
                    $productCatalog[$productKey]['sudah_selesai_count']++;
                    $productCatalog[$productKey]['sudah_selesai_qty'] += $itemSummary['qty'];
                }
                if ($isDibatalkan) {
                    $productCatalog[$productKey]['dibatalkan_count']++;
                    $productCatalog[$productKey]['dibatalkan_qty'] += $itemSummary['qty'];
                }

                $productCatalog[$productKey]['receipts'][] = [
                    'order' => $order,
                    'qty' => $itemSummary['qty'],
                    'variants' => $itemSummary['variants'],
                    'other_items_count' => max(0, $distinctProductCountInOrder - 1),
                    'process_status' => $processStatus,
                    'process_info' => $processInfo,
                    'is_perlu_dikirim' => $isPerluDikirim,
                    'is_belum_proses' => $isBelumProses,
                    'is_sudah_dipacking' => $isSudahDipacking,
                    'is_sudah_selesai' => $isSudahSelesai,
                    'is_dibatalkan' => $isDibatalkan,
                    'has_video' => $hasVideo,
                    'latest_packing' => $latestPacking,
                ];
            }
        }

        // Sort products: needing shipment first, then unprocessed, then most receipts, then alphabetically
        uasort($productCatalog, function (array $a, array $b): int {
            if ($b['perlu_dikirim_count'] !== $a['perlu_dikirim_count']) {
                return $b['perlu_dikirim_count'] <=> $a['perlu_dikirim_count'];
            }

            if ($b['belum_proses_count'] !== $a['belum_proses_count']) {
                return $b['belum_proses_count'] <=> $a['belum_proses_count'];
            }

            if ($b['total_orders'] !== $a['total_orders']) {
                return $b['total_orders'] <=> $a['total_orders'];
            }

            return strcasecmp($a['name'], $b['name']);
        });

        $totalProductsCount = count($productCatalog);

        $selectedProduct = null;
        if ($selectedProductKey !== '' && isset($productCatalog[$selectedProductKey])) {
            $selectedProduct = $productCatalog[$selectedProductKey];
        } else {
            $selectedProductKey = '';
        }

        // Scope groups to either selected product or all products
        $scopedGroups = $selectedProductKey !== ''
            ? [$selectedProductKey => $productCatalog[$selectedProductKey]]
            : $productCatalog;

        // Calculate contextual status counts (after product, carrier, and search filters; before status filter)
        $statusCounts = [
            'all' => 0,
            'perlu_dikirim' => 0,
            'belum_proses' => 0,
            'sudah_dipacking' => 0,
            'sudah_selesai' => 0,
            'dibatalkan' => 0,
        ];
        $countedOrderIdsByStatus = [
            'all' => [],
            'perlu_dikirim' => [],
            'belum_proses' => [],
            'sudah_dipacking' => [],
            'sudah_selesai' => [],
            'dibatalkan' => [],
        ];

        $displayedGroups = [];
        $displayedReceiptsTotal = 0;
        $displayedQtyTotal = 0;
        $visibleTrackingNumbers = [];
        $previewLimit = 5;
        $perPage = 30;
        $currentPage = max(1, (int) $request->input('page', 1));
        $receiptPaginator = null;

        foreach ($scopedGroups as $key => $group) {
            $matchedBeforeStatus = [];

            foreach ($group['receipts'] as $receipt) {
                /** @var ShopeeOrder $order */
                $order = $receipt['order'];

                if ($carrierFilter !== '' && trim((string) $order->shipping_carrier) !== $carrierFilter) {
                    continue;
                }

                if ($searchLower !== '' && ! $this->matchesSearch($group, $receipt, $searchLower)) {
                    continue;
                }

                $matchedBeforeStatus[] = $receipt;

                $orderId = $order->id;
                $countedOrderIdsByStatus['all'][$orderId] = true;
                if ($receipt['is_perlu_dikirim']) {
                    $countedOrderIdsByStatus['perlu_dikirim'][$orderId] = true;
                }
                if ($receipt['is_belum_proses']) {
                    $countedOrderIdsByStatus['belum_proses'][$orderId] = true;
                }
                if ($receipt['is_sudah_dipacking']) {
                    $countedOrderIdsByStatus['sudah_dipacking'][$orderId] = true;
                }
                if ($receipt['is_sudah_selesai']) {
                    $countedOrderIdsByStatus['sudah_selesai'][$orderId] = true;
                }
                if ($receipt['is_dibatalkan']) {
                    $countedOrderIdsByStatus['dibatalkan'][$orderId] = true;
                }
            }

            $filteredReceipts = array_values(array_filter(
                $matchedBeforeStatus,
                fn (array $receipt): bool => match ($statusFilter) {
                    'perlu_dikirim' => $receipt['is_perlu_dikirim'],
                    'belum_proses' => $receipt['is_belum_proses'],
                    'sudah_dipacking' => $receipt['is_sudah_dipacking'],
                    'sudah_selesai' => $receipt['is_sudah_selesai'],
                    'dibatalkan' => $receipt['is_dibatalkan'],
                    default => true,
                }
            ));

            if (empty($filteredReceipts) && $selectedProductKey === '') {
                continue;
            }

            $groupPerluDikirimCount = 0;
            $groupBelumCount = 0;
            $groupPackingCount = 0;
            $groupSelesaiCount = 0;
            $groupBatalCount = 0;
            $groupFilteredQty = 0;
            $groupTrackingNumbers = [];

            foreach ($filteredReceipts as $receipt) {
                $groupFilteredQty += $receipt['qty'];
                if ($receipt['is_perlu_dikirim']) {
                    $groupPerluDikirimCount++;
                }
                if ($receipt['is_belum_proses']) {
                    $groupBelumCount++;
                }
                if ($receipt['is_sudah_dipacking']) {
                    $groupPackingCount++;
                }
                if ($receipt['is_sudah_selesai']) {
                    $groupSelesaiCount++;
                }
                if ($receipt['is_dibatalkan']) {
                    $groupBatalCount++;
                }

                $resi = trim((string) ($receipt['order']->tracking_number ?? ''));
                if ($resi !== '') {
                    $groupTrackingNumbers[$resi] = true;
                    $visibleTrackingNumbers[$resi] = true;
                }
            }

            $filteredCount = count($filteredReceipts);

            if ($selectedProductKey !== '') {
                $offset = ($currentPage - 1) * $perPage;
                $renderedReceipts = array_slice($filteredReceipts, $offset, $perPage);
                $hasMorePreview = false;

                $receiptPaginator = new LengthAwarePaginator(
                    $renderedReceipts,
                    $filteredCount,
                    $perPage,
                    $currentPage,
                    [
                        'path' => $request->url(),
                        'query' => $request->query(),
                    ]
                );
            } else {
                $renderedReceipts = array_slice($filteredReceipts, 0, $previewLimit);
                $hasMorePreview = $filteredCount > $previewLimit;
            }

            $displayedGroups[$key] = array_merge($group, [
                'filtered_receipts' => $filteredReceipts,
                'rendered_receipts' => $renderedReceipts,
                'has_more_preview' => $hasMorePreview,
                'filtered_count' => $filteredCount,
                'filtered_qty' => $groupFilteredQty,
                'filtered_perlu_dikirim_count' => $groupPerluDikirimCount,
                'filtered_belum_count' => $groupBelumCount,
                'filtered_packing_count' => $groupPackingCount,
                'filtered_selesai_count' => $groupSelesaiCount,
                'filtered_batal_count' => $groupBatalCount,
                'filtered_tracking_numbers' => array_keys($groupTrackingNumbers),
            ]);

            $displayedReceiptsTotal += $filteredCount;
            $displayedQtyTotal += $groupFilteredQty;
        }

        $statusCounts['all'] = count($countedOrderIdsByStatus['all']);
        $statusCounts['perlu_dikirim'] = count($countedOrderIdsByStatus['perlu_dikirim']);
        $statusCounts['belum_proses'] = count($countedOrderIdsByStatus['belum_proses']);
        $statusCounts['sudah_dipacking'] = count($countedOrderIdsByStatus['sudah_dipacking']);
        $statusCounts['sudah_selesai'] = count($countedOrderIdsByStatus['sudah_selesai']);
        $statusCounts['dibatalkan'] = count($countedOrderIdsByStatus['dibatalkan']);

        $visibleTrackingNumbers = array_keys($visibleTrackingNumbers);

        return view('product-receipts.index', compact(
            'productCatalog',
            'displayedGroups',
            'selectedProduct',
            'selectedProductKey',
            'statusFilter',
            'carrierFilter',
            'searchQuery',
            'dateFrom',
            'dateTo',
            'activeDatePreset',
            'carriersList',
            'totalProductsCount',
            'totalOrdersCount',
            'perluDikirimCount',
            'belumProsesCount',
            'sudahDipackingCount',
            'sudahSelesaiCount',
            'dibatalkanCount',
            'statusCounts',
            'displayedReceiptsTotal',
            'displayedQtyTotal',
            'visibleTrackingNumbers',
            'previewLimit',
            'receiptPaginator'
        ));
    }

    /**
     * Safely parse a YYYY-MM-DD date string from query parameters.
     */
    private function parseDateFilter(mixed $value): ?Carbon
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) !== 1) {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $trimmed);
            if ($parsed && $parsed->toDateString() === $trimmed) {
                return $parsed;
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /**
     * Detect which quick date preset matches the current date range.
     */
    private function resolveDatePreset(string $dateFrom, string $dateTo): string
    {
        if ($dateFrom === '' && $dateTo === '') {
            return 'all';
        }

        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $sevenDaysAgo = now()->subDays(6)->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();

        if ($dateFrom === $today && $dateTo === $today) {
            return 'today';
        }

        if ($dateFrom === $yesterday && $dateTo === $yesterday) {
            return 'yesterday';
        }

        if ($dateFrom === $sevenDaysAgo && $dateTo === $today) {
            return 'last_7_days';
        }

        if ($dateFrom === $monthStart && $dateTo === $today) {
            return 'this_month';
        }

        return 'custom';
    }

    /**
     * Extract and normalize products within a single order, deduplicating variants of the same product.
     *
     * @return array<string, array{name: string, sku: string, image_url: ?string, qty: int, variants: array<int, string>}>
     */
    private function extractOrderProducts(ShopeeOrder $order): array
    {
        $items = is_array($order->items_data) ? $order->items_data : [];

        if (empty($items)) {
            return [
                'unmapped' => [
                    'name' => 'Produk Belum Terdata',
                    'sku' => '-',
                    'image_url' => null,
                    'qty' => 1,
                    'variants' => [],
                ],
            ];
        }

        $grouped = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $rawSku = trim((string) ($item['item_sku'] ?? $item['model_sku'] ?? $item['sku'] ?? ''));
            $rawName = trim((string) ($item['item_name'] ?? $item['name'] ?? ''));
            $itemId = $item['item_id'] ?? null;
            $modelName = trim((string) ($item['model_name'] ?? $item['variation'] ?? ''));
            $qty = max(1, (int) ($item['model_quantity_purchased'] ?? $item['qty'] ?? $item['quantity'] ?? 1));
            $imageUrl = ! empty($item['image_url'])
                ? (string) $item['image_url']
                : (! empty($item['image']) ? (string) $item['image'] : null);

            $displayName = $rawName !== '' ? $rawName : ($rawSku !== '' ? $rawSku : 'Produk Tanpa Nama');

            if ($rawSku !== '') {
                $productKey = 'sku:'.Str::lower($rawSku);
            } elseif (! empty($itemId)) {
                $productKey = 'item:'.$itemId;
            } elseif ($rawName !== '') {
                $productKey = 'name:'.md5(Str::lower($rawName));
            } else {
                $productKey = 'unmapped';
            }

            if (! isset($grouped[$productKey])) {
                $grouped[$productKey] = [
                    'name' => $displayName,
                    'sku' => $rawSku !== '' ? $rawSku : '-',
                    'image_url' => $imageUrl,
                    'qty' => 0,
                    'variants' => [],
                ];
            }

            $grouped[$productKey]['qty'] += $qty;

            if ($modelName !== '') {
                $variantLabel = $qty > 1 ? "{$modelName} (x{$qty})" : $modelName;
                if (! in_array($variantLabel, $grouped[$productKey]['variants'], true)) {
                    $grouped[$productKey]['variants'][] = $variantLabel;
                }
            }
        }

        if (empty($grouped)) {
            return [
                'unmapped' => [
                    'name' => 'Produk Belum Terdata',
                    'sku' => '-',
                    'image_url' => null,
                    'qty' => 1,
                    'variants' => [],
                ],
            ];
        }

        return $grouped;
    }

    /**
     * Check whether a product receipt entry matches a lowercase search query.
     *
     * @param  array<string, mixed>  $group
     * @param  array<string, mixed>  $receipt
     */
    private function matchesSearch(array $group, array $receipt, string $searchLower): bool
    {
        /** @var ShopeeOrder $order */
        $order = $receipt['order'];

        $haystack = implode(' ', array_filter([
            $group['name'] ?? '',
            $group['sku'] ?? '',
            implode(' ', $receipt['variants'] ?? []),
            $order->tracking_number ?? '',
            $order->order_sn ?? '',
            $order->buyer_username ?? '',
            $order->shipping_carrier ?? '',
        ]));

        return str_contains(Str::lower($haystack), $searchLower);
    }
}
