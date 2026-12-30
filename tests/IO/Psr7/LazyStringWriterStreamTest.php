<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Psr7;

use BadMethodCallException;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Constraint\IsEqual;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\Writable\Delegates\StringWriterFromStringDelegate;
use Slothsoft\Core\IO\WriterData;

/**
 * LazyStringWriterStreamTest
 *
 * @see LazyStringWriterStream
 */
final class LazyStringWriterStreamTest extends TestCase {
    
    public function testClassExists(): void {
        $this->assertTrue(class_exists(LazyStringWriterStream::class), "Failed to load class 'Slothsoft\Core\IO\Psr7\LazyStringWriterStream'!");
    }
    
    private function createSuT(string $expected): LazyStringWriterStream {
        $writer = new StringWriterFromStringDelegate(function () use ($expected): string {
            return $expected;
        });
        
        return new LazyStringWriterStream($writer);
    }
    
    #[DataProviderExternal(WriterData::class, 'strings')]
    public function test_read(string $expected): void {
        $sut = $this->createSuT($expected);
        
        $actual = $sut->read(PHP_INT_MAX);
        
        $this->assertThat($actual, new IsEqual($expected));
    }
    
    #[DataProviderExternal(WriterData::class, 'strings')]
    public function test_getContents_is_whole(string $expected): void {
        $sut = $this->createSuT($expected);
        
        $actual = $sut->getContents();
        
        $this->assertThat($actual, new IsEqual($expected));
    }
    
    #[DataProviderExternal(WriterData::class, 'strings')]
    public function test_getContents_is_remaining_part(string $expected): void {
        $sut = $this->createSuT($expected);
        
        $sut->read(2);
        $actual = $sut->getContents();
        
        $this->assertThat($actual, new IsEqual(substr($expected, 2)));
    }
    
    #[DataProviderExternal(WriterData::class, 'strings')]
    public function test_getContents_seeks(string $expected): void {
        $sut = $this->createSuT($expected);
        
        $sut->getContents();
        
        $actual = $sut->tell();
        
        $this->assertThat($actual, new IsEqual(strlen($expected)));
    }
    
    #[DataProviderExternal(WriterData::class, 'strings')]
    public function test_getContents_twice(string $expected): void {
        $sut = $this->createSuT($expected);
        
        $sut->getContents();
        
        $actual = $sut->getContents();
        
        $this->assertThat($actual, new IsEqual(''));
    }
    
    #[DataProviderExternal(WriterData::class, 'strings')]
    public function test_getContents_thrice(string $expected): void {
        $sut = $this->createSuT($expected);
        
        $sut->getContents();
        $sut->rewind();
        $sut->getContents();
        
        $actual = $sut->getContents();
        
        $this->assertThat($actual, new IsEqual(''));
    }
    
    #[DataProviderExternal(WriterData::class, 'strings')]
    public function test_toString_is_whole(string $expected): void {
        $sut = $this->createSuT($expected);
        
        $actual = (string) $sut;
        
        $this->assertThat($actual, new IsEqual($expected));
    }
    
    #[DataProviderExternal(WriterData::class, 'strings')]
    public function test_toString_is_always_whole(string $expected): void {
        $sut = $this->createSuT($expected);
        
        $sut->read(2);
        $actual = (string) $sut;
        
        $this->assertThat($actual, new IsEqual($expected));
    }
    
    #[DataProviderExternal(WriterData::class, 'strings')]
    public function test_toString_seeks(string $expected): void {
        $sut = $this->createSuT($expected);
        
        $this->assertSame($expected, (string) $sut);
        
        $actual = $sut->tell();
        
        $this->assertThat($actual, new IsEqual(strlen($expected)));
    }
    
    #[DataProviderExternal(WriterData::class, 'strings')]
    public function test_seek(string $expected): void {
        $sut = $this->createSuT($expected);
        
        $sut->seek(2);
        
        $actual = $sut->read(PHP_INT_MAX);
        
        $this->assertThat($actual, new IsEqual(substr($expected, 2)));
    }
    
    #[DataProviderExternal(WriterData::class, 'strings')]
    public function test_eof(string $expected): void {
        $sut = $this->createSuT($expected);
        
        $sut->read(PHP_INT_MAX);
        
        $actual = $sut->eof();
        
        $this->assertThat($actual, new IsEqual(true));
    }
    
    #[DataProviderExternal(WriterData::class, 'strings')]
    public function test_rewind(string $expected): void {
        $sut = $this->createSuT($expected);
        
        $expected = $sut->read(PHP_INT_MAX);
        $sut->rewind();
        $actual = $sut->read(PHP_INT_MAX);
        
        $this->assertThat($actual, new IsEqual($expected));
    }
    
    #[DataProviderExternal(WriterData::class, 'strings')]
    public function test_that_can_rewind_iff_read_first(string $expected): void {
        $sut = $this->createSuT($expected);
        
        $expected = $sut->read(PHP_INT_MAX);
        $sut->close();
        $sut->rewind();
        $actual = $sut->read(PHP_INT_MAX);
        
        $this->assertThat($actual, new IsEqual($expected));
    }
    
    #[DataProviderExternal(WriterData::class, 'strings')]
    public function test_that_can_seek_iff_read_first(string $expected): void {
        $sut = $this->createSuT($expected);
        
        $expected = $sut->read(PHP_INT_MAX);
        $sut->close();
        $sut->seek(2);
        $actual = $sut->read(PHP_INT_MAX);
        
        $this->assertThat($actual, new IsEqual(substr($expected, 2)));
    }
    
    #[DataProviderExternal(WriterData::class, 'strings')]
    public function test_that_reading_after_closing_throws(string $expected): void {
        $sut = $this->createSuT($expected);
        
        $sut->close();
        
        $this->expectException(BadMethodCallException::class);
        $sut->read(PHP_INT_MAX);
    }
}
