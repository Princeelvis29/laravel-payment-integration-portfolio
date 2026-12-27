<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('payments',function(Blueprint $t){
            $t->id(); $t->string('reference')->unique(); $t->unsignedBigInteger('amount_minor');
            $t->string('currency',3); $t->string('status')->default('pending'); $t->timestamp('paid_at')->nullable(); $t->timestamps();
        });
        Schema::create('webhook_events',function(Blueprint $t){
            $t->id(); $t->string('event_id')->unique(); $t->string('payload_hash',64);
            $t->foreignId('payment_id')->constrained()->restrictOnDelete(); $t->string('outcome'); $t->timestamps();
        });
        Schema::create('ledger_entries',function(Blueprint $t){
            $t->id(); $t->foreignId('payment_id')->unique()->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('amount_minor'); $t->string('currency',3); $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('ledger_entries'); Schema::dropIfExists('webhook_events'); Schema::dropIfExists('payments'); }
};
