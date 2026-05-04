<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['full_name', 'email', 'phone', 'password', 'password_plaintext', 'role', 'is_active'])]
#[Hidden(['password', 'password_plaintext', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function patient(): HasOne
    {
        return $this->hasOne(Patient::class);
    }

    public function doctor(): HasOne
    {
        return $this->hasOne(Doctor::class);
    }

    public function center(): HasOne
    {
        return $this->hasOne(Center::class);
    }

    public function toFormattedArray(): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role,
            'is_active' => $this->is_active,
            'email_verified_at' => $this->email_verified_at?->toDateTimeString(),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'profile_complete' => $this->isProfileComplete(),
            'patient' => $this->relationLoaded('patient') ? $this->patient?->toFormattedArray() : null,
            'doctor' => $this->relationLoaded('doctor') ? $this->doctor?->toFormattedArray() : null,
            'center' => $this->relationLoaded('center') ? $this->center?->toFormattedArray() : null,
        ];
    }

    public function isProfileComplete(): bool
    {
        if ($this->role === 'doctor') {
            $doctor = $this->relationLoaded('doctor') ? $this->doctor : $this->doctor()->with(['schedules'])->first();

            if (! $doctor) {
                return false;
            }

            return filled($doctor->specialty_id)
                && filled($doctor->license_number)
                && filled($doctor->years_experience)
                && filled($doctor->bio)
                && filled($doctor->address)
                && filled($doctor->city);
            // && $doctor->is_available
            // && $doctor->schedules()->exists();
        }

        if ($this->role === 'center') {
            $center = $this->relationLoaded('center') ? $this->center : $this->center()->with(['centerServices', 'timeSlots'])->first();

            if (! $center) {
                return false;
            }

            return filled($center->license_number)
                && filled($center->description)
                && filled($center->address)
                && filled($center->city)
                && $center->emergency_24_7
                // && $center->is_active
                && $center->centerServices()->exists()
                && $center->timeSlots()->exists();
        }

        if ($this->role !== 'patient') {
            return true;
        }

        $patient = $this->relationLoaded('patient') ? $this->patient : $this->patient()->first();

        if (! $patient) {
            return false;
        }

        return filled($patient->date_of_birth)
            && filled($patient->gender)
            && filled($patient->address)
            && filled($patient->city)
            && filled($patient->medical_notes);
    }
}
