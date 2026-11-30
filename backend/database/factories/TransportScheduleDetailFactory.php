<?php

namespace Database\Factories;

use App\Models\TransportScheduleDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransportScheduleDetailFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = TransportScheduleDetail::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'schedule_number' => $this->faker->unique()->numerify('SCH###'),
            'schedule_id' => \App\Models\TransportSchedule::factory(), // Assuming you have a TransportSchedule factory
            'voyage_barge_id' => \App\Models\VoyageBarge::factory(), // Assuming you have a VoyageBarge factory
            'shift_id' => \App\Models\Shift::factory(), // Assuming you have a Shift factory
            'op_date' => $this->faker->dateTimeBetween('-1 month', 'now'),
            'loaded' => $this->faker->randomFloat(2, 100, 2000), // Random discharged value
        ];
    }
}
