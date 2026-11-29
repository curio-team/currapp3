<?php

namespace Tests\Unit;

use App\Models\Leerlijn;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LeerlijnColorTest extends TestCase
{
    public static function colors(): array
    {
        return [
            'white background' => ['#ffffff', 'black', '#373737'],
            'yellow background' => ['#ffff00', 'black', '#373700'],
            'black background' => ['#000000', 'white', '#e1e1e1'],
            'dark blue background' => ['#003366', 'white', '#e1ffff'],
        ];
    }

    #[DataProvider('colors')]
    public function test_text_colors_contrast_with_background(string $background, string $text, string $subtle): void
    {
        $leerlijn = new Leerlijn;
        $leerlijn->color = $background;

        $this->assertSame($text, $leerlijn->textcolor);
        $this->assertSame($subtle, $leerlijn->textcolorsubtle);
    }

    public function test_missing_owner_is_shown_as_question_mark(): void
    {
        $leerlijn = new Leerlijn;

        $this->assertSame('?', $leerlijn->eigenaar_id);

        $leerlijn->eigenaar_id = 'ab01';
        $this->assertSame('ab01', $leerlijn->eigenaar_id);
    }
}
