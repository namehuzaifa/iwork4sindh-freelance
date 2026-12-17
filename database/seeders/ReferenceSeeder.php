<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\City;
use App\Models\Country;
use App\Models\Skill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Countries, cities, categories and skills. Safe to run again: existing categories
 * and skills are left as the admins have edited them.
 * City names come from GeoNames cities500 (CC BY 4.0), https://www.geonames.org/
 */
class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        Country::upsert($this->data('countries'), ['code'], ['name', 'dial']);
        Cache::forget('countries.options');

        if (! City::exists()) {
            DB::transaction(function () {
                foreach ($this->data('cities') as $code => $names) {
                    $rows = array_map(fn ($name) => ['country_code' => $code, 'name' => $name], array_values(array_unique($names)));
                    foreach (array_chunk($rows, 2000) as $chunk) {
                        City::insert($chunk);
                    }
                }
            });
        }

        foreach ($this->data('categories') as $order => $item) {
            $category = Category::firstOrCreate(['slug' => $item['slug']], [
                'name' => $item['name'], 'icon' => $item['icon'], 'sort_order' => $order + 1,
            ]);
            if ($category->wasRecentlyCreated) {
                $ids = array_map(fn ($name) => Skill::firstOrCreate(['name' => $name], ['is_approved' => true])->id, $item['skills']);
                $category->skills()->syncWithoutDetaching($ids);
            }
        }
    }

    private function data(string $file): array
    {
        return json_decode(file_get_contents(database_path("data/{$file}.json")), true, flags: JSON_THROW_ON_ERROR);
    }
}
