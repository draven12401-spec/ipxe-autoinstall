<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\TemplatePartition;

class TemplatePartitionFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_partition_factory_create_persists_template_and_row(): void {

        $partition = TemplatePartition::factory()->create();

        $this->assertDatabaseHas('templates', [
            'id' => $partition->template_id,
        ]);

        $this->assertDatabaseHas('template_partitions', [
            'id' => $partition->id,
            'template_id' => $partition->template_id,
            'on_disk' => $partition->on_disk,
            'mount_point' => $partition->mount_point,
            'size_bytes' => $partition->size_bytes,
            'is_grow' => $partition->is_grow,
            'file_system' => $partition->file_system,
            'vg_name' => $partition->vg_name,
            'lv_name' => $partition->lv_name,
        ]);
    }
    /**
     * A basic feature test example.
     *
     * @return void
     */
    public function test_example()
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
