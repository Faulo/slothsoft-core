<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Psr7;

use BadMethodCallException;
use Generator;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Constraint\IsEqual;
use PHPUnit\Framework\Constraint\IsNull;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\Writable\Delegates\ChunkWriterFromChunksDelegate;
use Slothsoft\Core\IO\WriterData;

/**
 * OneTimeGeneratorStreamTest
 *
 * @see OneTimeGeneratorStream
 */
final class OneTimeGeneratorStreamTest extends TestCase {
    
    public function testClassExists(): void {
        $this->assertTrue(class_exists(OneTimeGeneratorStream::class), "Failed to load class 'Slothsoft\Core\IO\Psr7\OneTimeGeneratorStream'!");
    }
    
    /** @param array<mixed> $values */
    private function createSuT(array $values): OneTimeGeneratorStream {
        $writer = new ChunkWriterFromChunksDelegate(function () use ($values): Generator {
            yield from $values;
        });
        
        return new OneTimeGeneratorStream($writer);
    }
    
    #[DataProviderExternal(WriterData::class, 'chunks')]
    public function test_getSize(string ...$values): void {
        $sut = $this->createSuT($values);
        
        $actual = $sut->getSize();
        
        $this->assertThat($actual, new IsNull());
    }
    
    #[DataProviderExternal(WriterData::class, 'chunks')]
    public function test_read_first(string ...$values): void {
        $sut = $this->createSuT($values);
        
        $expected = $values[0];
        $actual = $sut->read(PHP_INT_MAX);
        
        $this->assertThat($actual, new IsEqual($expected));
    }
    
    #[DataProviderExternal(WriterData::class, 'chunks')]
    public function test_read_second(string ...$values): void {
        $sut = $this->createSuT($values);
        
        $expected = $values[1];
        $actual = $sut->read(PHP_INT_MAX);
        $actual = $sut->read(PHP_INT_MAX);
        
        $this->assertThat($actual, new IsEqual($expected));
    }
    
    #[DataProviderExternal(WriterData::class, 'chunks')]
    public function test_read_part_of_first(string ...$values): void {
        $sut = $this->createSuT($values);
        
        $expected = substr($values[0], 0, 2);
        $actual = $sut->read(2);
        
        $this->assertThat($actual, new IsEqual($expected));
    }
    
    #[DataProviderExternal(WriterData::class, 'chunks')]
    public function test_read_part_of_first_twice(string ...$values): void {
        $sut = $this->createSuT($values);
        
        $expected = [
            substr($values[0], 0, 2),
            substr($values[0], 2, 100),
            $values[1]
        ];
        
        $actual = [];
        $actual[] = $sut->read(2);
        $actual[] = $sut->read(100);
        $actual[] = $sut->read(100);
        
        $this->assertThat($actual, new IsEqual($expected));
    }
    
    #[DataProviderExternal(WriterData::class, 'chunks')]
    public function test_seek(string ...$values): void {
        $sut = $this->createSuT($values);
        
        $this->expectException(BadMethodCallException::class);
        $sut->seek(2);
    }
    
    #[DataProviderExternal(WriterData::class, 'chunks')]
    public function test_eof(string ...$values): void {
        $sut = $this->createSuT($values);
        
        $sut->read(PHP_INT_MAX);
        
        $actual = $sut->eof();
        
        $this->assertThat($actual, new IsEqual(false));
    }
    
    #[DataProviderExternal(WriterData::class, 'chunks')]
    public function test_rewind(string ...$values): void {
        $sut = $this->createSuT($values);
        
        $this->expectException(BadMethodCallException::class);
        $sut->rewind();
    }
    
    #[DataProviderExternal(WriterData::class, 'chunks')]
    public function test_that_reading_after_closing_throws(string ...$values): void {
        $sut = $this->createSuT($values);
        
        $sut->close();
        
        $this->expectException(BadMethodCallException::class);
        $sut->read(PHP_INT_MAX);
    }
}