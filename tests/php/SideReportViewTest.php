<?php

namespace SilverStripe\Reports\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Model\ArrayData;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\Reports\SideReportView;

class SideReportViewTest extends SapphireTest
{
    public static function provideFormatValueWithStringFormat(): array
    {
        return [
            'value and field' => [
                'format' => '$value ($ID)',
                'expected' => 'My Item (5)',
            ],
            'property chain in braces' => [
                'format' => '$value in {$Parent->Title}',
                'expected' => 'My Item in Parent Title',
            ],
            'method call in braces' => [
                'format' => '{$Label->UpperCase()}',
                'expected' => 'LABEL',
            ],
            'php expression is not evaluated' => [
                'format' => '{${phpversion()}}`id`',
                'expected' => '{${phpversion()}}`id`',
            ],
            'method call with a double-quoted argument' => [
                'format' => '{$Label->LimitCharacters(3, "!")}',
                'expected' => 'lab!',
            ],
        ];
    }

    #[DataProvider('provideFormatValueWithStringFormat')]
    public function testFormatValueWithStringFormat(string $format, string $expected): void
    {
        $record = new ArrayData([
            'ID' => 5,
            'Title' => 'My Item',
            'Parent' => new ArrayData(['Title' => 'Parent Title']),
            'Label' => DBField::create_field('Varchar', 'label'),
        ]);
        $result = $this->formatValue($record, ['title' => 'Title', 'formatting' => $format]);
        $this->assertSame('<span class="Title">' . $expected . '</span>', $result);
    }

    public function testFormatValueRendersRecordDataLiterally(): void
    {
        $payload = '{${phpversion()}} "; echo "INJECTED"; "';
        $record = new ArrayData(['Title' => $payload]);
        ob_start();
        $result = $this->formatValue($record, ['title' => 'Title', 'formatting' => '<em>$Title</em>']);
        $output = ob_get_clean();
        $this->assertSame('', $output);
        $this->assertSame('<span class="Title"><em>' . $payload . '</em></span>', $result);
        $this->assertStringNotContainsString(PHP_VERSION, $result);
    }

    private function formatValue(ArrayData $record, array $info): string
    {
        $view = new SideReportView(null, null);
        return (new ReflectionMethod(SideReportView::class, 'formatValue'))->invoke($view, $record, 'Title', $info);
    }
}
