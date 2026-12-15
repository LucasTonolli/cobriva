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
        // Messages received on the WhatsApp number, shown in the read-only inbox.
        Schema::create('inbound_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contact_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('from_phone', 20);
            $table->string('wamid')->unique();
            $table->string('type', 30);
            $table->text('body')->nullable();
            $table->text('caption')->nullable();
            $table->timestampTz('received_at');
            $table->timestampTz('seen_at')->nullable();
            $table->timestamps();

            $table->index(['contact_id', 'received_at']);
            $table->index(['from_phone', 'received_at']);
        });

        // The unread counter only looks at the messages not seen yet.
        DB::statement('CREATE INDEX inbound_messages_unseen_index ON inbound_messages (id) WHERE seen_at IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inbound_messages');
    }
};
