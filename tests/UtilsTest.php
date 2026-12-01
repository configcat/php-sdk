<?php

namespace ConfigCat\Tests;

use ConfigCat\Tests\Helpers\Utils;
use PHPUnit\Framework\TestCase;

class UtilsTest extends TestCase
{
    /**
     * @dataProvider provideTestDataForNumberToString
     */
    public function testNumberToString(float|int $number, string $expectedReturnValue)
    {
        $this->assertSame($expectedReturnValue, \ConfigCat\Utils::numberToCanonicalString($number));
    }

    public function provideTestDataForNumberToString(): array
    {
        return Utils::withDescription([
            // Zero values
            [0.0, '0'], // verifies that positive zero is handled consistently
            [-0.0, '0'], // verifies the sign handling of negative zero (formatted to "-0" by .NET's built-in conversion)
            // Regular decimals
            [1.0, '1'],
            [-1.0, '-1'],
            [0.1, '0.1'], // verifies the typical non-binary-exact decimal
            [-0.1, '-0.1'],
            [0.1 + 0.2, '0.30000000000000004'],
            [1.5, '1.5'], // verifies simple decimal with a fractional part
            [3.141592653589793, '3.141592653589793'], // verifies a high-precision constant
            [0.3000000000000009, '0.3000000000000009'],
            [0.87090686143883822, '0.8709068614388382'],
            [0.87090686143883822, '0.8709068614388382'],
            // Integers / large numbers
            [1e15, '1000000000000000'], // verifies the boundary near the fixed-point / scientific notation switch
            [1.0e+100, '1e+100'],
            // Small numbers
            [2.2250738585072014e-308, '2.2250738585072014e-308'], // smallest positive normal double
            [5e-324, '5e-324'], // smallest positive subnormal double
            [-1.4681480238887838e-6, '-0.0000014681480238887838'], // produces the longest string possible
            // Scientific-notation boundaries
            [0.999999999999999e-6, '9.99999999999999e-7'],
            [-0.999999999999999e-6, '-9.99999999999999e-7'],
            [0.9999999999999999e-6, '0.000001'],
            [-0.9999999999999999e-6, '-0.000001'],
            [0.9999999999999999e21, '999999999999999900000'],
            [-0.9999999999999999e21, '-999999999999999900000'],
            [1e21, '1e+21'],
            [-1e21, '-1e+21'],
            [123456789012345680000.0, '123456789012345680000'],
            [1e-7, '1e-7'],
            [-1.5e-7, '-1.5e-7'],
            [-0.000001, '-0.000001'],
            [1.2345e25, '1.2345e+25'],
            [100.0, '100'],
            [0.99999999999999999e21, '1e+21'],
            [-0.99999999999999999e21, '-1e+21'],
            // Rounding edge cases
            [1.000000000000000056e-01, '0.1'],
            [-1.000000000000000056e-01, '-0.1'],
            [1.199999999999999956e+00, '1.2'],
            [-1.199999999999999956e+00, '-1.2'],
            [1.229999999999999982e+00, '1.23'],
            [-1.229999999999999982e+00, '-1.23'],
            [1.233999999999999986e+00, '1.234'],
            [-1.233999999999999986e+00, '-1.234'],
            [1.234499999999999931e+00, '1.2345'],
            [-1.234499999999999931e+00, '-1.2345'],
            [1.002000000000000028e+02, '100.2'],
            [-1.002000000000000028e+02, '-100.2'],
            [1.030000000000000000e+05, '103000'],
            [-1.030000000000000000e+05, '-103000'],
            [1.003001000000000005e+02, '100.3001'],
            [-1.003001000000000005e+02, '-100.3001'],
            // Extremes
            [1.7976931348623157e+308, '1.7976931348623157e+308'], // maximum finite value
            [-1.7976931348623157e+308, '-1.7976931348623157e+308'], // negative maximum finite value
            // Round-trip sensitive values
            [0.6822871999174, '0.6822871999174'], // classic .NET Framework "R" bug value
            [2.9802322387695312e-8, '2.9802322387695312e-8'], // 2^-25, .NET 9, early .NET 10 regression value
            // Special values
            [NAN, 'NaN'],
            [INF, 'Infinity'],
            [-INF, '-Infinity'],
        ], function ($testCase) {
            return "number: {$testCase[0]}";
        });
    }
}
