<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Speciality extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'en',
        'fr',
        'ar',
    ];

    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class, 'specialty_id');
    }

    public function searchHistories(): HasMany
    {
        return $this->hasMany(SearchHistory::class, 'specialty_id');
    }

    public function toFormattedArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'en' => $this->en,
            'fr' => $this->fr,
            'ar' => $this->ar,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'doctors_count' => $this->whenCountedValue('doctors'),
            'search_histories_count' => $this->whenCountedValue('searchHistories'),
        ];
    }

    protected function whenCountedValue(string $relation): mixed
    {
        $countKey = "{$relation}_count";

        return array_key_exists($countKey, $this->getAttributes()) ? $this->getAttribute($countKey) : null;
    }
}
