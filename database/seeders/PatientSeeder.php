<?php

namespace Database\Seeders;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Seeder;

class PatientSeeder extends Seeder
{
    public function run(): void
    {
        $cities = ['Algiers', 'Oran', 'Constantine', 'Blida', 'Setif', 'Annaba'];
        $notes = [
            'Seasonal allergies.',
            'Requires routine blood pressure monitoring.',
            'History of migraines.',
            'No significant medical history.',
            'Follows a post-surgery physiotherapy plan.',
        ];

        for ($index = 1; $index <= 18; $index++) {
            $user = User::factory()->create([
                'full_name' => fake()->name(),
                'email' => sprintf('patient%02d@example.com', $index),
                'phone' => sprintf('0551%06d', $index),
                'password' => 'password',
                'password_plaintext' => 'password',
                'role' => 'patient',
            ]);

            Patient::query()->create([
                'user_id' => $user->id,
                'date_of_birth' => fake()->dateTimeBetween('-65 years', '-18 years')->format('Y-m-d'),
                'gender' => $index % 2 === 0 ? 'female' : 'male',
                'address' => fake()->streetAddress(),
                'city' => $cities[($index - 1) % count($cities)],
                'medical_notes' => $notes[($index - 1) % count($notes)],
            ]);
        }
    }
}
