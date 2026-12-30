<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Delegates;

use Closure;
use DOMDocument;
use DOMElement;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\Traits\DOMWriterDocumentFromElementTrait;

final class DOMWriterFromElementDelegate implements DOMWriterInterface {
    use DOMWriterDocumentFromElementTrait;
    
    private readonly Closure $delegate;
    
    private ?DOMElement $result = null;
    
    /**
     * @param callable(DOMDocument): DOMElement $delegate
     */
    public function __construct(callable $delegate) {
        $this->delegate = $delegate(...);
    }
    
    public function toElement(DOMDocument $targetDoc): DOMElement {
        $this->result ??= ($this->delegate)($targetDoc);
        $element = $this->result->ownerDocument === $targetDoc
            ? $this->result
            : $targetDoc->importNode($this->result, true);
        assert($element instanceof DOMElement);
        return $element;
    }
}
