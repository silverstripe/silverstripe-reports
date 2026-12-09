<?php

namespace SilverStripe\Reports\Tests;

use ArrayObject;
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
            'field in braces' => [
                'format' => '{$Code}s',
                'expected' => 'abcs',
            ],
            'field followed by a hyphen' => [
                'format' => '$Code-$ID',
                'expected' => 'abc-5',
            ],
            'escaped quote, backslash and dollar' => [
                'format' => '\"$ID\" \\\\ \$ID',
                'expected' => '"5" \\ $ID',
            ],
            'newline, octal and hex escapes' => [
                'format' => '$ID\n\101\x42',
                'expected' => "5\nAB",
            ],
            'unknown escape is kept' => [
                'format' => '\q$ID',
                'expected' => '\q5',
            ],
            'dollar without a name is kept' => [
                'format' => '$ $1 ${Code}',
                'expected' => '$ $1 ${Code}',
            ],
            'missing field is empty' => [
                'format' => '[$Missing]',
                'expected' => '[]',
            ],
            'escaped brace is kept' => [
                'format' => '\{$ID}',
                'expected' => '\{5}',
            ],
            'property chain in braces' => [
                'format' => '$value in {$Parent->Title}',
                'expected' => 'My Item in Parent Title',
            ],
            'method call in braces' => [
                'format' => '{$Label->UpperCase()}',
                'expected' => 'LABEL',
            ],
            'array keys in braces' => [
                'format' => "{\$Codes[1]}{\$Data['key']}",
                'expected' => 'yv',
            ],
            'php expression is not evaluated' => [
                'format' => '{${phpversion()}}`id`',
                'expected' => '{${phpversion()}}`id`',
            ],
            'carriage return, tab, vertical tab, escape and form feed escapes' => [
                'format' => '\r\t\v\e\f',
                'expected' => "\r\t\v\e\f",
            ],
            'octal escapes of one, two and three digits' => [
                'format' => '\7|\60|\1012',
                'expected' => "\x07|0|A2",
            ],
            'hex escapes of one and two digits' => [
                'format' => '\x4|\x4G|\x414|\xZ',
                'expected' => "\x04|\x04G|A4|\\xZ",
            ],
            'negative int key in braces' => [
                'format' => '{$Data[-1]}',
                'expected' => 'neg',
            ],
            'missing negative int key is empty' => [
                'format' => '[{$Codes[-1]}]',
                'expected' => '[]',
            ],
            'chained array keys in braces' => [
                'format' => "{\$Data['list'][1]}",
                'expected' => 'n',
            ],
            'property on a non-object is empty' => [
                'format' => '[{$Code->Title}]',
                'expected' => '[]',
            ],
            'method on a non-object is empty' => [
                'format' => '[{$Code->Foo()}]',
                'expected' => '[]',
            ],
            'array key on a non-array is empty' => [
                'format' => '[{$Code[0]}]',
                'expected' => '[]',
            ],
            'missing int key is empty' => [
                'format' => '[{$Codes[5]}]',
                'expected' => '[]',
            ],
            'missing string key is empty' => [
                'format' => "[{\$Data['nope']}]",
                'expected' => '[]',
            ],
            'chain on a missing field is empty' => [
                'format' => '[{$Missing->Title}]',
                'expected' => '[]',
            ],
            'value in braces' => [
                'format' => '{$value}!',
                'expected' => 'My Item!',
            ],
            'simple value stops before a bracket' => [
                'format' => '$value[0]',
                'expected' => 'My Item[0]',
            ],
            'simple field stops before an arrow' => [
                'format' => '$Code->Title',
                'expected' => 'abc->Title',
            ],
            'brace with an invalid chain is kept' => [
                'format' => '{$Code->}',
                'expected' => '{abc->}',
            ],
            'callable name string is treated as a format' => [
                'format' => 'trim',
                'expected' => 'trim',
            ],
        ];
    }

    #[DataProvider('provideFormatValueWithStringFormat')]
    public function testFormatValueWithStringFormat(string $format, string $expected): void
    {
        $record = new ArrayData([
            'ID' => 5,
            'Code' => 'abc',
            'Title' => 'My Item',
            'Parent' => new ArrayData(['Title' => 'Parent Title']),
            'Label' => DBField::create_field('Varchar', 'label'),
            'Codes' => ['x', 'y'],
            'Data' => new ArrayObject(['key' => 'v', -1 => 'neg', 'list' => ['m', 'n']]),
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
