<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('blood_products', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('label');
            $table->string('label_en', 100);
            $table->string('short_label', 60);
            $table->string('unit', 30)->default('كيس');
            $table->string('group', 30)->default('blood');
            $table->string('icon', 60)->default('bi-droplet-fill');
            $table->unsignedInteger('base_price')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_products');
    }
};
