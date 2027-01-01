<?php
declare(strict_types = 1);

namespace Slothsoft\Core\StreamWrapper;

use GuzzleHttp\Psr7\Utils;
use PHPUnit\Framework\TestCase;

/**
 * ResourceStreamWrapperTest
 *
 * @see ResourceStreamWrapper
 */
final class ResourceStreamWrapperTest extends TestCase {
    
    public function testFlushAndCloseLeaveTheResourceWithItsOwner(): void {
        $resource = Utils::tryFopen('php://temp', 'w+b');
        $wrapper = new ResourceStreamWrapper($resource);
        
        $this->assertSame(5, $wrapper->stream_write('hello'));
        $this->assertTrue($wrapper->stream_flush());
        $this->assertTrue($wrapper->stream_close());
        $this->assertSame('hello', stream_get_contents($resource, -1, 0));
        fclose($resource);
    }
}
