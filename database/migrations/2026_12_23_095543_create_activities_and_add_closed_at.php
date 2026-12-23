<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete(); // ekleyen
            $table->string('type', 20);
            $table->text('description');
            $table->date('remind_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('opportunities', function (Blueprint $table) {
            $table->timestamp('closed_at')->nullable();
        });

        // Daha önce kapanmış fırsatlar için yaklaşık tarih
        DB::table('opportunities')
            ->whereIn('stage', ['kazanildi', 'kaybedildi'])
            ->update(['closed_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('opportunities', function (Blueprint $table) {
            $table->dropColumn('closed_at');
        });
        Schema::dropIfExists('activities');
    }
};
