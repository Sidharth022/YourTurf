<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Owner-level legal policies (shared by every venue the owner runs).
     * Stored as sanitized HTML written in the owner panel's rich text editor.
     */
    public function up(): void
    {
        Schema::table('owners', function (Blueprint $table) {
            if (! Schema::hasColumn('owners', 'terms_conditions')) {
                $table->longText('terms_conditions')->nullable();
                $table->timestamp('terms_updated_at')->nullable();
            }
            if (! Schema::hasColumn('owners', 'privacy_policy')) {
                $table->longText('privacy_policy')->nullable();
                $table->timestamp('privacy_updated_at')->nullable();
            }
            if (! Schema::hasColumn('owners', 'refund_policy')) {
                $table->longText('refund_policy')->nullable();
                $table->timestamp('refund_updated_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('owners', function (Blueprint $table) {
            foreach (['terms_conditions', 'terms_updated_at', 'privacy_policy', 'privacy_updated_at', 'refund_policy', 'refund_updated_at'] as $column) {
                if (Schema::hasColumn('owners', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
