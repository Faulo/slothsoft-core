<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

use PHPUnit\Framework\TestCase;
use stdClass;

final class ArraySanitizerTest extends TestCase {
    
    public function testUnconfiguredSanitizerPreservesArraysAndDefaults(): void {
        $default = ['fallback' => true];
        $sanitizer = new ArraySanitizer($default);
        $input = ['search' => ['price_gt' => '0.0'], 3 => null];
        
        $this->assertSame($input, $sanitizer->apply($input));
        $this->assertSame($default, $sanitizer->apply('malformed'));
    }
    
    public function testSanitizesNestedDeclaredFields(): void {
        $sanitizer = new ArraySanitizer([], [
            'search' => new ArraySanitizer([], [
                'name' => new StringSanitizer('any'),
                'price_gt' => new NullableFloatSanitizer(),
                'tags' => new TokenSanitizer([], ['rare'])
            ])
        ]);
        
        $this->assertSame(['search' => ['name' => 'any', 'price_gt' => 0.0, 'tags' => ['rare']]], $sanitizer->apply([
            'search' => ['price_gt' => '0.0', 'tags' => ['rare', 'unknown'], 'extra' => 'ignored'],
            'unknown' => 'ignored'
        ]));
        $expected = ['search' => ['name' => 'any', 'price_gt' => null, 'tags' => []]];
        $this->assertSame($expected, $sanitizer->apply(['search' => ['price_gt' => null]]));
        $this->assertSame($expected, $sanitizer->apply(['search' => ['unexpected list entry']]));
        $this->assertSame($expected, $sanitizer->apply(['search' => new stdClass()]));
        $this->assertSame($expected, $sanitizer->apply([]));
        $this->assertSame($expected, $sanitizer->apply(null));
        $this->assertSame($expected, $sanitizer->getDefault());
    }
    
    public function testPopulatesMissingAndInvalidFields(): void {
        $sanitizer = new ArraySanitizer([], [
            'limit' => new IntegerSanitizer(10),
            'offset' => new IntegerSanitizer(0)
        ]);
        
        $expected = ['limit' => 10, 'offset' => 0];
        foreach ([[], null, false, 42, 'malformed', new stdClass(), ['limit' => null], ['limit' => 'invalid'], ['unknown' => 1]] as $input) {
            $this->assertSame($expected, $sanitizer->apply($input));
        }
        $this->assertSame(['limit' => 5, 'offset' => 0], $sanitizer->apply(['limit' => '5']));
        $this->assertSame(['limit' => 10, 'offset' => 3], $sanitizer->apply(['offset' => '3']));
        $this->assertSame(['limit' => 0, 'offset' => 3], $sanitizer->apply(['offset' => '3', 'limit' => '0', 'unknown' => 1]));
    }
    
    public function testMissingFieldsUseApplyNull(): void {
        $field = $this->createMock(SanitizerInterface::class);
        $field->expects($this->exactly(2))->method('apply')->with(null)->willReturn('sanitized null');
        $field->expects($this->never())->method('getDefault');
        $sanitizer = new ArraySanitizer([], ['field' => $field]);
        
        $this->assertSame(['field' => 'sanitized null'], $sanitizer->apply([]));
        $this->assertSame(['field' => 'sanitized null'], $sanitizer->apply(['field' => null]));
    }
    
    public function testSanitizesConfiguredNestedDefaults(): void {
        $sanitizer = new ArraySanitizer(['search' => ['limit' => '20', 'unknown' => true], 'unknown' => true], [
            'search' => new ArraySanitizer(['limit' => '30'], [
                'limit' => new IntegerSanitizer(10),
                'offset' => new IntegerSanitizer(0)
            ])
        ]);
        
        $expected = ['search' => ['limit' => 20, 'offset' => 0]];
        $this->assertSame($expected, $sanitizer->getDefault());
        $this->assertSame($expected, $sanitizer->apply(null));
        $this->assertSame(['search' => ['limit' => 30, 'offset' => 0]], $sanitizer->apply([]));
        $this->assertSame(['search' => ['limit' => 10, 'offset' => 0]], $sanitizer->apply(['search' => []]));
    }
    
    public function testSanitizesFallbackOnce(): void {
        $field = $this->createMock(SanitizerInterface::class);
        $field->expects($this->once())->method('apply')->with('1.25')->willReturn(1.25);
        $sanitizer = new ArraySanitizer(['price_gt' => '1.25', 'ignored' => true], ['price_gt' => $field]);
        
        $expected = ['price_gt' => 1.25];
        $this->assertSame([$expected, $expected], [$sanitizer->getDefault(), $sanitizer->getDefault()]);
        $this->assertSame($expected, $sanitizer->apply('malformed'));
    }
    
    public function testEmptyFieldMapDiscardsAllKeys(): void {
        $sanitizer = new ArraySanitizer(['price_gt' => '1.25'], []);
        
        $this->assertSame([], $sanitizer->apply(['price_gt' => '0.0']));
        $this->assertSame([], $sanitizer->getDefault());
    }
}
