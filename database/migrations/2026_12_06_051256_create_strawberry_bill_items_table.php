<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('strawberry_bill_items', function (Blueprint $table) {
            $table->id();
            $table->string('box_class');
            $table->float('price');
            $table->integer('total_boxes')->default(0);
            $table->float('total_weight')->default(0);
            $table->float('total_amount')->default(0);

            $table->foreignId('strawberry_bill_id')
                ->constrained('strawberry_bills')
                ->cascadeOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('strawberry_bill_items');
    }
};
