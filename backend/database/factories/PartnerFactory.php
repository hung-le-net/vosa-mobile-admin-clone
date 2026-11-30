<?php

namespace Database\Factories;

use App\Models\Partner;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Staff;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Staff>
 */
class PartnerFactory extends Factory
{
    protected $model = Partner::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {

        $faker = \Faker\Factory::create('vi_VN');
        return [
            'company_name' => $faker->company(),
            'company_id' => $faker->unique()->randomNumber(9),
            'company_address' => $faker->address(),
            'ceo_fname' => $faker->firstName(),
            'ceo_lname' => $faker->lastName(),
            'ceo_phone' => $faker->phoneNumber(),
            'ceo_email' => $faker->email(),
            'contact_fname' => $faker->firstName(),
            'contact_lname' => $faker->lastName(),
            'contact_position' => $faker->jobTitle(),
            'contact_phone' => $faker->phoneNumber(),
            'contact_email' => $faker->email(),
            'type' => $faker->randomElement(['customer', 'ship_owner', 'operator', 'good_owner', 'not_specs']),
        ];
    }
}
