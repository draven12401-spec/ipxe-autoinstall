<?php

namespace Tests\Feature;

use App\Models\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TemplatePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_templates_page_returns_paginated_structure_and_success(): void
    {
        Template::factory()->count(6)->create();

        $res = $this->getJson('/api/kickstart/templates/page?per_page=5&page=1');

        $res->assertOk();
        $res->assertJsonPath('success', true);
        $res->assertJsonStructure([
            'data',
            'links' => ['first', 'last', 'prev', 'next'],
            'meta' => [
                'current_page',
                'last_page',
                'per_page',
                'total',
                'from',
                'to',
                'count',
            ],
            'success',
        ]);
        $this->assertCount(5, $res->json('data'));
        $this->assertSame(6, $res->json('meta.total'));
        $this->assertGreaterThanOrEqual(2, $res->json('meta.last_page'));
    }

    public function test_templates_page_second_page_returns_one_item_when_six_templates_and_per_page_five(): void
    {
        Template::factory()->count(6)->create();

        $res = $this->getJson('/api/kickstart/templates/page?per_page=5&page=2');

        $res->assertOk();
        $this->assertCount(1, $res->json('data'));
        $this->assertSame(2, $res->json('meta.current_page'));
    }

    public function test_templates_page_clamps_page_and_per_page(): void
    {
        Template::factory()->count(1)->create();

        $max = config('templates.pagination.max_per_page', 50);

        $res = $this->getJson('/api/kickstart/templates/page?page=0&per_page=' . ($max + 100));
        $res->assertOk();
        $this->assertSame(1, $res->json('meta.current_page'));
        $this->assertSame($max, $res->json('meta.per_page'));
    }

    public function test_templates_page_beyond_last_page_returns_empty_data_with_consistent_meta(): void
    {
        Template::factory()->count(3)->create();

        $res = $this->getJson('/api/kickstart/templates/page?per_page=5&page=99');
        $res->assertOk();
        $this->assertSame([], $res->json('data'));
        $this->assertSame(3, $res->json('meta.total'));
    }
}