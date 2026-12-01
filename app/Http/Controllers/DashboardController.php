<?php

namespace App\Http\Controllers;

use App\Models\AiAnalysis;
use App\Models\Product;
use App\Models\ShopeeOrder;
use App\Models\ShopeeSetting;
use App\Models\StockMutation;
use App\Services\AiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function index()
    {
        $todayStart = today()->startOfDay();
        $todayEnd = today()->endOfDay();

        $metrics = Cache::remember('dashboard_metrics_v1', 30, function () use ($todayStart, $todayEnd) {
            $productStats = Product::selectRaw('
                COUNT(*) as total_products,
                COALESCE(SUM(stock), 0) as total_stock,
                COALESCE(SUM(stock * purchase_price), 0) as total_asset_value,
                SUM(CASE WHEN stock <= safety_stock THEN 1 ELSE 0 END) as low_stock_count,
                SUM(CASE WHEN shopee_item_id IS NOT NULL THEN 1 ELSE 0 END) as shopee_connected_count
            ')->first();

            $todayMutationsCount = StockMutation::whereBetween('created_at', [$todayStart, $todayEnd])->count();

            $todayPrefix = date('ymd');
            $excludedStatuses = ['CANCELLED', 'IN_CANCEL', 'TO_RETURN', 'RETURNED'];

            $todayShopeeStats = ShopeeOrder::whereNotIn('order_status', $excludedStatuses)
                ->where(function ($q) use ($todayStart, $todayEnd, $todayPrefix) {
                    $q->whereBetween('created_at', [$todayStart, $todayEnd])
                        ->orWhere('order_sn', 'like', "{$todayPrefix}%");
                })
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total_amount), 0) as amt')
                ->first();

            $statusStats = ShopeeOrder::selectRaw('order_status, COUNT(*) as cnt, COALESCE(SUM(total_amount), 0) as amt')
                ->groupBy('order_status')
                ->get()
                ->keyBy('order_status');

            $totalShopeeSales = 0.0;
            $totalShopeeOrders = 0;
            foreach ($statusStats as $status => $row) {
                if (! in_array($status, $excludedStatuses, true)) {
                    $totalShopeeOrders += (int) $row->cnt;
                    $totalShopeeSales += (float) $row->amt;
                }
            }

            $sevenDaysAgo = today()->subDays(6)->startOfDay();
            $sevenDaysPrefix = $sevenDaysAgo->format('ymd');

            $mutationAggregates = StockMutation::whereBetween('created_at', [$sevenDaysAgo, $todayEnd])
                ->whereIn('type', ['inbound', 'outbound', 'shopee_sale'])
                ->selectRaw('DATE(created_at) as m_date, type, SUM(qty) as total_qty')
                ->groupBy('m_date', 'type')
                ->get()
                ->groupBy('m_date');

            $shopeeDailyCounts = ShopeeOrder::where('order_sn', '>=', $sevenDaysPrefix)
                ->whereNotIn('order_status', ['CANCELLED', 'IN_CANCEL', 'TO_RETURN'])
                ->selectRaw('SUBSTRING(order_sn, 1, 6) as o_prefix, COUNT(*) as total_orders')
                ->groupBy('o_prefix')
                ->pluck('total_orders', 'o_prefix');

            $chartLabels = [];
            $chartInbound = [];
            $chartOutbound = [];
            $chartShopee = [];

            for ($i = 6; $i >= 0; $i--) {
                $date = today()->subDays($i);
                $dateStr = $date->toDateString();
                $datePrefix = $date->format('ymd');
                $chartLabels[] = $date->translatedFormat('d M');

                $dayData = $mutationAggregates->get($dateStr, collect());

                $chartInbound[] = (int) ($dayData->firstWhere('type', 'inbound')?->total_qty ?? 0);
                $chartOutbound[] = abs((int) ($dayData->firstWhere('type', 'outbound')?->total_qty ?? 0));
                $chartShopee[] = (int) ($shopeeDailyCounts->get($datePrefix) ?? 0);
            }

            $readyToShipOrders = (int) ($statusStats->get('READY_TO_SHIP')?->cnt ?? 0);

            return [
                'totalProducts' => (int) ($productStats->total_products ?? 0),
                'totalStock' => (int) ($productStats->total_stock ?? 0),
                'totalAssetValue' => (float) ($productStats->total_asset_value ?? 0),
                'lowStockCount' => (int) ($productStats->low_stock_count ?? 0),
                'shopeeConnectedCount' => (int) ($productStats->shopee_connected_count ?? 0),
                'todayMutationsCount' => $todayMutationsCount,
                'todayShopeeOrders' => (int) ($todayShopeeStats->cnt ?? 0),
                'todayShopeeSales' => (float) ($todayShopeeStats->amt ?? 0),
                'totalShopeeSales' => $totalShopeeSales,
                'totalShopeeOrders' => $totalShopeeOrders,
                'releasedShopeeSales' => (float) ($statusStats->get('COMPLETED')?->amt ?? 0),
                'escrowShopeeSales' => (float) ($statusStats->get('READY_TO_SHIP')?->amt ?? 0)
                    + (float) ($statusStats->get('PROCESSED')?->amt ?? 0),
                'readyToShipOrders' => $readyToShipOrders,
                'inTransitOrders' => (int) ($statusStats->get('PROCESSED')?->cnt ?? 0),
                'completedShopeeOrders' => (int) ($statusStats->get('COMPLETED')?->cnt ?? 0),
                'activePackingOrders' => $readyToShipOrders,
                'chartLabels' => $chartLabels,
                'chartInbound' => $chartInbound,
                'chartOutbound' => $chartOutbound,
                'chartShopee' => $chartShopee,
            ];
        });

        extract($metrics);

        // AI Daily Intelligence
        $latestAiAnalysis = null;
        if (auth()->check() && (auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('ai_advisor'))) {
            $latestAiAnalysis = AiAnalysis::latest()->first();
            if (! $latestAiAnalysis) {
                try {
                    $latestAiAnalysis = app(AiService::class)->generateSalesAnalysis(auth()->id());
                } catch (\Throwable) {
                    $latestAiAnalysis = null;
                }
            }
        }

        // Recent Mutations & Low Stock Items
        $recentMutations = StockMutation::with('product')->latest()->take(8)->get();
        $lowStockProducts = Product::whereColumn('stock', '<=', 'safety_stock')->orderBy('stock')->take(6)->get();

        $allProducts = Product::where('status', 'active')->select(['id', 'sku', 'name', 'unit', 'stock', 'selling_price'])->orderBy('name')->get();
        $shopeeSetting = ShopeeSetting::current();

        return view('dashboard.index', compact(
            'totalProducts',
            'totalStock',
            'totalAssetValue',
            'lowStockCount',
            'todayMutationsCount',
            'shopeeConnectedCount',
            'todayShopeeOrders',
            'todayShopeeSales',
            'totalShopeeSales',
            'totalShopeeOrders',
            'releasedShopeeSales',
            'escrowShopeeSales',
            'readyToShipOrders',
            'inTransitOrders',
            'completedShopeeOrders',
            'activePackingOrders',
            'recentMutations',
            'lowStockProducts',
            'chartLabels',
            'chartInbound',
            'chartOutbound',
            'chartShopee',
            'allProducts',
            'shopeeSetting',
            'latestAiAnalysis'
        ));
    }

    /**
     * Real-time notifications API endpoint.
     */
    public function notifications(): JsonResponse
    {
        // 1. Pending Orders awaiting packing (READY_TO_SHIP and PROCESSED)
        $activeStatuses = ['READY_TO_SHIP', 'PROCESSED'];

        $pendingOrders = ShopeeOrder::whereIn('order_status', $activeStatuses)
            ->whereDoesntHave('packingRecords', function ($q) {
                $q->where('status', 'completed');
            })
            ->latest('id')
            ->take(8)
            ->get();

        $pendingCount = ShopeeOrder::whereIn('order_status', $activeStatuses)
            ->whereDoesntHave('packingRecords', function ($q) {
                $q->where('status', 'completed');
            })
            ->count();

        // 2. Buyer Cancellations & Return requests (last 48 hours)
        $cancellations = ShopeeOrder::whereIn('order_status', ['CANCELLED', 'IN_CANCEL', 'TO_RETURN', 'RETURNED'])
            ->where('updated_at', '>=', now()->subHours(48))
            ->latest('updated_at')
            ->take(6)
            ->get();

        $cancellationsCount = ShopeeOrder::whereIn('order_status', ['CANCELLED', 'IN_CANCEL', 'TO_RETURN', 'RETURNED'])
            ->where('updated_at', '>=', now()->subHours(48))
            ->count();

        // 3. Low stock items
        $lowStockCount = Product::whereColumn('stock', '<=', 'safety_stock')->count();

        $totalBadge = $pendingCount + $cancellationsCount;

        return response()->json([
            'status' => 'success',
            'total_badge' => $totalBadge,
            'pending_count' => $pendingCount,
            'pending_orders' => $pendingOrders->map(fn ($o) => [
                'id' => $o->id,
                'order_sn' => $o->order_sn,
                'tracking_number' => $o->tracking_number,
                'buyer' => $o->buyer_username,
                'status' => $o->order_status,
                'carrier' => $o->shipping_carrier ?? 'Shopee',
                'time_ago' => $o->created_at ? $o->created_at->diffForHumans(['locale' => 'id']) : 'Baru saja',
                'items_count' => count($o->items_data ?? []),
            ]),
            'cancellations_count' => $cancellationsCount,
            'cancellations' => $cancellations->map(fn ($o) => [
                'id' => $o->id,
                'order_sn' => $o->order_sn,
                'tracking_number' => $o->tracking_number,
                'status' => $o->order_status,
                'buyer' => $o->buyer_username,
                'time_ago' => $o->updated_at ? $o->updated_at->diffForHumans(['locale' => 'id']) : 'Baru saja',
            ]),
            'low_stock_count' => $lowStockCount,
        ]);
    }
}
