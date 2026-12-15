<?php

namespace App\Support;

/**
 * Read-only access to the story in config/missions.php.
 */
class Story
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function chapters(): array
    {
        return array_values(config('missions.chapters', []));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function chapter(string $slug): ?array
    {
        foreach (self::chapters() as $index => $chapter) {
            if ($chapter['slug'] === $slug) {
                return $chapter + ['number' => $index + 1];
            }
        }

        return null;
    }

    /**
     * The chapters before and after this one, for the "next chapter" bridge.
     *
     * @return array{previous: array<string, mixed>|null, next: array<string, mixed>|null}
     */
    public static function neighbours(string $slug): array
    {
        $chapters = self::chapters();
        $index = array_search($slug, array_column($chapters, 'slug'), true);

        $summary = fn (?array $c) => $c ? self::summary($c) : null;

        return [
            'previous' => $summary($index === false ? null : ($chapters[$index - 1] ?? null)),
            'next' => $summary($index === false ? null : ($chapters[$index + 1] ?? null)),
        ];
    }

    /**
     * The chapter that contains a given moment slug.
     *
     * @return array<string, mixed>|null
     */
    public static function chapterForMoment(string $momentSlug): ?array
    {
        foreach (self::chapters() as $chapter) {
            foreach ($chapter['moments'] as $moment) {
                if ($moment['slug'] === $momentSlug) {
                    return $chapter;
                }
            }
        }

        return null;
    }

    /**
     * Light version of a chapter for menus and the timeline rail.
     *
     * @param  array<string, mixed>  $chapter
     * @return array<string, mixed>
     */
    public static function summary(array $chapter): array
    {
        return [
            'slug' => $chapter['slug'],
            'title' => $chapter['title'],
            'era' => $chapter['era'],
            'kicker' => $chapter['kicker'],
            'accent' => $chapter['accent'],
        ];
    }
}
