<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Las solicitudes inician en status "requested" y pasan a "pending" cuando el origen aprueba.
        Schema::table('stock_transfers', function (Blueprint $table) {
            $table->foreignId('approved_by')->nullable()->after('notes')->constrained('users');
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });
    }

    public function down(): void
    {
        Schema::table('stock_transfers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn('approved_at');
        });
    }
};
