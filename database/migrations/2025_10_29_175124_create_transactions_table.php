<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();

           
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            $table->enum('type', ['deposit', 'withdraw', 'transfer_in', 'transfer_out']);
            $table->decimal('amount', 15, 2); 

            $table->foreignId('related_user_id')
                  ->nullable()
                  ->constrained('users')
                  ->onDelete('set null'); 
            

            $table->string('comment')->nullable();
            $table->timestamps();
            $table->index('user_id');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
