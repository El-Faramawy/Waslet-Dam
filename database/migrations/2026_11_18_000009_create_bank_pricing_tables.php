<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('bank_pricing_tiers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('blood_bank_id')->constrained('blood_banks')->cascadeOnDelete();
            $table->foreignId('blood_product_id')->constrained('blood_products')->cascadeOnDelete();
            $table->string('title');
            $table->string('badge', 60)->nullable();
            $table->unsignedInteger('price_per_bag')->default(0);
            $table->unsignedSmallInteger('donors_per_bag')->default(0);
            $table->enum('donor_scope', ['none', 'any', 'same'])->default('none');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('bank_term_presets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('blood_bank_id')->constrained('blood_banks')->cascadeOnDelete();
            $table->string('name');
            $table->text('text');
            $table->timestamps();
        });

        Schema::create('bank_type_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('blood_bank_id')->constrained('blood_banks')->cascadeOnDelete();
            $table->foreignId('blood_product_id')->constrained('blood_products')->cascadeOnDelete();
            $table->string('blood_type', 5);
            $table->foreignId('term_preset_id')->nullable()->constrained('bank_term_presets')->nullOnDelete();
            $table->json('allowed_tier_ids')->nullable();
            $table->text('custom_term')->nullable();
            $table->timestamps();

            $table->unique(['blood_bank_id', 'blood_product_id', 'blood_type'], 'bank_rule_unique');
        });

        Schema::create('bank_type_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('blood_bank_id')->constrained('blood_banks')->cascadeOnDelete();
            $table->foreignId('blood_product_id')->constrained('blood_products')->cascadeOnDelete();
            $table->string('blood_type', 5);
            $table->unsignedInteger('price')->default(0);
            $table->timestamps();

            $table->unique(['blood_bank_id', 'blood_product_id', 'blood_type'], 'bank_price_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_type_prices');
        Schema::dropIfExists('bank_type_rules');
        Schema::dropIfExists('bank_term_presets');
        Schema::dropIfExists('bank_pricing_tiers');
    }
};
