<?php
declare(strict_types = 1);

namespace Slothsoft\Core\StreamWrapper;

use Psr\Http\Message\StreamInterface;
use RuntimeException;

final class Psr7StreamWrapper implements StreamWrapperInterface {
    
    public function __construct(private readonly StreamInterface $stream) {
    }
    
    /**
     * @return array<mixed>
     */
    public function stream_stat(): array {
        return [];
    }
    
    public function stream_eof(): bool {
        return $this->stream->eof();
    }
    
    public function stream_seek(int $offset, int $whence = SEEK_SET): int {
        try {
            $this->stream->seek($offset, $whence);
            return 0;
        } catch (RuntimeException) {
            return -1;
        }
    }
    
    public function stream_read(int $count): string|false {
        try {
            return $this->stream->read($count);
        } catch (RuntimeException) {
            return false;
        }
    }
    
    public function stream_write(string $data): int|false {
        try {
            return $this->stream->write($data);
        } catch (RuntimeException) {
            return false;
        }
    }
    
    public function stream_tell(): int|false {
        try {
            return $this->stream->tell();
        } catch (RuntimeException) {
            return false;
        }
    }
    
    public function stream_close(): bool {
        try {
            $this->stream->close();
            return true;
        } catch (RuntimeException) {
            return false;
        }
    }
}
