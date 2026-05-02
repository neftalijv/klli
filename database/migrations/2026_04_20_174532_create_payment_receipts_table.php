<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_receipts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('community_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->unique()->constrained()->cascadeOnDelete();

            $table->string('folio', 100)->unique();

            $table->string('receipt_period', 6); // YYYYMM
            $table->unsignedInteger('sequence');

            $table->timestamp('issued_at');
            $table->uuid('verification_uuid')->unique();

            $table->decimal('total', 12, 2);
            $table->string('pdf_path')->nullable();
            $table->json('snapshot')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_receipts');
    }
};
