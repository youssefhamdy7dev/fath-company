<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Preserve the index required by the foreign key.
        DB::statement("
            CREATE INDEX strawberry_customer_purchases_truck_fruit_index
            ON strawberry_customer_purchases (strawberry_truck_fruit_id)
        ");

        // Remove the old unique constraint.
        DB::statement("
            ALTER TABLE strawberry_customer_purchases
            DROP INDEX strawberry_customer_purchases_unique
        ");
    }

    public function down(): void
    {
        // Restore the original unique constraint.
        DB::statement("
            CREATE UNIQUE INDEX strawberry_customer_purchases_unique
            ON strawberry_customer_purchases (
                strawberry_truck_fruit_id,
                customer_id,
                box_class,
                date
            )
        ");

        // The composite unique index now supports the foreign key.
        DB::statement("
            DROP INDEX strawberry_customer_purchases_truck_fruit_index
            ON strawberry_customer_purchases
        ");
    }
};
