<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('pesanan', 'snap_token')) {
            return;
        }
        Schema::table('pesanan', function (Blueprint $table) {
            $table->string('snap_token', 100)->nullable()->after('status_pesanan');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('pesanan', 'snap_token')) {
            Schema::table('pesanan', function (Blueprint $table) {
                $table->dropColumn('snap_token');
            });
        }
    }
};
