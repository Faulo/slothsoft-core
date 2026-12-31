<?php
declare(strict_types = 1);

namespace Slothsoft\Core\XML;

use DOMDocument;
use DOMElement;
use DOMException;
use DOMNode;
use DOMNodeList;
use Ds\Seq;
use InvalidArgumentException;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\Traits\DOMWriterDocumentFromElementTrait;

/**
 * Lightweight DOM element tree that can write itself back to a DOM document.
 *
 * @author Daniel Schulz
 * @since 2018-03-01
 */
final class LeanElement implements DOMWriterInterface {
    use DOMWriterDocumentFromElementTrait;
    
    /**
     * @param DOMNodeList<DOMNode> $domNodeList
     * @return list<LeanElement>
     */
    public static function createTreeListFromDOMNodeList(DOMNodeList $domNodeList): array {
        $ret = [];
        foreach ($domNodeList as $domNode) {
            if ($domNode instanceof DOMElement) {
                $ret[] = self::createTreeFromDOMElement($domNode);
            }
        }
        return $ret;
    }
    
    /**
     * @throws InvalidArgumentException
     */
    public static function createTreeFromDOMDocument(DOMDocument $domDocument): LeanElement {
        $element = $domDocument->documentElement;
        if ($element === null) {
            throw new InvalidArgumentException('The document has no document element.');
        }
        return self::createTreeFromDOMElement($element);
    }
    
    public static function createTreeFromDOMElement(DOMElement $domElement): LeanElement {
        return self::createOneFromDOMElement($domElement, self::createTreeListFromDOMNodeList($domElement->childNodes));
    }
    
    /**
     * @param array<LeanElement> $children
     */
    public static function createOneFromDOMElement(DOMElement $element, array $children = []): LeanElement {
        $tag = $element->localName ?? $element->tagName;
        $attributes = [];
        foreach ($element->attributes as $attr) {
            $attributes[$attr->name] = $attr->value;
        }
        return self::createOneFromArray($tag, $attributes, $children);
    }
    
    /**
     * @param array<string, mixed> $attributes
     * @param iterable<LeanElement> $children
     */
    public static function createOneFromArray(string $tag, array $attributes, iterable $children = []): LeanElement {
        return new LeanElement($tag, $attributes, $children instanceof Seq
            ? $children
            : new Seq($children));
    }
    
    /**
     * @param array<string, mixed> $attributes
     * @param Seq<LeanElement> $children
     */
    private function __construct(
        private string $tag,
        private array $attributes,
        private Seq $children
    ) {
    }
    
    public function getTag(): string {
        return $this->tag;
    }
    
    public function hasAttribute(string $key): bool {
        return isset($this->attributes[$key]);
    }
    
    public function getAttribute(string $key, mixed $default = null): mixed {
        return $this->attributes[$key] ?? $default;
    }
    
    public function setAttribute(string $key, mixed $val): void {
        $this->attributes[$key] = $val;
    }
    
    /**
     * @return array<string, mixed>
     */
    public function getAttributes(): array {
        return $this->attributes;
    }
    
    public function appendChild(LeanElement $child): void {
        $this->children[] = $child;
    }
    
    /**
     * @return iterable<int, LeanElement>
     */
    public function getChildren(): iterable {
        return $this->children;
    }
    
    public function getChildByTag(string $tag): ?LeanElement {
        foreach ($this->children as $child) {
            if ($child->getTag() === $tag) {
                return $child;
            }
        }
        return null;
    }
    
    /**
     * @throws DOMException
     */
    public function toElement(DOMDocument $targetDoc): DOMElement {
        $element = $targetDoc->createElement($this->tag);
        foreach ($this->attributes as $key => $val) {
            $element->setAttribute($key, (string) $val);
        }
        foreach ($this->children as $child) {
            $element->appendChild($child->toElement($targetDoc));
        }
        return $element;
    }
    
    /**
     * @param array<string, mixed> $attributes
     */
    public function withAttributes(array $attributes): LeanElement {
        $ret = clone $this;
        foreach ($attributes as $key => $val) {
            $ret->setAttribute($key, $val);
        }
        return $ret;
    }
    
    /**
     * @return array{string, array<string, mixed>, array<int, LeanElement>}
     */
    public function __serialize(): array {
        return [
            $this->tag,
            $this->attributes,
            $this->children->toArray()
        ];
    }
    
    /**
     * @param array{0?: string, 1?: array<string, mixed>, 2?: array<int, LeanElement>} $data
     */
    public function __unserialize(array $data): void {
        $this->tag = (string) ($data[0] ?? '');
        $this->attributes = (array) ($data[1] ?? []);
        $this->children = new Seq((array) ($data[2] ?? []));
    }
}
