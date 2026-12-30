<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use DOMDocument;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\FileWriterInterface;
use Slothsoft\Core\IO\Writable\Traits\DOMWriterElementFromDocumentTrait;

final class DOMWriterFromFileWriter implements DOMWriterInterface {
    use DOMWriterElementFromDocumentTrait;
    
    public function __construct(
        private readonly FileWriterInterface $source,
        private readonly ?string $documentURI = null,
        private readonly bool $isHtml = false
    ) {
    }
    
    public function toDocument(): DOMDocument {
        $document = DOMHelper::loadDocument((string) $this->source->toFile(), $this->isHtml);
        
        if ($this->documentURI !== null) {
            $document->documentURI = $this->documentURI;
        }
        
        return $document;
    }
}

