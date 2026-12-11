<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('two_factor')->default(false));
        Schema::table('mining_sessions', fn (Blueprint $table) => $table->index(['user_id', 'day']));
        Schema::table('game_sessions', fn (Blueprint $table) => $table->index(['user_id', 'game_id', 'created_at']));
        Schema::table('wallet_transactions', fn (Blueprint $table) => $table->index(['user_id', 'type', 'created_at']));
        Schema::table('claims', fn (Blueprint $table) => $table->index(['user_id', 'day']));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('two_factor'));
        foreach (['mining_sessions' => ['user_id', 'day'], 'game_sessions' => ['user_id', 'game_id', 'created_at'], 'wallet_transactions' => ['user_id', 'type', 'created_at'], 'claims' => ['user_id', 'day']] as $name => $cols) {
            Schema::table($name, fn (Blueprint $table) => $table->dropIndex($cols));
        }
    }
};
