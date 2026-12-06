<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Harden database security posture:
     * 1. Add missing tenant/foreign-key indexes to prevent full-table scans and DoS.
     * 2. Enforce unique paid gateway external transaction IDs where supported.
     * 3. Preserve security audit trails across business deletions on PostgreSQL (SET NULL instead of CASCADE).
     * 4. Enable Row Level Security and revoke PUBLIC/Supabase API role privileges on PostgreSQL.
     */
    public function up(): void
    {
        $this->addIndexIfMissing('business_branches', ['business_id'], 'business_branches_business_id_idx');
        $this->addIndexIfMissing('subscriptions', ['business_id', 'status'], 'subscriptions_biz_status_idx');
        $this->addIndexIfMissing('subscription_payments', ['business_id', 'status'], 'subscription_payments_biz_status_idx');
        $this->addIndexIfMissing('product_addons', ['business_id'], 'product_addons_business_id_idx');
        $this->addIndexIfMissing('qr_codes', ['business_id', 'type'], 'qr_codes_biz_type_idx');
        $this->addIndexIfMissing('qr_scan_events', ['business_id', 'scanned_at'], 'qr_scan_events_biz_scanned_idx');
        $this->addIndexIfMissing('pos_sessions', ['business_id', 'status'], 'pos_sessions_biz_status_idx');
        $this->addIndexIfMissing('order_items', ['order_id'], 'order_items_order_id_idx');
        $this->addIndexIfMissing('inventory_movements', ['business_id', 'reference_id'], 'inventory_movements_biz_ref_idx');
        $this->addIndexIfMissing('suppliers', ['business_id'], 'suppliers_business_id_idx');
        $this->addIndexIfMissing('expense_categories', ['business_id'], 'expense_categories_business_id_idx');
        $this->addIndexIfMissing('support_tickets', ['business_id', 'status'], 'support_tickets_biz_status_idx');

        if (DB::getDriverName() === 'pgsql') {
            if (Schema::hasTable('security_logs')) {
                DB::statement('ALTER TABLE security_logs DROP CONSTRAINT IF EXISTS security_logs_business_id_foreign');
                DB::statement('ALTER TABLE security_logs ADD CONSTRAINT security_logs_business_id_foreign FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE SET NULL');
            }

            if (Schema::hasTable('payment_transactions')) {
                DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS payment_tx_unique_paid_ext_idx ON payment_transactions (gateway, external_transaction_id) WHERE external_transaction_id IS NOT NULL AND status = 'paid'");
            }

            // Defense-in-depth for Supabase-hosted PostgreSQL: block PostgREST anon/authenticated roles from reading any table directly.
            DB::unprepared(<<<'SQL'
                DO $$
                DECLARE
                    tbl RECORD;
                    role_name TEXT;
                BEGIN
                    FOR tbl IN
                        SELECT tablename
                        FROM pg_tables
                        WHERE schemaname = 'public'
                    LOOP
                        EXECUTE format('ALTER TABLE public.%I ENABLE ROW LEVEL SECURITY', tbl.tablename);
                    END LOOP;

                    REVOKE ALL ON ALL TABLES IN SCHEMA public FROM PUBLIC;
                    REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM PUBLIC;
                    REVOKE ALL ON ALL FUNCTIONS IN SCHEMA public FROM PUBLIC;

                    FOREACH role_name IN ARRAY ARRAY['anon', 'authenticated']
                    LOOP
                        IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = role_name) THEN
                            EXECUTE format('REVOKE ALL ON ALL TABLES IN SCHEMA public FROM %I', role_name);
                            EXECUTE format('REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM %I', role_name);
                            EXECUTE format('REVOKE ALL ON ALL FUNCTIONS IN SCHEMA public FROM %I', role_name);
                        END IF;
                    END LOOP;
                END
                $$;
            SQL);
        }
    }

    /**
     * Reverse non-destructive index additions where safe.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS payment_tx_unique_paid_ext_idx');
        }

        $indexes = [
            ['business_branches', 'business_branches_business_id_idx'],
            ['subscriptions', 'subscriptions_biz_status_idx'],
            ['subscription_payments', 'subscription_payments_biz_status_idx'],
            ['product_addons', 'product_addons_business_id_idx'],
            ['qr_codes', 'qr_codes_biz_type_idx'],
            ['qr_scan_events', 'qr_scan_events_biz_scanned_idx'],
            ['pos_sessions', 'pos_sessions_biz_status_idx'],
            ['order_items', 'order_items_order_id_idx'],
            ['inventory_movements', 'inventory_movements_biz_ref_idx'],
            ['suppliers', 'suppliers_business_id_idx'],
            ['expense_categories', 'expense_categories_business_id_idx'],
            ['support_tickets', 'support_tickets_biz_status_idx'],
        ];

        foreach ($indexes as [$tableName, $indexName]) {
            if (Schema::hasTable($tableName) && Schema::hasIndex($tableName, $indexName)) {
                Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
                    $table->dropIndex($indexName);
                });
            }
        }
    }

    /**
     * @param  list<string>  $columns
     */
    private function addIndexIfMissing(string $tableName, array $columns, string $indexName): void
    {
        if (! Schema::hasTable($tableName) || Schema::hasIndex($tableName, $indexName)) {
            return;
        }

        foreach ($columns as $column) {
            if (! Schema::hasColumn($tableName, $column)) {
                return;
            }
        }

        Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName): void {
            $table->index($columns, $indexName);
        });
    }
};
