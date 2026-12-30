<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

final class FloatSanitizerTest extends TestCase {
    
    public function testDefaultValues(): void {
        $this->assertSame(0.0, (new FloatSanitizer())->getDefault());
        $this->assertNull((new NullableFloatSanitizer())->getDefault());
    }
    
    /**
     * @param mixed $value
     */
    #[DataProvider('validValues')]
    public function testValidValues($value, float $expected): void {
        $this->assertSame($expected, (new FloatSanitizer(-1.0))->apply($value));
        $this->assertSame($expected, (new NullableFloatSanitizer())->apply($value));
    }
    
    /** @return array<string, array{mixed, float}> */
    public static function validValues(): array {
        $stringable = new class() {
            public function __toString(): string {
                return '-12.5';
            }
        };
        
        return [
            'integer zero' => [0, 0.0],
            'string zero' => ['0', 0.0],
            'decimal zero' => ['0.0', 0.0],
            'decimal' => ['-12.5', -12.5],
            'exponent' => ['1e-3', 0.001],
            'underflow' => ['1e-9999', 0.0],
            'negative underflow' => ['-1e-9999', -0.0],
            'hexadecimal' => ['0x10', 16.0],
            'signed hexadecimal' => [" \t-0X2A \n", -42.0],
            'leading zero in a whole number' => ['0777', 777.0],
            'signed number with leading zeros' => ['+0042', 42.0],
            'leading zero before an eight' => ['08', 8.0],
            'leading zero in a decimal' => ['08.5', 8.5],
            'leading zero with exponent' => ['08e1', 80.0],
            'true' => [true, 1.0],
            'stringable object' => [$stringable, -12.5],
            'native float precision' => [1.2345678901234567, 1.2345678901234567]
        ];
    }
    
    /**
     * @param mixed $value
     */
    #[DataProvider('invalidValues')]
    public function testInvalidValuesUseTheConfiguredDefault($value): void {
        $this->assertSame(0.0, (new FloatSanitizer())->apply($value));
        $this->assertSame(2.5, (new FloatSanitizer(2.5))->apply($value));
        $this->assertNull((new NullableFloatSanitizer())->apply($value));
        $this->assertSame(2.5, (new NullableFloatSanitizer(2.5))->apply($value));
    }
    
    /** @return array<string, array{mixed}> */
    public static function invalidValues(): array {
        return [
            'empty string' => [''],
            'malformed decimal' => ['12.5abc'],
            'empty hexadecimal literal' => ['0x'],
            'invalid hexadecimal digit' => ['0x10g'],
            'overflow' => ['1e9999'],
            'null' => [null],
            'false' => [false],
            'array' => [['12.5']],
            'object' => [new stdClass()],
            'infinity' => [INF],
            'not a number' => [NAN]
        ];
    }
}
