<?php

use App\Models\PackingRecord;
use App\Models\Role;
use App\Models\ShopeeOrder;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->adminUser = User::where('email', 'admin@medina.com')->first();
});

test('guests are redirected to login and unauthorized roles receive 403', function () {
    $this->get(route('product-receipts.index'))
        ->assertRedirect(route('login'));

    $restrictedRole = Role::create([
        'name' => 'No Receipt Access',
        'slug' => 'no_receipt_access',
        'permissions' => ['dashboard'],
    ]);

    $restrictedUser = User::create([
        'name' => 'Restricted User',
        'username' => 'restricted_user',
        'email' => 'restricted@medina.com',
        'password' => Hash::make('password'),
        'role_id' => $restrictedRole->id,
        'status' => 'active',
    ]);

    $this->actingAs($restrictedUser)
        ->get(route('product-receipts.index'))
        ->assertStatus(403);
});

test('authorized users see the product receipt filter menu and grouped product receipts', function () {
    ShopeeOrder::create([
        'order_sn' => 'ORD-PROD-A-001',
        'tracking_number' => 'SPX-PROD-A-001',
        'shipping_carrier' => 'SPX Express',
        'order_status' => 'READY_TO_SHIP',
        'total_amount' => 150000,
        'buyer_username' => 'buyer_a',
        'items_data' => [
            [
                'item_id' => 1001,
                'item_sku' => 'SKU-PROD-A',
                'item_name' => 'Produk A Gamis Premium',
                'model_name' => 'Hitam Size M',
                'model_quantity_purchased' => 2,
            ],
        ],
    ]);

    ShopeeOrder::create([
        'order_sn' => 'ORD-PROD-B-001',
        'tracking_number' => 'JNT-PROD-B-001',
        'shipping_carrier' => 'J&T Express',
        'order_status' => 'PROCESSED',
        'total_amount' => 95000,
        'buyer_username' => 'buyer_b',
        'items_data' => [
            [
                'item_id' => 1002,
                'item_sku' => 'SKU-PROD-B',
                'item_name' => 'Produk B Hijab Voal',
                'model_name' => 'Navy',
                'model_quantity_purchased' => 1,
            ],
        ],
    ]);

    $response = $this->actingAs($this->adminUser)->get(route('product-receipts.index'));

    $response->assertStatus(200)
        ->assertSee('Filter Resi Produk')
        ->assertSee('Perlu Dikirim')
        ->assertSee('Belum Diproses')
        ->assertSee('Sudah Dipacking')
        ->assertSee('Sudah Dikirim / Selesai')
        ->assertSee('Dibatalkan')
        ->assertSee('Produk A Gamis Premium')
        ->assertSee('SPX-PROD-A-001')
        ->assertSee('Produk B Hijab Voal')
        ->assertSee('JNT-PROD-B-001');
});

test('it filters receipts by selected product and all process statuses (perlu dikirim, belum diproses, sudah dipacking, sudah dikirim/selesai, dibatalkan)', function () {
    // Produk A - Belum Diproses (READY_TO_SHIP, belum dipacking)
    ShopeeOrder::create([
        'order_sn' => 'ORD-A-BELUM',
        'tracking_number' => 'RESI-A-BELUM-01',
        'shipping_carrier' => 'SPX Express',
        'order_status' => 'READY_TO_SHIP',
        'total_amount' => 120000,
        'buyer_username' => 'pembeli_belum',
        'items_data' => [
            [
                'item_sku' => 'SKU-A-TEST',
                'item_name' => 'Produk A Kemeja',
                'model_quantity_purchased' => 1,
            ],
        ],
    ]);

    // Produk A - UNPAID (must NOT leak into belum_proses or perlu_dikirim)
    ShopeeOrder::create([
        'order_sn' => 'ORD-A-UNPAID',
        'tracking_number' => 'RESI-A-UNPAID-01',
        'shipping_carrier' => 'SPX Express',
        'order_status' => 'UNPAID',
        'total_amount' => 120000,
        'buyer_username' => 'pembeli_unpaid',
        'items_data' => [
            [
                'item_sku' => 'SKU-A-TEST',
                'item_name' => 'Produk A Kemeja',
                'model_quantity_purchased' => 1,
            ],
        ],
    ]);

    // Produk A - Perlu Dikirim (PROCESSED di Shopee, belum dipacking)
    ShopeeOrder::create([
        'order_sn' => 'ORD-A-PROCESSED',
        'tracking_number' => 'RESI-A-PROCESSED-01',
        'shipping_carrier' => 'SPX Express',
        'order_status' => 'PROCESSED',
        'total_amount' => 120000,
        'buyer_username' => 'pembeli_processed',
        'items_data' => [
            [
                'item_sku' => 'SKU-A-TEST',
                'item_name' => 'Produk A Kemeja',
                'model_quantity_purchased' => 1,
            ],
        ],
    ]);

    // Produk A - Sudah Dipacking (completed PackingRecord, belum dikirim kurir -> tetap masuk perlu_dikirim & sudah_dipacking)
    $packedOrder = ShopeeOrder::create([
        'order_sn' => 'ORD-A-PACKED',
        'tracking_number' => 'RESI-A-PACKED-01',
        'shipping_carrier' => 'SPX Express',
        'order_status' => 'PROCESSED',
        'total_amount' => 120000,
        'buyer_username' => 'pembeli_packed',
        'items_data' => [
            [
                'item_sku' => 'SKU-A-TEST',
                'item_name' => 'Produk A Kemeja',
                'model_quantity_purchased' => 1,
            ],
        ],
    ]);
    PackingRecord::create([
        'order_sn' => $packedOrder->order_sn,
        'tracking_number' => $packedOrder->tracking_number,
        'shopee_order_id' => $packedOrder->id,
        'status' => 'completed',
        'packer_name' => 'Siti Packer',
        'video_path' => 'packing_videos/sample.mp4',
        'video_duration' => 30,
    ]);

    // Produk A - Sudah Dikirim / Selesai (via COMPLETED status)
    ShopeeOrder::create([
        'order_sn' => 'ORD-A-COMPLETED',
        'tracking_number' => 'RESI-A-SELESAI-02',
        'shipping_carrier' => 'J&T Express',
        'order_status' => 'COMPLETED',
        'logistics_status' => 'LOGISTICS_DELIVERED',
        'total_amount' => 120000,
        'buyer_username' => 'pembeli_selesai',
        'items_data' => [
            [
                'item_sku' => 'SKU-A-TEST',
                'item_name' => 'Produk A Kemeja',
                'model_quantity_purchased' => 2,
            ],
        ],
    ]);

    // Produk A - Dibatalkan (even if it had a prior completed packing record, must stay dibatalkan)
    $cancelledOrder = ShopeeOrder::create([
        'order_sn' => 'ORD-A-CANCEL',
        'tracking_number' => 'RESI-A-BATAL-01',
        'shipping_carrier' => 'SPX Express',
        'order_status' => 'CANCELLED',
        'total_amount' => 120000,
        'buyer_username' => 'pembeli_batal',
        'items_data' => [
            [
                'item_sku' => 'SKU-A-TEST',
                'item_name' => 'Produk A Kemeja',
                'model_quantity_purchased' => 1,
            ],
        ],
    ]);
    PackingRecord::create([
        'order_sn' => $cancelledOrder->order_sn,
        'tracking_number' => $cancelledOrder->tracking_number,
        'shopee_order_id' => $cancelledOrder->id,
        'status' => 'completed',
        'packer_name' => 'Siti Packer',
    ]);

    // Produk B - Belum Diproses (should NOT appear when filtering Produk A)
    ShopeeOrder::create([
        'order_sn' => 'ORD-B-BELUM',
        'tracking_number' => 'RESI-B-BELUM-99',
        'shipping_carrier' => 'SPX Express',
        'order_status' => 'READY_TO_SHIP',
        'total_amount' => 80000,
        'buyer_username' => 'pembeli_produk_b',
        'items_data' => [
            [
                'item_sku' => 'SKU-B-TEST',
                'item_name' => 'Produk B Celana',
                'model_quantity_purchased' => 1,
            ],
        ],
    ]);

    // 1. Filter Produk A + Perlu Dikirim (READY_TO_SHIP + PROCESSED not yet shipped/cancelled)
    $this->actingAs($this->adminUser)
        ->get(route('product-receipts.index', [
            'product' => 'sku:sku-a-test',
            'status' => 'perlu_dikirim',
        ]))
        ->assertStatus(200)
        ->assertSee('RESI-A-BELUM-01')
        ->assertSee('RESI-A-PROCESSED-01')
        ->assertSee('RESI-A-PACKED-01')
        ->assertDontSee('RESI-A-SELESAI-02')
        ->assertDontSee('RESI-A-BATAL-01')
        ->assertDontSee('RESI-B-BELUM-99');

    // 2. Filter Produk A + Belum Diproses (Option A: READY_TO_SHIP unpacked only)
    $this->actingAs($this->adminUser)
        ->get(route('product-receipts.index', [
            'product' => 'sku:sku-a-test',
            'status' => 'belum_proses',
        ]))
        ->assertStatus(200)
        ->assertSee('RESI-A-BELUM-01')
        ->assertDontSee('RESI-A-UNPAID-01')
        ->assertDontSee('RESI-A-PROCESSED-01')
        ->assertDontSee('RESI-A-PACKED-01')
        ->assertDontSee('RESI-A-SELESAI-02')
        ->assertDontSee('RESI-A-BATAL-01')
        ->assertDontSee('RESI-B-BELUM-99');

    // 3. Filter Produk A + Sudah Dipacking (completed PackingRecord, non-cancelled)
    $this->actingAs($this->adminUser)
        ->get(route('product-receipts.index', [
            'product' => 'sku:sku-a-test',
            'status' => 'sudah_dipacking',
        ]))
        ->assertStatus(200)
        ->assertSee('RESI-A-PACKED-01')
        ->assertDontSee('RESI-A-BELUM-01')
        ->assertDontSee('RESI-A-PROCESSED-01')
        ->assertDontSee('RESI-A-SELESAI-02')
        ->assertDontSee('RESI-A-BATAL-01')
        ->assertDontSee('RESI-B-BELUM-99');

    // 4. Filter Produk A + Sudah Dikirim / Selesai (SHIPPED / TO_CONFIRM_RECEIVE / COMPLETED)
    $this->actingAs($this->adminUser)
        ->get(route('product-receipts.index', [
            'product' => 'sku:sku-a-test',
            'status' => 'sudah_selesai',
        ]))
        ->assertStatus(200)
        ->assertSee('RESI-A-SELESAI-02')
        ->assertDontSee('RESI-A-BELUM-01')
        ->assertDontSee('RESI-A-PROCESSED-01')
        ->assertDontSee('RESI-A-PACKED-01')
        ->assertDontSee('RESI-A-BATAL-01')
        ->assertDontSee('RESI-B-BELUM-99');

    // 5. Filter Produk A + Dibatalkan
    $this->actingAs($this->adminUser)
        ->get(route('product-receipts.index', [
            'product' => 'sku:sku-a-test',
            'status' => 'dibatalkan',
        ]))
        ->assertStatus(200)
        ->assertSee('RESI-A-BATAL-01')
        ->assertDontSee('RESI-A-BELUM-01')
        ->assertDontSee('RESI-A-PROCESSED-01')
        ->assertDontSee('RESI-A-PACKED-01')
        ->assertDontSee('RESI-A-SELESAI-02')
        ->assertDontSee('RESI-B-BELUM-99');
});

test('it handles multi-product orders, variant deduplication, search, and carrier filters', function () {
    // Single order containing 2 variants of Produk A + 1 variant of Produk B
    ShopeeOrder::create([
        'order_sn' => 'ORD-MULTI-001',
        'tracking_number' => 'RESI-MULTI-001',
        'shipping_carrier' => 'SiCepat Ekspres',
        'order_status' => 'READY_TO_SHIP',
        'total_amount' => 300000,
        'buyer_username' => 'buyer_multi',
        'items_data' => [
            [
                'item_sku' => 'SKU-MULTI-A',
                'item_name' => 'Produk Multi A',
                'model_name' => 'Merah M',
                'model_quantity_purchased' => 1,
            ],
            [
                'item_sku' => 'SKU-MULTI-A',
                'item_name' => 'Produk Multi A',
                'model_name' => 'Biru L',
                'model_quantity_purchased' => 2,
            ],
            [
                'item_sku' => 'SKU-MULTI-B',
                'item_name' => 'Produk Multi B',
                'model_name' => 'All Size',
                'model_quantity_purchased' => 1,
            ],
        ],
    ]);

    // Filtering Produk Multi A shows merged qty x3 Pcs and indicator for +1 produk lain
    $this->actingAs($this->adminUser)
        ->get(route('product-receipts.index', [
            'product' => 'sku:sku-multi-a',
            'carrier' => 'SiCepat Ekspres',
            'search' => 'RESI-MULTI-001',
        ]))
        ->assertStatus(200)
        ->assertSee('RESI-MULTI-001')
        ->assertSee('x3 Pcs')
        ->assertSee('Merah M')
        ->assertSee('Biru L (x2)')
        ->assertSee('+1 produk lain di resi ini');

    // Invalid status parameter gracefully falls back to all
    $this->actingAs($this->adminUser)
        ->get(route('product-receipts.index', [
            'product' => 'sku:sku-multi-b',
            'status' => 'invalid_status_value',
        ]))
        ->assertStatus(200)
        ->assertSee('RESI-MULTI-001');
});

test('it filters product receipts by date range combined with product and process status', function () {
    $oldOrder = ShopeeOrder::create([
        'order_sn' => 'ORD-DATE-OLD',
        'tracking_number' => 'RESI-DATE-OLD',
        'shipping_carrier' => 'SPX Express',
        'order_status' => 'READY_TO_SHIP',
        'total_amount' => 100000,
        'buyer_username' => 'buyer_old',
        'items_data' => [
            ['item_sku' => 'SKU-DATE-A', 'item_name' => 'Produk Tanggal A', 'model_quantity_purchased' => 1],
        ],
    ]);
    $oldOrder->forceFill(['created_at' => Carbon::parse('2026-11-01 10:00:00')])->save();

    $midOrder = ShopeeOrder::create([
        'order_sn' => 'ORD-DATE-MID',
        'tracking_number' => 'RESI-DATE-MID-PENDING',
        'shipping_carrier' => 'SPX Express',
        'order_status' => 'READY_TO_SHIP',
        'total_amount' => 100000,
        'buyer_username' => 'buyer_mid',
        'items_data' => [
            ['item_sku' => 'SKU-DATE-A', 'item_name' => 'Produk Tanggal A', 'model_quantity_purchased' => 1],
        ],
    ]);
    $midOrder->forceFill(['created_at' => Carbon::parse('2026-11-10 14:30:00')])->save();

    $midDoneOrder = ShopeeOrder::create([
        'order_sn' => 'ORD-DATE-MID-DONE',
        'tracking_number' => 'RESI-DATE-MID-DONE',
        'shipping_carrier' => 'SPX Express',
        'order_status' => 'SHIPPED',
        'total_amount' => 100000,
        'buyer_username' => 'buyer_mid_done',
        'items_data' => [
            ['item_sku' => 'SKU-DATE-A', 'item_name' => 'Produk Tanggal A', 'model_quantity_purchased' => 1],
        ],
    ]);
    $midDoneOrder->forceFill(['created_at' => Carbon::parse('2026-11-12 09:15:00')])->save();

    $newOrder = ShopeeOrder::create([
        'order_sn' => 'ORD-DATE-NEW',
        'tracking_number' => 'RESI-DATE-NEW',
        'shipping_carrier' => 'SPX Express',
        'order_status' => 'READY_TO_SHIP',
        'total_amount' => 100000,
        'buyer_username' => 'buyer_new',
        'items_data' => [
            ['item_sku' => 'SKU-DATE-A', 'item_name' => 'Produk Tanggal A', 'model_quantity_purchased' => 1],
        ],
    ]);
    $newOrder->forceFill(['created_at' => Carbon::parse('2026-11-25 18:00:00')])->save();

    // Date range 2026-11-05 to 2026-11-15 with status=belum_proses shows only RESI-DATE-MID-PENDING
    $this->actingAs($this->adminUser)
        ->get(route('product-receipts.index', [
            'product' => 'sku:sku-date-a',
            'date_from' => '2026-11-05',
            'date_to' => '2026-11-15',
            'status' => 'belum_proses',
        ]))
        ->assertStatus(200)
        ->assertSee('RESI-DATE-MID-PENDING')
        ->assertDontSee('RESI-DATE-MID-DONE')
        ->assertDontSee('RESI-DATE-OLD')
        ->assertDontSee('RESI-DATE-NEW');

    // Reversed dates (date_from > date_to) are swapped gracefully
    $this->actingAs($this->adminUser)
        ->get(route('product-receipts.index', [
            'date_from' => '2026-11-15',
            'date_to' => '2026-11-05',
            'status' => 'sudah_selesai',
        ]))
        ->assertStatus(200)
        ->assertSee('RESI-DATE-MID-DONE')
        ->assertDontSee('RESI-DATE-MID-PENDING')
        ->assertDontSee('RESI-DATE-OLD')
        ->assertDontSee('RESI-DATE-NEW');

    // Invalid date inputs are ignored cleanly without error
    $this->actingAs($this->adminUser)
        ->get(route('product-receipts.index', [
            'date_from' => 'not-a-date',
            'date_to' => '2026-99-99',
        ]))
        ->assertStatus(200)
        ->assertSee('RESI-DATE-OLD')
        ->assertSee('RESI-DATE-NEW');
});

test('it previews up to 5 receipts per product in all-products view and displays all receipts when focusing one product', function () {
    for ($i = 1; $i <= 7; $i++) {
        ShopeeOrder::create([
            'order_sn' => "ORD-BULK-00{$i}",
            'tracking_number' => "RESI-BULK-00{$i}",
            'shipping_carrier' => 'SPX Express',
            'order_status' => 'READY_TO_SHIP',
            'total_amount' => 100000,
            'buyer_username' => "buyer_{$i}",
            'items_data' => [
                ['item_sku' => 'SKU-BULK-1', 'item_name' => 'Produk Etalase Ramai', 'model_quantity_purchased' => 1],
            ],
        ]);
    }

    // All-products view renders mobile picker and caps inline preview at 5 with "Lihat Semua 7 Resi" CTA
    $this->actingAs($this->adminUser)
        ->get(route('product-receipts.index'))
        ->assertStatus(200)
        ->assertSee('Pilih Produk')
        ->assertSee('Produk Etalase Ramai')
        ->assertSee('Lihat Semua 7 Resi');

    // Focusing the specific product shows all 7 receipts
    $this->actingAs($this->adminUser)
        ->get(route('product-receipts.index', ['product' => 'sku:sku-bulk-1']))
        ->assertStatus(200)
        ->assertSee('RESI-BULK-001')
        ->assertSee('RESI-BULK-007')
        ->assertDontSee('Lihat Semua 7 Resi');
});
