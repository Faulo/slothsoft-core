<?php
declare(strict_types = 1);

namespace Slothsoft\Core\StreamWrapper;

use GuzzleHttp\Psr7\Utils;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * StreamWrapperRegistrarTest
 *
 * @see StreamWrapperRegistrar
 */
final class StreamWrapperRegistrarTest extends TestCase {
    
    private function register(StreamWrapperInterface $stream): string {
        $factory = $this->createStub(StreamWrapperFactoryInterface::class);
        $factory->method('createStreamWrapper')->willReturn($stream);
        StreamWrapperRegistrar::registerStreamWrapper('probe', $factory);
        return 'probe://1';
    }
    
    #[RunInSeparateProcess]
    public function testWriteAndAppendReturnByteCountsAndPreserveContents(): void {
        $resource = Utils::tryFopen('php://temp', 'w+b');
        $url = $this->register(new ResourceStreamWrapper($resource));
        
        $this->assertSame(5, file_put_contents($url, 'hello'));
        $this->assertSame('hello', file_get_contents($url));
        
        rewind($resource);
        $this->assertSame(6, file_put_contents($url, ' world', FILE_APPEND));
        $this->assertSame('hello world', file_get_contents($url));
    }
    
    #[RunInSeparateProcess]
    public function testWritableStreamFlushesAndCloses(): void {
        $resource = Utils::tryFopen('php://temp', 'w+b');
        $url = $this->register(new ResourceStreamWrapper($resource));
        $handle = Utils::tryFopen($url, 'wb');
        
        $this->assertSame(5, fwrite($handle, 'hello'));
        $this->assertTrue(fflush($handle));
        $this->assertTrue(fclose($handle));
        $this->assertSame('hello', file_get_contents($url));
    }
    
    #[RunInSeparateProcess]
    public function testFailedResourceFlushReachesCaller(): void {
        $this->assertTrue(stream_wrapper_register('failflush', FailingFlushStream::class));
        $resource = Utils::tryFopen('failflush://1', 'wb');
        $url = $this->register(new ResourceStreamWrapper($resource));
        $handle = Utils::tryFopen($url, 'wb');
        
        $this->assertSame(5, fwrite($handle, 'hello'));
        $this->assertFalse(fflush($handle));
        $this->assertTrue(FailingFlushStream::$flushAttempted);
        $this->assertTrue(fclose($handle));
    }
    
    #[RunInSeparateProcess]
    public function testWrapperWithoutFlushSupportNeedsNoExtraWork(): void {
        $stream = Utils::streamFor();
        $url = $this->register(new Psr7StreamWrapper($stream));
        $handle = Utils::tryFopen($url, 'wb');
        
        $this->assertSame(5, fwrite($handle, 'hello'));
        $this->assertTrue(fflush($handle));
        $this->assertSame('hello', (string) $stream);
        $this->assertTrue(fclose($handle));
    }
}
