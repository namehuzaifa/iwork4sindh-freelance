<?php

namespace App\Models;

use App\Support\Month;
use Illuminate\Database\Eloquent\Model;

class Experience extends Model
{
    protected $fillable = ['title', 'company', 'country_code', 'city', 'started_on', 'ended_on', 'is_current', 'description'];

    protected function casts(): array
    {
        return ['is_current' => 'boolean'];
    }

    public function getSummaryAttribute(): string
    {
        $dates = implode(' – ', array_filter([Month::label($this->started_on), $this->is_current ? 'Present' : Month::label($this->ended_on)]));

        return implode(' · ', array_filter([$this->city, Country::nameFor($this->country_code), $dates]));
    }
}
