<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Append-only ledger: rows are never edited or deleted by the application.
        Schema::create('stock_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 30)->unique();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 10); // in | out
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('quantity_before');
            $table->unsignedInteger('quantity_after');
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->string('source', 20)->default('manual'); // manual | opening | purchase_order
            $table->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_ref', 60)->nullable();
            $table->text('remarks')->nullable();
            $table->dateTime('transacted_at');
            $table->timestamps();

            $table->index(['product_id', 'transacted_at']);
            $table->index(['type', 'transacted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transactions');
    }
};
