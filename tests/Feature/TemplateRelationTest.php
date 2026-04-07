<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\Template;
use App\Models\TemplatePartition;

class TemplateRelationTest extends TestCase
{
    use RefreshDatabase;

    /* Parent -> Children (hasMany) : check FK, count */
    public function test_template_has_many_partitions(): void {
        $template = Template::factory()
                    ->has(TemplatePartition::factory()->count(2), 'partitions')
                    ->create();
        
        $template->load('partitions');

        $this->assertCount(2, $template->partitions);
        foreach ($template->partitions as $partitions) {
            $this->assertSame($template->id, $partitions->template_id);
        }
    }

    /* Children -> Parent (belongsTo) : check FK, attributes */
    public function test_partition_belongs_to_template(): void {
        $partition = TemplatePartition::factory()->create();

        $this->assertInstanceOf(Template::class, $partition->template);
        $this->assertSame($partition->template_id, $partition->template->id);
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
