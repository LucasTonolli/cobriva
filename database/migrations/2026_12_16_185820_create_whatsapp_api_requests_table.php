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
        // Log of every HTTP request sent to the WhatsApp Cloud API, for debugging (D6).
        Schema::create('whatsapp_api_requests', function (Blueprint $table) {
            $table->id();
            $table->string('operation');
            $table->string('method', 10);
            $table->string('endpoint');
            $table->jsonb('request_body')->nullable();
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->jsonb('response_body')->nullable();
            $table->unsignedInteger('duration_ms');
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_api_requests');
    }
};
