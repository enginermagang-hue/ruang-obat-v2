<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Constraint integritas DB-level (Database-Schema.md §12).
     *
     * SQLite tidak mendukung ALTER TABLE ... ADD CONSTRAINT dan tidak punya SIGNAL,
     * sehingga seluruh constraint di bawah hanya dibuat pada driver MySQL/MariaDB.
     * Di SQLite aturan ini ditegakkan di layer aplikasi + test (lihat Tech-Stack §2).
     */
    public function up(): void
    {
        if (! $this->supportsAlterConstraints()) {
            return;
        }

        DB::statement('ALTER TABLE budgets ADD CONSTRAINT budgets_non_negative_ck CHECK (committed >= 0 AND actual >= 0)');
        DB::statement('ALTER TABLE purchase_order_items ADD CONSTRAINT po_items_qty_ck CHECK (qty_base >= 0 AND received_base <= qty_base)');
        DB::statement("ALTER TABLE stock_lots ADD CONSTRAINT stock_lots_non_negative_ck CHECK (qty_on_hand_base >= 0 OR state = 'IN_TRANSIT')");
        DB::statement('ALTER TABLE distribution_items ADD CONSTRAINT distribution_items_received_ck CHECK (qty_received_base IS NULL OR qty_received_base <= qty_issued_base)');
        DB::statement("ALTER TABLE stock_opname_lines ADD CONSTRAINT opname_lines_reason_ck CHECK (reason <> '')");

        DB::statement(<<<'SQL'
            CREATE TRIGGER stock_ledger_no_update
            BEFORE UPDATE ON stock_ledger
            FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'stock_ledger is append-only: UPDATE is forbidden'
        SQL);

        DB::statement(<<<'SQL'
            CREATE TRIGGER stock_ledger_no_delete
            BEFORE DELETE ON stock_ledger
            FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'stock_ledger is append-only: DELETE is forbidden'
        SQL);
    }

    public function down(): void
    {
        if (! $this->supportsAlterConstraints()) {
            return;
        }

        DB::statement('DROP TRIGGER IF EXISTS stock_ledger_no_delete');
        DB::statement('DROP TRIGGER IF EXISTS stock_ledger_no_update');

        DB::statement('ALTER TABLE stock_opname_lines DROP CHECK opname_lines_reason_ck');
        DB::statement('ALTER TABLE distribution_items DROP CHECK distribution_items_received_ck');
        DB::statement('ALTER TABLE stock_lots DROP CHECK stock_lots_non_negative_ck');
        DB::statement('ALTER TABLE purchase_order_items DROP CHECK po_items_qty_ck');
        DB::statement('ALTER TABLE budgets DROP CHECK budgets_non_negative_ck');
    }

    private function supportsAlterConstraints(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }
};
