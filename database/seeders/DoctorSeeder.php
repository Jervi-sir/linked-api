<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\DoctorQualification;
use App\Models\DoctorSchedule;
use App\Models\DoctorTimeSlot;
use App\Models\Speciality;
use App\Models\User;
use Illuminate\Database\Seeder;

class DoctorSeeder extends Seeder
{
    public function run(): void
    {
        $specialities = Speciality::query()->orderBy('id')->get();
        $cities = ['Algiers', 'Oran', 'Constantine', 'Blida', 'Setif', 'Annaba'];

        for ($index = 1; $index <= 10; $index++) {
            $user = User::factory()->create([
                'full_name' => 'Dr. '.fake()->name(),
                'email' => sprintf('doctor%02d@example.com', $index),
                'phone' => sprintf('0561%06d', $index),
                'password' => 'password',
                'password_plaintext' => 'password',
                'role' => 'doctor',
            ]);

            $doctor = Doctor::query()->create([
                'user_id' => $user->id,
                'specialty_id' => $specialities[($index - 1) % $specialities->count()]->id,
                'moderation_status' => ['pending', 'approved', 'approved', 'rejected'][($index - 1) % 4],
                'license_number' => sprintf('DOC-%04d', $index),
                'years_experience' => (string) (5 + $index),
                'phone_public' => sprintf('0661%06d', $index),
                'bio' => fake()->sentence(10),
                'address' => fake()->streetAddress(),
                'city' => $cities[($index - 1) % count($cities)],
                'rating' => number_format(fake()->randomFloat(2, 3.8, 5.0), 2, '.', ''),
                'reviews_count' => fake()->numberBetween(8, 120),
                'is_available' => true,
            ]);

            DoctorQualification::query()->create([
                'doctor_id' => $doctor->id,
                'title' => fake()->randomElement(['MD', 'Specialist Diploma', 'Clinical Fellowship']),
                'institution' => fake()->company().' Medical University',
                'year' => fake()->numberBetween(2008, 2022),
            ]);

            DoctorQualification::query()->create([
                'doctor_id' => $doctor->id,
                'title' => fake()->randomElement(['Advanced Training', 'Residency Program', 'Board Certification']),
                'institution' => fake()->company().' Hospital',
                'year' => fake()->numberBetween(2012, 2024),
            ]);

            foreach ([1, 3, 5] as $dayOfWeek) {
                DoctorSchedule::query()->create([
                    'doctor_id' => $doctor->id,
                    'day_of_week' => $dayOfWeek,
                    'start_time' => '09:00:00',
                    'end_time' => '13:00:00',
                    'is_active' => true,
                ]);
            }

            for ($slotOffset = 1; $slotOffset <= 4; $slotOffset++) {
                DoctorTimeSlot::query()->create([
                    'doctor_id' => $doctor->id,
                    'slot_date' => now()->addDays($slotOffset)->toDateString(),
                    'start_time' => sprintf('%02d:00:00', 8 + $slotOffset),
                    'end_time' => sprintf('%02d:30:00', 8 + $slotOffset),
                    'is_available' => true,
                ]);
            }
        }
    }
}
