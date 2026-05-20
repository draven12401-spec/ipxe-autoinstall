<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        if (Schema::hasTable('social_accounts')) {
            return;
        }

        Schema::create('social_accounts', function (Blueprint $table) {
            // PK
            $table->bigIncrements('id');

            // Parent FK (users.id)
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Domain Fields
            $table->string('provider', 32);
            $table->string('provider_user_id');
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->json('raw')->nullable();

            // created_at / updated_at
            $table->timestamps();

            // Indexes & constraints
            $table->unique(['provider', 'provider_user_id'], 'uniq_social_provider_user');
            $table->index('user_id', 'idx_social_accounts_user_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('social_accounts');
    }
};
