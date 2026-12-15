<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Each send attempt of a charge, the resend included (RN08).
        Schema::create('charge_dispatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('charge_id')->constrained()->restrictOnDelete();
            $table->foreignId('message_template_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('status', 20);
            $table->string('wamid')->nullable()->unique();
            $table->string('error_code')->nullable();
            $table->text('error_message')->nullable();
            $table->timestampTz('sent_at')->nullable();
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampTz('read_at')->nullable();
            $table->timestampTz('failed_at')->nullable();
            $table->timestamps();

            $table->index(['charge_id', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('charge_dispatches');
    }
};
