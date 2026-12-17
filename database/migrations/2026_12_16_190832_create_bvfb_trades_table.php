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
        Schema::create('bvfb_trades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('currency_id')->constrained('currencies')->cascadeOnDelete();
            $table->decimal('avg_rate', 15, 4);        
            $table->decimal('change_byn', 15, 4)->nullable();   
            $table->decimal('change_percent', 8, 4)->nullable(); 
            $table->date('trade_date');
            $table->timestamps();

            $table->unique(['currency_id', 'trade_date']);
            $table->index('trade_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bvfb_trades');
    }
};
