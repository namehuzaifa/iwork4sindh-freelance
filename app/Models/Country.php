<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Country extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    protected $guarded = [];

    /** code => ['name' => ..., 'dial' => ...], A–Z. Cached as plain arrays: this list is needed on most pages. */
    public static function options(): Collection
    {
        return collect(Cache::rememberForever('countries.options', fn () => static::query()
            ->orderBy('name')->get()
            ->mapWithKeys(fn (Country $c) => [$c->code => ['name' => $c->name, 'dial' => $c->dial]])
            ->all()));
    }

    public static function nameFor(?string $code): string
    {
        return $code ? (static::options()[$code]['name'] ?? '') : '';
    }

    public static function dialFor(?string $code): ?string
    {
        return $code ? (static::options()[$code]['dial'] ?? null) : null;
    }
}
