<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('redemptions', function (Blueprint $table) {
            $table->unsignedBigInteger('reviewer_id')->nullable();
            $table->string('transfer_reference', 80)->nullable()->unique();
            $table->text('decision')->nullable();
            $table->unsignedBigInteger('balance_before')->nullable();
            $table->unsignedInteger('coins_per_pkr')->nullable();
            $table->unsignedBigInteger('fee_pkr')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('redemptions', function (Blueprint $table) {
            $table->dropUnique(['transfer_reference']);
            $table->dropColumn(['reviewer_id', 'transfer_reference', 'decision', 'balance_before', 'coins_per_pkr', 'fee_pkr']);
        });
    }
};
