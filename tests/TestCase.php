<?php

namespace Tests;

use App\Models\Category;
use App\Models\Country;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** A signed undertaking, as the bid and the "Accept bid" forms send it. */
    protected const SIGNED = ['sign_agree' => '1', 'sign_name' => 'Test Person', 'sign_signature' => 'typed', 'sign_language' => 'en'];

    protected function setUp(): void
    {
        parent::setUp();

        // A small copy of the reference data; the real seeder loads 200,000+ cities.
        Country::insert([
            ['code' => 'PK', 'name' => 'Pakistan', 'dial' => '+92'],
            ['code' => 'GB', 'name' => 'United Kingdom', 'dial' => '+44'],
        ]);
        $category = Category::create(['slug' => 'dev', 'name' => 'Web Dev', 'icon' => 'bi-code', 'sort_order' => 1]);
        foreach (['PHP', 'Laravel', 'MySQL'] as $name) {
            $category->skills()->attach(Skill::create(['name' => $name, 'is_approved' => true]));
        }
    }

    /**
     * Start again as a new browser: signed in as $user, or as a guest. The whole test runs in one PHP process, so
     * without this the guards, the session and loaded relations of the last request would stay in memory.
     */
    protected function browser(?User $user = null): static
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');

        return $user ? $this->actingAs($user->fresh()) : $this;
    }
}
