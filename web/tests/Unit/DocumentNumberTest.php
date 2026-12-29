<?php

namespace Tests\Unit;

use App\Services\Documents\DocumentNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DocumentNumberTest extends TestCase
{
    #[DataProvider('accepted')]
    public function test_readable_numbers_are_normalised(string $input, string $expected): void
    {
        [$value, $error] = DocumentNumber::normalize($input);

        $this->assertNull($error, "'{$input}' should be readable");
        $this->assertSame($expected, $value);
    }

    public static function accepted(): array
    {
        return [
            'plain integer' => ['1000', '1000'],
            'dot decimal' => ['12.5', '12.5'],
            'comma decimal' => ['12,5', '12.5'],
            'leading zero decimal with three digits' => ['0.125', '0.125'],
            'long decimal' => ['1234.567', '1234.567'],
            'dotted thousands (two groups)' => ['1.000.000', '1000000'],
            'comma thousands (two groups)' => ['1,000,000', '1000000'],
            'indonesian format' => ['1.000,50', '1000.50'],
            'english format' => ['1,000.50', '1000.50'],
            'spaces are ignored' => [' 25 000 ', '25000'],
        ];
    }

    #[DataProvider('rejected')]
    public function test_unclear_numbers_are_rejected_with_a_message(string $input): void
    {
        [$value, $error] = DocumentNumber::normalize($input);

        $this->assertNull($value);
        $this->assertNotEmpty($error);
    }

    public static function rejected(): array
    {
        return [
            'ambiguous dot thousand' => ['1.000'],
            'ambiguous comma thousand' => ['25,000'],
            'ambiguous short integer part' => ['12.500'],
            'letters' => ['abc'],
            'negative' => ['-5'],
            'double dot' => ['1..5'],
            'bad grouping' => ['1.00.000'],
            'trailing separator' => ['5.'],
        ];
    }

    public function test_empty_input_is_not_an_error(): void
    {
        $this->assertSame([null, null], DocumentNumber::normalize('  '));
    }

    public function test_the_error_message_tells_the_user_what_to_type(): void
    {
        [, $error] = DocumentNumber::normalize('1.000');

        $this->assertStringContainsString('1000', $error);
    }
}
