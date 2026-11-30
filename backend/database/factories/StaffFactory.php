<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Staff;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Staff>
 */
class StaffFactory extends Factory
{
    protected $model = Staff::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $faker = \Faker\Factory::create('vi_VN');
        return [
            'fname' => $faker->firstName(),
            'lname' => $faker->lastName(),
            'gender' => $faker->randomElement(['male', 'female']),
            'birthday' => $faker->date(),
            'job_title' => $faker->jobTitle(),
            'phone' => $faker->phoneNumber(),
            'address' => $faker->address(),
        ];
    }
}
