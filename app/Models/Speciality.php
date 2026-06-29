<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Speciality extends Model
{
    use HasFactory;

    protected $table = 'specialities';

    protected $fillable = [
        'name',
    ];

    public function treatments(): HasMany
    {
        return $this->hasMany(Treatment::class);
    }

    public function dentists(): BelongsToMany
    {
        return $this->belongsToMany(Dentist::class);
    }
}
