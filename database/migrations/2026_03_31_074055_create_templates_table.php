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
        Schema::create('templates', function (Blueprint $table) {
            // PK
            $table->bigIncrements('id');

            // Domain Fields
            $table->string('name', 255)->unique();
            $table->enum('tag', ['db', 'web', 'app']);
            $table->string('hostname', 255)->nullable();
            $table->text('root_pwd')->nullable();
            $table->string('version', 64)->nullable();

            // Packages, Network : Tables (TODO)
            $table->json('packages_json')->nullable();
            $table->json('network_json')->nullable();

            // created_at / updated_at
            $table->timestamps();

            // Index
            $table->index('tag', 'idx_templates_tag');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('templates');
    }
};
