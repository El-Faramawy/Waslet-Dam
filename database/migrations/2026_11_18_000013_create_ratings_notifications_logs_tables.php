<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // Mutual 24-hour blind ratings (revealed only after bookings.completed_at + 24h)
        Schema::create('booking_ratings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->enum('rater_type', ['bank', 'patient']);
            $table->unsignedBigInteger('rater_id')->nullable();
            $table->unsignedTinyInteger('score');
            $table->string('comment', 300)->nullable();
            $table->timestamps();

            $table->unique(['booking_id', 'rater_type'], 'booking_rater_unique');
        });

        Schema::create('bank_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('blood_bank_id')->constrained('blood_banks')->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('reference_code', 40)->nullable();
            $table->string('title');
            $table->text('message')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['blood_bank_id', 'read_at', 'created_at']);
        });

        Schema::create('bank_activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('blood_bank_id')->constrained('blood_banks')->cascadeOnDelete();
            $table->enum('type', ['add', 'sub', 'info'])->default('info');
            $table->string('message');
            $table->timestamps();

            $table->index(['blood_bank_id', 'created_at']);
        });

        Schema::create('patient_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->cascadeOnDelete();
            $table->foreignId('blood_request_id')->nullable()->constrained('blood_requests')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('reference_code', 40)->nullable();
            $table->string('title');
            $table->text('message')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['patient_id', 'read_at', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_notifications');
        Schema::dropIfExists('bank_activity_logs');
        Schema::dropIfExists('bank_notifications');
        Schema::dropIfExists('booking_ratings');
    }
};
