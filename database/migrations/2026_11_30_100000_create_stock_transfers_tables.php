<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            // Mercancía apartada en un traspaso sin confirmar: sigue siendo de la sucursal, pero no se puede vender.
            $table->decimal('frozen', 12, 3)->default(0)->after('quantity');
        });

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10); // send: lo envía el origen; request: lo solicita el destino
            $table->foreignId('from_branch_id')->constrained('branches');
            $table->foreignId('to_branch_id')->constrained('branches');
            $table->string('status', 20)->default('pending'); // pending, received, cancelled
            $table->foreignId('user_id')->constrained();
            $table->string('notes', 1000)->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users');
            $table->timestamp('received_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['to_branch_id', 'status']);
            $table->index(['from_branch_id', 'status']);
        });

        Schema::create('stock_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_transfer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->decimal('quantity', 12, 3);
            $table->decimal('cost', 12, 2)->default(0); // costo al momento de enviar

            $table->unique(['stock_transfer_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_items');
        Schema::dropIfExists('stock_transfers');

        Schema::table('stocks', function (Blueprint $table) {
            $table->dropColumn('frozen');
        });
    }
};
