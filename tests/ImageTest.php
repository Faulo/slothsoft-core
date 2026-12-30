<?php
declare(strict_types = 1);

namespace Slothsoft\Core;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * ImageTest
 *
 * @see Image
 *
 */
final class ImageTest extends TestCase {
    
    public function testRejectsTruncatedPngData(): void {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Image decoding requires GD.');
        }
        $file = temp_file(__METHOD__);
        $dest = temp_file(__METHOD__);
        try {
            $this->assertTrue(Image::createSprite($dest, 1, 1));
            // Keep the PNG signature and IHDR chunk, without any image data.
            $header = file_get_contents($dest, false, null, 0, 33);
            $this->assertNotFalse($header);
            file_put_contents($file, $header);
            $this->assertSame('image/png', Image::imageInfo($file)['mime']);
            $this->assertFalse(@Image::splitImage($file, 0, 0, 1, 1));
            $this->assertFalse(@Image::createSprite($dest, 1, 1, imageList: [$file]));
            $this->assertFalse(@Image::addSprite($file, []));
        } finally {
            foreach ([$file, $dest] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }
    }
    
    #[RunInSeparateProcess]
    public function testDisabledBackendsDoNotCreateOutput(): void {
        Image::$IRFANVIEW_ACTIVE = false;
        Image::$FFMPEG_ACTIVE = false;
        Image::$OPTIPNG_ACTIVE = false;
        
        $directory = temp_dir(__CLASS__);
        $sourceFile = $directory . '/source.png';
        $destFile = $directory . '/output.png';
        
        $this->assertFalse(Image::convertFile($sourceFile, $destFile));
        $this->assertFalse(Image::scaleFile($sourceFile, $destFile, 10, 10));
        $this->assertFileDoesNotExist($destFile);
    }
}