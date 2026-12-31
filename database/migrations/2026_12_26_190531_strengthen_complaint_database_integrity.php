<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('complaint_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')
                ->constrained('complaints')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('action', 40);
            $table->string('old_status', 20)->nullable();
            $table->string('new_status', 20)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['complaint_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('complaints', function (Blueprint $table) {
            $table->index(
                ['user_id', 'status', 'created_at'],
                'complaints_user_status_created_at_index',
            );
        });

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_complaints_after_insert
AFTER INSERT ON complaints
FOR EACH ROW
BEGIN
    INSERT INTO complaint_audit_logs
        (complaint_id, user_id, action, old_status, new_status, note, created_at)
    VALUES
        (NEW.id, NEW.user_id, 'created', NULL, NEW.status, 'Pengaduan dibuat', NOW());
END
SQL);

            DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_complaints_after_update
AFTER UPDATE ON complaints
FOR EACH ROW
BEGIN
    IF NOT (OLD.status <=> NEW.status) THEN
        INSERT INTO complaint_audit_logs
            (complaint_id, user_id, action, old_status, new_status, note, created_at)
        VALUES
            (NEW.id, NEW.user_id, 'status_changed', OLD.status, NEW.status, 'Status pengaduan diperbarui', NOW());
    END IF;
END
SQL);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_complaints_after_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_complaints_after_insert');
        }

        Schema::table('complaints', function (Blueprint $table) {
            $table->dropIndex('complaints_user_status_created_at_index');
        });

        Schema::dropIfExists('complaint_audit_logs');
    }
};
