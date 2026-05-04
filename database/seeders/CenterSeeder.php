<?php

namespace Database\Seeders;

use App\Models\Center;
use App\Models\CenterService;
use App\Models\CenterTimeSlot;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

class CenterSeeder extends Seeder
{
    public function run(): void
    {
        $cities = ['Algiers', 'Oran', 'Constantine', 'Blida', 'Setif', 'Annaba'];
        $types = ['medical_center', 'clinic', 'diagnostic_center'];
        $services = Service::query()->orderBy('id')->get();

        for ($index = 1; $index <= 6; $index++) {
            $user = User::factory()->create([
                'full_name' => 'Center Manager '.$index,
                'email' => sprintf('center%02d@example.com', $index),
                'phone' => sprintf('0571%06d', $index),
                'password' => 'password',
                'password_plaintext' => 'password',
                'role' => 'center',
            ]);

            $center = Center::query()->create([
                'user_id' => $user->id,
                'name' => fake()->company().' Health Center',
                'type' => $types[($index - 1) % count($types)],
                'moderation_status' => ['pending', 'approved', 'approved', 'rejected'][($index - 1) % 4],
                'license_number' => sprintf('CTR-%04d', $index),
                'phone_public' => sprintf('0671%06d', $index),
                'description' => fake()->sentence(12),
                'address' => fake()->streetAddress(),
                'city' => $cities[($index - 1) % count($cities)],
                'emergency_24_7' => $index % 3 === 0,
                'rating' => number_format(fake()->randomFloat(2, 3.6, 4.9), 2, '.', ''),
                'reviews_count' => fake()->numberBetween(12, 200),
                'is_active' => true,
            ]);

            $selectedServices = $services->slice(($index - 1) % max(1, $services->count() - 2), 3)->values();

            foreach ($selectedServices as $service) {
                CenterService::query()->create([
                    'center_id' => $center->id,
                    'service_id' => $service->id,
                    'description' => fake()->sentence(8),
                    'price' => fake()->numberBetween(1500, 9000),
                    'duration_minutes' => fake()->randomElement([20, 30, 45, 60]),
                    'is_active' => true,
                ]);

                for ($slotOffset = 2; $slotOffset <= 4; $slotOffset++) {
                    CenterTimeSlot::query()->create([
                        'center_id' => $center->id,
                        'service_id' => $service->id,
                        'slot_date' => now()->addDays($slotOffset)->toDateString(),
                        'start_time' => sprintf('%02d:00:00', 9 + $slotOffset),
                        'end_time' => sprintf('%02d:45:00', 9 + $slotOffset),
                        'is_available' => true,
                    ]);
                }
            }
        }
    }
}
