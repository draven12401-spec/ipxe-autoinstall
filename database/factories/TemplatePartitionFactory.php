<?php

namespace Database\Factories;

use App\Models\Template;
use App\Models\TemplatePartition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TemplatePartition>
 */
class TemplatePartitionFactory extends Factory
{
    protected $model = TemplatePartition::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array 
    {
        return [
            'template_id' => Template::factory(),
            'on_disk' => fake()->randomElement(['__OS_DISK__', '__DATA_DISK__']),
            'mount_point' => fake()->randomElement(['/', '/boot', '/home', '/var', '/var/log', '/tmp', '/opt', '/srv', '/data', 'swap']),
            'size_bytes' => fake()->numberBetween(1_073_741_824, 107_374_182_400),
            'is_grow' => fake()->boolean(30),
            'file_system' => fake()->randomElement(['xfs', 'ext4', 'swap']),
            'vg_name' => fake()->optional(0.4)->lexify('vg-????'),
            'lv_name' => fake()->optional(0.4)->lexify('lv-????'),
            'sort_order' => fake()->numberBetween(0, 20),
        ];
    }
}
