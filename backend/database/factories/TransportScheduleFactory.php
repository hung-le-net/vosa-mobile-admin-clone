<?php

namespace Database\Factories;

use App\Models\TransportSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;
use Carbon\Carbon;
use Illuminate\Support\Str;

class TransportScheduleFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = TransportSchedule::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $faker = \Faker\Factory::create('vi_VN');
        $startOfWeek = Carbon::now()->startOfWeek();
        $endOfWeek = Carbon::now()->endOfWeek();
        $dateStart = $this->faker->dateTimeBetween($startOfWeek, $endOfWeek);
        $dateEnd = $this->faker->dateTimeBetween($dateStart, $endOfWeek);
        return [
            'uid' => (string) Str::uuid(),
            'name' => $faker->sentence,
            'voyage_vessel' => $faker->word,
            'date_start' => $dateStart,
            'date_end' => $dateEnd,
            'total_production' => $faker->randomFloat(2, 700, 1000),
            'total_production_actual' => $faker->randomFloat(2, 700, 1000),
            'good_direction' => $faker->randomElement(['in', 'out']),
        ];
    }
}
