<?php

namespace App\Console\Commands;

use App\Models\ShopeeOrder;
use App\Models\ShopeeSetting;
use App\Services\ShopeeService;
use App\Services\StockMutationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ShopeeSyncCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shopee:sync
                            {--orders-days=15 : Rentang hari untuk mengambil pesanan terbaru (1-15 hari)}
                            {--active-days=45 : Rentang hari sapuan pesanan aktif READY_TO_SHIP & PROCESSED (1-60 hari)}
                            {--reconcile-limit=5000 : Batas maksimal pesanan lama yang direkonsiliasi per proses}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronisasi otomatis produk, stok, dan pesanan terbaru dari Shopee Open API v2';

    /**
     * Execute the console command.
     */
    public function handle(ShopeeService $shopeeService, StockMutationService $mutationService): int
    {
        $setting = ShopeeSetting::current();
        if ($setting->hasApiBridge()) {
            $shopeeService->syncGatewayStatus(true);
            $setting->refresh();
        }

        if (! $setting->isConnected()) {
            $this->warn('Shopee Auto-Sync: OpenShopee API / Toko Shopee belum terhubung.');

            return self::SUCCESS;
        }

        $this->info('Memulai sinkronisasi otomatis dengan Shopee...');

        // 1. Pastikan Token Masih Valid (Auto Refresh jika expired)
        $shopeeService->ensureValidToken();

        // 2. Tarik delta terbaru dari buffer OpenShopee API agar tidak ada perubahan yang terlewat
        $deltaResult = $shopeeService->syncDeltaFromGateway($mutationService);
        if (! empty($deltaResult['success'])) {
            $this->line("[OK] Delta Buffer: {$deltaResult['orders_synced']} pesanan, {$deltaResult['products_synced']} produk.");
        }

        // 3. Sinkronkan Produk & Stok dari Shopee ke Gudang
        $this->info('Menarik dan menyelaraskan produk & stok Shopee...');
        $productResult = $shopeeService->pullAndSyncProducts($mutationService);
        if ($productResult['success']) {
            $this->line("[OK] Produk: {$productResult['message']}");
        } else {
            $this->error("[FAIL] Produk: {$productResult['error']}");
        }

        // 4. Sinkronkan Pesanan Terbaru dari Shopee
        $days = min(15, max(1, (int) $this->option('orders-days')));
        $this->info("Menarik pesanan Shopee {$days} hari terakhir...");
        $orderResult = $shopeeService->pullAndSyncOrders($days, $mutationService);
        if ($orderResult['success']) {
            $this->line("[OK] Pesanan: {$orderResult['message']}");
        } else {
            $this->error("[FAIL] Pesanan: {$orderResult['error']}");
        }

        // 5. Sapuan pesanan aktif (READY_TO_SHIP & PROCESSED termasuk pre-order hingga 45 hari)
        $activeDays = min(60, max(1, (int) $this->option('active-days')));
        $activeResult = $shopeeService->syncActiveOrdersIncremental(200, $mutationService, $activeDays);
        if (! empty($activeResult['success'])) {
            $this->line("[OK] Pesanan Aktif ({$activeDays}h): {$activeResult['message']}");
        }

        // 5b. Rekonsiliasi pesanan lama lokal yang statusnya masih READY_TO_SHIP/PROCESSED padahal di Shopee sudah selesai/kirim/batal
        $reconcileLimit = max(100, (int) $this->option('reconcile-limit'));
        $reconcileResult = $shopeeService->reconcileStaleLocalActiveOrders(null, $mutationService, $reconcileLimit);
        if (! empty($reconcileResult['success'])) {
            $staleFound = (int) ($reconcileResult['stale_found'] ?? 0);
            $reconciledCount = (int) ($reconcileResult['reconciled_count'] ?? 0);
            $remainingStale = (int) ($reconcileResult['remaining_stale'] ?? 0);
            $this->line("[OK] Rekonsiliasi Status Lama: ditemukan {$staleFound}, diperbarui {$reconciledCount}, sisa {$remainingStale}.");
        } else {
            $this->warn('[WARN] Rekonsiliasi Status Lama dilewati: '.($reconcileResult['error'] ?? 'Unknown error'));
        }

        // 6. Sinkronkan Status Lacak Kurir & Milestone Pengiriman untuk paket yang aktif
        $this->info('Menyelaraskan status pelacakan kurir (Shopee Logistics API)...');
        $activePackages = ShopeeOrder::whereNotIn('order_status', ['COMPLETED', 'CANCELLED', 'IN_CANCEL', 'RETURNED'])
            ->whereNotNull('tracking_number')
            ->where(function ($q) {
                $q->whereNull('last_tracked_at')
                    ->orWhere('last_tracked_at', '<=', now()->subMinutes(20));
            })
            ->take(15)
            ->get();

        $trackedCount = 0;
        foreach ($activePackages as $pkg) {
            $trackRes = $shopeeService->syncOrderTrackingInfo($pkg);
            if (! empty($trackRes['success'])) {
                $trackedCount++;
            }
        }
        $this->line("[OK] Lacak Kurir: {$trackedCount} paket diperbarui.");

        // 5. Catat waktu sinkronisasi terakhir
        $setting->update([
            'last_synced_at' => now(),
        ]);

        Log::debug('Shopee Auto-Sync Scheduler completed successfully', [
            'products_synced' => $productResult['synced_count'] ?? 0,
            'orders_synced' => $orderResult['synced_count'] ?? 0,
            'packages_tracked' => $trackedCount,
        ]);

        $this->info('Sinkronisasi otomatis Shopee selesai!');

        return self::SUCCESS;
    }
}
