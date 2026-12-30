<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Delegates;

use Closure;
use Slothsoft\Core\IO\Writable\FileWriterInterface;
use SplFileInfo;

final class FileWriterFromFileDelegate implements FileWriterInterface {
    
    private readonly Closure $delegate;
    
    private ?SplFileInfo $result = null;
    
    /**
     * @param callable(): SplFileInfo $delegate
     */
    public function __construct(callable $delegate) {
        $this->delegate = $delegate(...);
    }
    
    public function toFile(): SplFileInfo {
        return $this->result ??= ($this->delegate)();
    }
}
