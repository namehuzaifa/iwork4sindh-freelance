<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Country;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    public function cities(string $country): JsonResponse
    {
        abort_unless(Country::options()->has($country), 404);

        return response()
            ->json(City::where('country_code', $country)->orderBy('name')->pluck('name'), options: JSON_UNESCAPED_UNICODE)
            ->header('Cache-Control', 'public, max-age=604800');
    }
}
