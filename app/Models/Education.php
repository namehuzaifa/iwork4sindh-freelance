<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Education extends Model
{
    protected $table = 'educations';

    protected $fillable = ['school', 'degree', 'area', 'start_year', 'year', 'description'];

    /** "Bachelor of Science (BS), Computer Science" */
    public function getHeadingAttribute(): string
    {
        return implode(', ', array_filter([$this->degree, $this->area])) ?: 'Education';
    }

    /** "2018 – 2022", "2023 – 2027 (expected)", "2024 – Present" */
    public function getYearsAttribute(): string
    {
        $end = match (true) {
            ! $this->year => $this->start_year ? 'Present' : null,
            $this->year > (int) date('Y') => "{$this->year} (expected)",
            default => (string) $this->year,
        };

        return implode(' – ', array_filter([$this->start_year && $this->start_year !== $this->year ? (string) $this->start_year : null, $end]));
    }

    public function getSummaryAttribute(): string
    {
        return implode(' · ', array_filter([$this->school, $this->years]));
    }
}
