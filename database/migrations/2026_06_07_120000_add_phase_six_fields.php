<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('status');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->foreignId('want_to_buy_id')
                ->nullable()
                ->after('listing_id')
                ->constrained('want_to_buys')
                ->nullOnDelete();

            $table->index(['want_to_buy_id', 'buyer_id', 'seller_id']);
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('want_to_buy_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};
