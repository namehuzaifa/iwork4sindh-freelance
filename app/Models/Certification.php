<?php

namespace App\Models;

use App\Support\Month;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certification extends Model
{
    protected $fillable = ['name', 'issuer', 'issued_on', 'file_path', 'file_name'];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(FreelancerProfile::class, 'freelancer_profile_id');
    }

    public function getSummaryAttribute(): string
    {
        return implode(' · ', array_filter([$this->issuer, Month::label($this->issued_on)]));
    }
}
