<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Delegates;

use Closure;
use DOMDocument;
use DOMElement;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;

final class DOMWriterFromDOMWriterDelegate implements DOMWriterInterface {
    
    private readonly Closure $delegate;
    
    private ?DOMWriterInterface $result = null;
    
    /**
     * @param callable(): DOMWriterInterface $delegate
     */
    public function __construct(callable $delegate) {
        $this->delegate = $delegate(...);
    }
    
    public function toDocument(): DOMDocument {
        return $this->getWriter()->toDocument();
    }
    
    public function toElement(DOMDocument $targetDoc): DOMElement {
        return $this->getWriter()->toElement($targetDoc);
    }
    
    private function getWriter(): DOMWriterInterface {
        return $this->result ??= ($this->delegate)();
    }
}
