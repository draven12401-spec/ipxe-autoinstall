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
    public function up()
    {
        Schema::create('template_partitions', function (Blueprint $table) {
            // PK
            $table->bigIncrements('id');

            // Parent FK (templates.id)
            $table->unsignedBigInteger('template_id');

            // Domain Fields
            $table->enum('on_disk', ['__OS_DISK__', '__DATA_DISK__']);
            $table->string('mount_point', 255);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->boolean('is_grow')->default(false);
            $table->enum('file_system', ['xfs', 'ext4', 'swap']);

            $table->string('vg_name', 255)->nullable();
            $table->string('lv_name', 255)->nullable();

            // Sort Order
            $table->unsignedInteger('sort_order')->default(0);

            // created_at / updated_at
            $table->timestamps();

            // FK & index
            $table->foreign('template_id', 'fk_tp_template')
                ->references('id')->on('templates')
                ->onDelete('cascade');

            $table->index(['template_id', 'sort_order'], 'idx_tp_template_sort');

        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('template_partitions');
    }
};
