<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Delegates;

use Closure;
use DOMDocument;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\Traits\DOMWriterElementFromDocumentTrait;

final class DOMWriterFromDocumentDelegate implements DOMWriterInterface {
    use DOMWriterElementFromDocumentTrait;
    
    private readonly Closure $delegate;
    
    private ?DOMDocument $result = null;
    
    /**
     * @param callable(): DOMDocument $delegate
     */
    public function __construct(callable $delegate) {
        $this->delegate = $delegate(...);
    }
    
    public function toDocument(): DOMDocument {
        return $this->result ??= ($this->delegate)();
    }
}
