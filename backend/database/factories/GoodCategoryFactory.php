<?php

namespace Database\Factories;

use App\Models\GoodCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class GoodCategoryFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = GoodCategory::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $faker = \Faker\Factory::create('vi_VN');
        return [
            'parent_id' => null, // Default to no parent, but can be set dynamically
            'name' => $faker->word, // Generate a random word for the category name
        ];
    }
}
