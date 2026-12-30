<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use DOMDocument;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\StringWriterInterface;
use Slothsoft\Core\IO\Writable\Traits\DOMWriterElementFromDocumentTrait;

final class DOMWriterFromStringWriter implements DOMWriterInterface {
    use DOMWriterElementFromDocumentTrait;
    
    public function __construct(
        private readonly StringWriterInterface $source,
        private readonly ?string $documentURI = null,
        private readonly bool $isHtml = false
    ) {
    }
    
    public function toDocument(): DOMDocument {
        $document = DOMHelper::parseDocument($this->source->toString(), $this->isHtml);
        
        if ($this->documentURI !== null) {
            $document->documentURI = $this->documentURI;
        }
        
        return $document;
    }
}

