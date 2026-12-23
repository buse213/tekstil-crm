<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('samples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opportunity_id')->constrained()->cascadeOnDelete();
            $table->string('fabric');
            $table->string('color', 100)->nullable();
            $table->string('status', 20)->default('istendi');
            $table->date('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opportunity_id')->constrained()->cascadeOnDelete();
            $table->string('quote_number', 30)->nullable()->unique();
            $table->string('currency', 3)->default('TRY');
            $table->string('status', 20)->default('taslak');
            $table->date('valid_until');
            $table->decimal('total', 14, 2)->default(0);
            $table->string('erp_order_no', 50)->nullable(); // 7. adımda dolacak
            $table->timestamps();
        });

        Schema::create('quote_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $table->string('product');
            $table->decimal('quantity', 10, 2);
            $table->string('unit', 10);
            $table->decimal('unit_price', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_items');
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('samples');
    }
};
