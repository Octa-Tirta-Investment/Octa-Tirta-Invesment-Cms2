<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Person extends Model
{
    use HasFactory, HasTranslations, LogsActivity, SoftDeletes;

    protected $fillable = ['name', 'photo_path', 'photo_position', 'education', 'bio'];

    protected function casts(): array
    {
        return [
            'education' => 'array',
            'bio' => 'array',
        ];
    }

    public function placements(): HasMany
    {
        return $this->hasMany(PersonPlacement::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }
}
