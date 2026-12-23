<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * The numbers on the landing page's stats strip: planets, courses, lessons, hands-on labs and
 * boss questions. They are counted from the real course content, never typed in by hand, so
 * adding a lesson (or a faculty member publishing a course) moves them on its own.
 *
 * Counting reads the course blueprints plus one small query per planet, so the result is cached
 * for a few minutes: the landing page is the busiest page and shouldn't redo it on every visit.
 */
class LandingStats
{
    public const PLANETS = ['programming', 'networking', 'cybersecurity'];

    public const CACHE_KEY = 'landing-stats';

    public const CACHE_SECONDS = 600;

    /**
     * @return array{planets: int, courses: int, lessons: int, labs: int, boss_questions: int}
     */
    public function get(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn () => $this->count());
    }

    /**
     * @return array{planets: int, courses: int, lessons: int, labs: int, boss_questions: int}
     */
    public function count(): array
    {
        $stats = ['planets' => 0, 'courses' => 0, 'lessons' => 0, 'labs' => 0, 'boss_questions' => 0];

        foreach (self::PLANETS as $planet) {
            $planetHasLessons = false;

            foreach (CourseProgressService::keysForPlanet($planet) as $key) {
                $lessons = CourseProgressService::order($key);
                if (! $lessons) {
                    continue;   // a course that's still empty (e.g. a faculty draft with no lessons yet) isn't counted
                }

                $planetHasLessons = true;
                $stats['courses']++;
                $stats['lessons'] += count($lessons);

                // A hands-on lab is either a simulator lab (NetSim, Citadel Sim, Relay Console)
                // or a coding challenge that checks the program's output in the editor.
                $stats['labs'] += collect($lessons)
                    ->filter(fn (array $l) => $l['lab'] !== null || $l['expected'] !== null)
                    ->count();

                foreach (array_keys(MiniBossService::modules($key)) as $module) {
                    $stats['boss_questions'] += count(MiniBossService::defaults($key, $module));
                }
            }

            if ($planetHasLessons) {
                $stats['planets']++;
            }
        }

        return $stats;
    }
}
