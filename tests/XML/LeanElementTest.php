<?php
declare(strict_types = 1);

namespace Slothsoft\Core\XML;

use DOMDocument;
use Ds\Seq;
use PHPUnit\Framework\TestCase;

/**
 * LeanElementTest
 *
 * @see LeanElement
 */
class LeanElementTest extends TestCase {
    
    public function testAttributeValuesAndDefaultsKeepTheirTypes(): void {
        $element = LeanElement::createOneFromArray('root', []);
        $element->setAttribute('count', 0);
        
        $this->assertSame(0, $element->getAttribute('count', false));
        $this->assertFalse($element->getAttribute('missing', false));
        $this->assertNull($element->getAttribute('missing'));
    }
    
    public function testNumericAttributesBecomeStringsOnlyInTheDom(): void {
        $attributes = ['position' => 0, 'size' => 2.5];
        $element = LeanElement::createOneFromArray('image', $attributes);
        
        $node = $element->toElement(new DOMDocument());
        
        $this->assertSame('0', $node->getAttribute('position'));
        $this->assertSame('2.5', $node->getAttribute('size'));
        $this->assertSame($attributes, $element->getAttributes());
    }
    
    public function testSuppliedSequenceRemainsSharedWhenAppendingChildren(): void {
        $first = LeanElement::createOneFromArray('first', []);
        $second = LeanElement::createOneFromArray('second', []);
        $children = new Seq([$first]);
        $parent = LeanElement::createOneFromArray('root', [], $children);
        $parent->appendChild($second);
        
        $this->assertSame($children, $parent->getChildren());
        $this->assertSame([$first, $second], $children->toArray());
    }
    
    public function testIterableChildrenKeepTheirOrderAndSerializedArrayFormat(): void {
        $first = LeanElement::createOneFromArray('first', []);
        $second = LeanElement::createOneFromArray('second', []);
        $children = static function () use ($first, $second): iterable {
            yield 'key' => $first;
            yield 'key' => $second;
        };
        $parent = LeanElement::createOneFromArray('root', [], $children());
        $data = ['root', [], [$first, $second]];
        $this->assertSame($data, $parent->__serialize());
        
        $restored = LeanElement::createOneFromArray('empty', []);
        $restored->__unserialize($data);
        $this->assertSame([$first, $second], [...$restored->getChildren()]);
        $xml = $restored->toDocument()->saveXML();
        $this->assertIsString($xml);
        $this->assertXmlStringEqualsXmlString('<root><first/><second/></root>', $xml);
    }
    
    public function testThatTagGetsSerialized(): void {
        $tag = 'test';
        
        $sut = LeanElement::createOneFromArray($tag, [], []);
        
        $actual = unserialize(serialize($sut));
        
        $this->assertEquals($tag, $actual->getTag());
    }
    
    public function testThatAttributeGetsSerialized(): void {
        $key = 'hello';
        $value = 'world';
        
        $sut = LeanElement::createOneFromArray('tag', [
            $key => $value
        ], []);
        
        $actual = unserialize(serialize($sut));
        
        $this->assertEquals($value, $actual->getAttribute($key));
    }
    
    public function testThatChildGetsSerialized(): void {
        $tag = 'child';
        $key = 'hello';
        $value = 'world';
        
        $child = LeanElement::createOneFromArray($tag, [
            $key => $value
        ], []);
        
        $sut = LeanElement::createOneFromArray('tag', [], [
            $child
        ]);
        
        $actual = unserialize(serialize($sut));
        
        $this->assertEquals($value, $actual->getChildByTag($tag)
            ->getAttribute($key));
    }
    
    public function testGetChildByTag(): void {
        $tag = 'child';
        $key = 'hello';
        $value = 'world';
        
        $child = LeanElement::createOneFromArray($tag, [
            $key => $value
        ], []);
        
        $sut = LeanElement::createOneFromArray('tag', [], [
            $child
        ]);
        
        $result = $sut->getChildByTag($tag);
        $this->assertNotNull($result);
        $this->assertEquals($value, $result->getAttribute($key));
    }
    
    public function testUnserializeMissingFieldsUsesDefaults(): void {
        $sut = LeanElement::createOneFromArray('original', ['key' => 'value']);
        $sut->__unserialize([]);
        $this->assertSame('', $sut->getTag());
        $this->assertSame([], $sut->getAttributes());
        $this->assertSame([], [...$sut->getChildren()]);
    }
    
    public function testCreateTreeRejectsEmptyDocument(): void {
        $this->expectException(\InvalidArgumentException::class);
        LeanElement::createTreeFromDOMDocument(new DOMDocument());
    }
    
}
