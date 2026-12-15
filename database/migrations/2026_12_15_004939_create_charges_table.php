<?php

use App\Enums\ChargeFinancialStatus;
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
        Schema::create('charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contact_id')->constrained()->restrictOnDelete();
            $table->integer('amount_cents');
            $table->string('description');
            $table->date('due_date');
            $table->date('send_date');
            $table->string('send_slot', 5);
            $table->timestampTz('scheduled_for')->index();
            $table->string('financial_status')->default(ChargeFinancialStatus::Pending->value)->index();
            $table->timestampTz('paid_at')->nullable();
            $table->timestampTz('canceled_at')->nullable();
            $table->text('pix_payload');
            $table->string('txid', 25)->unique();
            $table->timestamps();
        });

        // The amount is always positive (RN09).
        DB::statement('ALTER TABLE charges ADD CONSTRAINT charges_amount_cents_positive CHECK (amount_cents > 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('charges');
    }
};
