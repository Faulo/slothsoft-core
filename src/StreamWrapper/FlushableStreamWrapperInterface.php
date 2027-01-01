<?php
declare(strict_types = 1);

namespace Slothsoft\Core\StreamWrapper;

/** Wrappers without this interface are assumed to have no pending writes to flush. */
interface FlushableStreamWrapperInterface extends StreamWrapperInterface {
    
    /**
     * Flush pending writes and return false on failure.
     * @see https://www.php.net/manual/en/streamwrapper.stream-flush.php
     */
    public function stream_flush(): bool;
}
