<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('blood_stocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('blood_bank_id')->constrained('blood_banks')->cascadeOnDelete();
            $table->foreignId('blood_product_id')->constrained('blood_products')->cascadeOnDelete();
            $table->string('blood_type', 5);
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();

            $table->unique(['blood_bank_id', 'blood_product_id', 'blood_type'], 'bank_product_type_unique');
            $table->index(['blood_product_id', 'blood_type', 'quantity']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_stocks');
    }
};
