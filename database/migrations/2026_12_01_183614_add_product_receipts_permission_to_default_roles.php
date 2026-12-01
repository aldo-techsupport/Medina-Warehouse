<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        $targetSlugs = ['super_admin', 'admin_gudang', 'operator_packing', 'staff_shopee'];

        $roles = DB::table('roles')->whereIn('slug', $targetSlugs)->get();

        foreach ($roles as $role) {
            $permissions = json_decode((string) $role->permissions, true);
            if (! is_array($permissions)) {
                $permissions = [];
            }

            if (! in_array('product_receipts', $permissions, true)) {
                $permissions[] = 'product_receipts';
                DB::table('roles')
                    ->where('id', $role->id)
                    ->update(['permissions' => json_encode(array_values($permissions))]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        $roles = DB::table('roles')->get();

        foreach ($roles as $role) {
            $permissions = json_decode((string) $role->permissions, true);
            if (! is_array($permissions)) {
                continue;
            }

            $updated = array_values(array_filter($permissions, fn (mixed $perm) => $perm !== 'product_receipts'));
            DB::table('roles')
                ->where('id', $role->id)
                ->update(['permissions' => json_encode($updated)]);
        }
    }
};
