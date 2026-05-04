<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\Speciality;
use Illuminate\Database\Seeder;

class LookupSeeder extends Seeder
{
    public function run(): void
    {
        $specialities = [
            ['name' => 'Cardiology', 'slug' => 'cardiology', 'en' => 'Cardiology', 'fr' => 'Cardiologie', 'ar' => 'أمراض القلب'],
            ['name' => 'Dermatology', 'slug' => 'dermatology', 'en' => 'Dermatology', 'fr' => 'Dermatologie', 'ar' => 'الأمراض الجلدية'],
            ['name' => 'Pediatrics', 'slug' => 'pediatrics', 'en' => 'Pediatrics', 'fr' => 'Pediatrie', 'ar' => 'طب الأطفال'],
            ['name' => 'Neurology', 'slug' => 'neurology', 'en' => 'Neurology', 'fr' => 'Neurologie', 'ar' => 'طب الأعصاب'],
            ['name' => 'Orthopedics', 'slug' => 'orthopedics', 'en' => 'Orthopedics', 'fr' => 'Orthopedie', 'ar' => 'جراحة العظام'],
            ['name' => 'Gynecology', 'slug' => 'gynecology', 'en' => 'Gynecology', 'fr' => 'Gynecologie', 'ar' => 'طب النساء'],
        ];

        foreach ($specialities as $speciality) {
            Speciality::query()->firstOrCreate(
                ['slug' => $speciality['slug']],
                $speciality,
            );
        }

        foreach ([
            'General Consultation',
            'Medical Imaging',
            'Laboratory Tests',
            'Vaccination',
            'Dental Care',
            'Physiotherapy',
        ] as $serviceName) {
            Service::query()->firstOrCreate(['name' => $serviceName]);
        }
    }
}
