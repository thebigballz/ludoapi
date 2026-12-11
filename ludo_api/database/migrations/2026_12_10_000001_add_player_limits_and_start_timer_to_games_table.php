<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->unsignedTinyInteger('min_players')
                ->default(2)
                ->after('platform_fee');

            $table->unsignedTinyInteger('max_players')
                ->default(4)
                ->after('min_players');

            $table->timestamp('can_start_at')
                ->nullable()
                ->after('started_at');
        });
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn([
                'min_players',
                'max_players',
                'can_start_at',
            ]);
        });
    }
};
