<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('blood_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->string('patient_name');
            $table->string('phone', 20);
            $table->string('hospital')->nullable();
            $table->decimal('lat', 10, 6)->nullable();
            $table->decimal('lng', 10, 6)->nullable();
            $table->string('location_label')->nullable();
            $table->enum('location_source', ['gov', 'gps'])->default('gov');
            $table->enum('urgency', ['normal', 'urgent'])->default('normal');
            $table->enum('status', ['open', 'matched', 'cancelled'])->default('open');
            $table->foreignId('letter_document_id')->nullable()->constrained('patient_documents')->nullOnDelete();
            $table->foreignId('id_document_id')->nullable()->constrained('patient_documents')->nullOnDelete();
            $table->foreignId('selected_bank_id')->nullable()->constrained('blood_banks')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'city_id', 'created_at']);
        });

        Schema::create('blood_request_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('blood_request_id')->constrained('blood_requests')->cascadeOnDelete();
            $table->foreignId('blood_product_id')->constrained('blood_products')->restrictOnDelete();
            $table->string('blood_type', 5);
            $table->unsignedSmallInteger('bags')->default(1);
            $table->timestamps();
        });

        Schema::create('blood_request_offers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('blood_request_id')->constrained('blood_requests')->cascadeOnDelete();
            $table->foreignId('blood_bank_id')->constrained('blood_banks')->cascadeOnDelete();
            $table->enum('status', ['offered', 'selected', 'not_selected', 'declined', 'withdrawn'])->default('offered');
            $table->unsignedSmallInteger('eta_minutes')->default(0);
            $table->text('note')->nullable();
            $table->json('item_offers')->nullable();
            $table->timestamps();

            $table->unique(['blood_request_id', 'blood_bank_id'], 'request_bank_offer_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_request_offers');
        Schema::dropIfExists('blood_request_items');
        Schema::dropIfExists('blood_requests');
    }
};
