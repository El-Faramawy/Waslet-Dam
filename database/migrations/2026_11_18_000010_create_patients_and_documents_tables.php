<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('patient_documents', function (Blueprint $table): void {
            $table->id();
            $table->string('sha256_hash', 64)->unique();
            $table->string('original_name');
            $table->string('path');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->unsignedInteger('uses_count')->default(1);
            $table->timestamps();
        });

        Schema::create('patients', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('phone', 20)->unique();
            $table->string('password');
            $table->string('national_id', 20)->nullable();
            $table->string('blood_type', 5)->nullable();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->string('address')->nullable();
            $table->string('hospital')->nullable();
            $table->string('chronic_other')->nullable();
            $table->json('default_product_ids')->nullable();
            $table->foreignId('id_document_id')->nullable()->constrained('patient_documents')->nullOnDelete();
            $table->foreignId('report_document_id')->nullable()->constrained('patient_documents')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('patient_chronic_condition', function (Blueprint $table): void {
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('chronic_condition_id')->constrained('chronic_conditions')->cascadeOnDelete();
            $table->primary(['patient_id', 'chronic_condition_id'], 'patient_chronic_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_chronic_condition');
        Schema::dropIfExists('patients');
        Schema::dropIfExists('patient_documents');
    }
};
