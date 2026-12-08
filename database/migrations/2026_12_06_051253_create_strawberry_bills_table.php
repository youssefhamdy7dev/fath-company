<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('strawberry_bills', function (Blueprint $table) {
            $table->id();
            $table->date('billing_date');
            $table->float('percentage');
            $table->integer('expenses')->nullable();
            $table->integer('grand_total');
            $table->string('notes')->nullable();

            $table->foreignId('strawberry_truck_id')
                ->unique()
                ->nullable()
                ->references('id')
                ->on('strawberry_trucks')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['billing_date', 'strawberry_truck_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('strawberry_bills');
    }
};
