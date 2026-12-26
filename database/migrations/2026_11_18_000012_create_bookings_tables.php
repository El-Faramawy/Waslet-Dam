<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('blood_bank_id')->constrained('blood_banks')->cascadeOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->foreignId('blood_request_id')->nullable()->constrained('blood_requests')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->enum('source', ['direct', 'request'])->default('direct');
            $table->string('patient_name');
            $table->string('phone', 20);
            $table->string('hospital')->nullable();
            $table->unsignedInteger('total_bags')->default(1);
            $table->unsignedInteger('total_amount')->default(0);
            $table->unsignedSmallInteger('donors_required')->default(0);
            $table->string('tier_title')->nullable();
            $table->string('donor_summary')->nullable();
            $table->enum('status', ['pending', 'accepted', 'done', 'cancelled'])->default('pending');
            $table->foreignId('letter_document_id')->nullable()->constrained('patient_documents')->nullOnDelete();
            $table->foreignId('id_document_id')->nullable()->constrained('patient_documents')->nullOnDelete();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['blood_bank_id', 'status', 'created_at']);
            $table->index(['patient_id', 'status']);
        });

        Schema::create('booking_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('blood_product_id')->constrained('blood_products')->restrictOnDelete();
            $table->string('blood_type', 5);
            $table->unsignedSmallInteger('bags')->default(1);
            $table->foreignId('tier_id')->nullable()->constrained('bank_pricing_tiers')->nullOnDelete();
            $table->string('tier_title')->nullable();
            $table->unsignedInteger('unit_price')->default(0);
            $table->unsignedInteger('subtotal')->default(0);
            $table->unsignedSmallInteger('donors_required')->default(0);
            $table->enum('donor_scope', ['none', 'any', 'same'])->default('none');
            $table->text('term_snapshot')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_items');
        Schema::dropIfExists('bookings');
    }
};
