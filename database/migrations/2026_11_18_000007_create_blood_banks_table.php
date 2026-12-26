<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('blood_banks', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('hospital_name');
            $table->enum('kind', ['hospital', 'bank', 'center'])->default('hospital');
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->string('address');
            $table->string('phone', 30);
            $table->string('phone_alt', 30)->nullable();
            $table->string('hours')->default('24 ساعة');
            $table->string('email')->unique();
            $table->string('password');
            $table->decimal('lat', 10, 6)->nullable();
            $table->decimal('lng', 10, 6)->nullable();
            $table->enum('coverage_mode', ['gov', 'radius'])->default('gov');
            $table->unsignedSmallInteger('radius_km')->default(100);
            $table->text('terms_text')->nullable();
            $table->boolean('is_verified')->default(true);
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('blood_bank_city', function (Blueprint $table): void {
            $table->foreignId('blood_bank_id')->constrained('blood_banks')->cascadeOnDelete();
            $table->foreignId('city_id')->constrained('cities')->cascadeOnDelete();
            $table->primary(['blood_bank_id', 'city_id']);
        });

        Schema::table('contact_messages', function (Blueprint $table): void {
            $table->foreign('blood_bank_id')->references('id')->on('blood_banks')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table): void {
            $table->dropForeign(['blood_bank_id']);
        });
        Schema::dropIfExists('blood_bank_city');
        Schema::dropIfExists('blood_banks');
    }
};
