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
        Schema::create('bank_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('currency_id')->constrained('currencies')->cascadeOnDelete();
            $table->string('bank_name');                    
            $table->string('address');                      
            $table->string('city')->default('Минск');   
            $table->string('url');    
            $table->decimal('buy_rate', 15, 4)->nullable();
            $table->decimal('sell_rate', 15, 4)->nullable();
            $table->timestamps();

            $table->unique(['currency_id', 'bank_name', 'address']);
            $table->index('city');
            $table->index('bank_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_rates');
    }
};
