<?php
declare(strict_types = 1);

namespace Slothsoft\Core\StreamWrapper;

/** PHP stream fixture that accepts writes but fails to flush them. */
final class FailingFlushStream {
    
    /** @var resource|null */
    public $context;
    
    public static bool $flushAttempted = false;
    
    public function stream_open(): bool {
        return true;
    }
    
    public function stream_seek(int $offset, int $whence): bool {
        return $offset === 0 && $whence === SEEK_SET;
    }
    
    public function stream_tell(): int {
        return 0;
    }
    
    public function stream_write(string $data): int {
        return strlen($data);
    }
    
    public function stream_flush(): bool {
        self::$flushAttempted = true;
        return false;
    }
}
