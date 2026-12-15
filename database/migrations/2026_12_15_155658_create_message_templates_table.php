<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 512)->unique();
            $table->unsignedInteger('version')->unique();
            $table->text('body');
            $table->string('status', 20)->default('rascunho');
            $table->string('meta_category')->nullable();
            $table->string('meta_template_id')->nullable()->unique();
            $table->text('rejection_reason')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        // At most one active template (RN12).
        DB::statement('CREATE UNIQUE INDEX message_templates_single_active ON message_templates ((true)) WHERE is_active');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('message_templates');
    }
};
