<?php

namespace Database\Factories;

use App\Models\Template;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Template>
 */

class TemplateFactory extends Factory
{
    protected $model = Template::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array 
    {
        return [
            'name' => 'tpl-'.fake()->unique()->uuid(),
            'tag' => fake()->randomElement(['db', 'web', 'app']),
            'hostname' => fake()->optional(0.6)->domainName(),
            'root_pwd' => fake()->optional(0.5)->password(),
            'version' => fake()->optional(0.5)->randomElement(['1.0.0', '2.1.3']),
            'packages_json' => null,
            'network_json' => null, 
        ];
    }
}
