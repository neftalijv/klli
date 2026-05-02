<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('community_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();

            $table->foreignId('resident_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('received_by_user_id')->constrained('users')->restrictOnDelete();

            $table->string('payer_name', 150);
            $table->string('concept_type', 30); // maintenance, fine, extraordinary
            $table->string('concept_label', 150)->nullable();
            $table->string('period', 7)->nullable(); // YYYY-MM

            $table->decimal('amount', 12, 2);
            $table->date('payment_date');

            $table->string('payment_method', 30);
            $table->string('reference', 120)->nullable();
            $table->text('notes')->nullable();

            $table->string('status', 20)->default('recorded');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
