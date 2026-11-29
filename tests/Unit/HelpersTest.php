<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HelpersTest extends TestCase
{
    public static function weeksApiUrls(): array
    {
        return [
            'base with slash, no path' => ['https://week.test/api/', '', 'https://week.test/api/'],
            'base with slash, path' => ['https://week.test/api/', 'cohort/25', 'https://week.test/api/cohort/25'],
            'base with slash, leading slash' => ['https://week.test/api/', '/cohort/25', 'https://week.test/api/cohort/25'],
            'base without slash' => ['https://week.test/api', '/cohort/25', 'https://week.test/api/cohort/25'],
        ];
    }

    #[DataProvider('weeksApiUrls')]
    public function test_weeks_api_url(string $base, string $path, string $expected): void
    {
        config(['app.weeks.api_url' => $base]);

        $this->assertSame($expected, weeks_api_url($path));
    }

    public function test_user_helper_returns_null_for_guests(): void
    {
        $this->assertNull(user());
    }
}
