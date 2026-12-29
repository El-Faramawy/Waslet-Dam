<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('bank_type_prices', function (Blueprint $table): void {
            $table->json('tier_prices')->nullable()->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('bank_type_prices', function (Blueprint $table): void {
            $table->dropColumn('tier_prices');
        });
    }
};
