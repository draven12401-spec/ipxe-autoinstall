<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\Template;

class TemplateFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_template_factory_create_persists_to_database(): void {
        
        $template = Template::factory()->create();

        $this->assertDatabaseHas('templates', [
            'id' => $template->id,
            'name' => $template->name,
            'tag' => $template->tag,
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
