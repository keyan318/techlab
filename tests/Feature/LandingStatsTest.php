<?php

namespace Tests\Feature;

use App\Services\CourseProgressService;
use App\Services\LandingStats;
use App\Services\MiniBossService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * The landing page's stats strip is counted from the real course content, not typed in.
 */
class LandingStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_stats_are_counted_from_the_course_content(): void
    {
        $stats = app(LandingStats::class)->count();

        $lessons = 0;
        $questions = 0;
        foreach (LandingStats::PLANETS as $planet) {
            foreach (CourseProgressService::keysForPlanet($planet) as $key) {
                $lessons += count(CourseProgressService::order($key));
                foreach (array_keys(MiniBossService::modules($key)) as $module) {
                    $questions += count(MiniBossService::defaults($key, $module));
                }
            }
        }

        $this->assertSame(3, $stats['planets']);
        $this->assertGreaterThan(0, $stats['courses']);
        $this->assertSame($lessons, $stats['lessons']);
        $this->assertSame($questions, $stats['boss_questions']);
        $this->assertGreaterThan(0, $stats['labs']);
        $this->assertLessThanOrEqual($stats['lessons'], $stats['labs']);
    }

    public function test_the_hidden_python_course_is_not_counted(): void
    {
        $keys = collect(LandingStats::PLANETS)->flatMap(fn ($p) => CourseProgressService::keysForPlanet($p));

        $this->assertTrue($keys->every(fn ($key) => ! CourseProgressService::isHidden($key)));
    }

    public function test_the_landing_page_shows_the_strip(): void
    {
        $stats = app(LandingStats::class)->count();

        $this->get('/')->assertOk()
            ->assertSee('TechLab in numbers')
            ->assertSeeInOrder(['Planets', 'Courses', 'Lessons', 'Hands-on labs', 'Boss questions'])
            ->assertSee('data-count="'.$stats['lessons'].'"', false)
            ->assertSee(number_format($stats['boss_questions']));
    }

    public function test_the_numbers_are_cached_between_visits(): void
    {
        $this->get('/')->assertOk();

        $this->assertTrue(Cache::has(LandingStats::CACHE_KEY));
    }
}
