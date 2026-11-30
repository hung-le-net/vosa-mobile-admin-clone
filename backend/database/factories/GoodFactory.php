<?php

namespace Database\Factories;

use App\Models\Good;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

class GoodFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Good::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $faker = \Faker\Factory::create('vi_VN');
        return [
            'name' => $faker->word,
            'category_id' => \App\Models\GoodCategory::factory(), // Assuming you have a GoodCategory factory
            'unit_id' => Unit::query()->inRandomOrder()->value('id'), // Assuming you have a Unit factory
            'description' => $faker->sentence,
            'image' => $faker->imageUrl(640, 480, 'goods', true), // Generates a fake image URL
        ];
    }
}
