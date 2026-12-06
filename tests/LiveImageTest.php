<?php

declare(strict_types=1);

namespace Imaginaria\LiveImage\Tests;

use Imaginaria\LiveImage\LiveImage;
use Imaginaria\LiveImage\LiveImageException;
use Imaginaria\LiveImage\LiveImageInterface;
use PHPUnit\Framework\TestCase;

/**
 * Regression tests for the PHP 8.2 compatibility fixes (1.99.x).
 *
 * Image fixtures are generated on the fly so the suite has no binary assets.
 */
final class LiveImageTest extends TestCase
{
    private string $dir;
    private string $png;
    private string $jpeg;
    private string $opaqueGif;
    private string $transparentGif;
    private string $oddPng;
    private string $font;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/liveimage-' . bin2hex(random_bytes(8));
        if (!mkdir($this->dir, 0777, true) && !is_dir($this->dir)) {
            self::fail('Cannot create temp directory: ' . $this->dir);
        }

        $this->png            = $this->dir . '/base.png';
        $this->jpeg           = $this->dir . '/base.jpg';
        $this->opaqueGif      = $this->dir . '/opaque.gif';
        $this->transparentGif = $this->dir . '/transparent.gif';
        $this->oddPng         = $this->dir . '/odd.png';
        $this->font           = dirname(__DIR__) . '/src/fonts/arial.ttf';

        $this->writeTrueColorPng($this->png, 300, 200);
        $this->writeJpeg($this->jpeg, 300, 200);
        $this->writeOpaqueGif($this->opaqueGif, 100, 80);
        $this->writeTransparentGif($this->transparentGif, 100, 80);
        $this->writeTrueColorPng($this->oddPng, 301, 200);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            @unlink($file);
        }

        @rmdir($this->dir);
    }

    public function testImplementsInterface(): void
    {
        self::assertTrue(is_subclass_of(LiveImage::class, LiveImageInterface::class));
    }

    public function testConstructsPngAndReportsParams(): void
    {
        $image = new LiveImage($this->png);

        self::assertSame(300, $image->get_image_params('width'));
        self::assertSame(200, $image->get_image_params('height'));
        self::assertSame('png', $image->get_image_params('format'));
        self::assertTrue($image->get_image_params('truecolor'));
        self::assertFalse($image->get_image_params('unknown'));
        self::assertFalse($image->get_last_error());
    }

    public function testConstructsJpegAndGif(): void
    {
        self::assertSame('jpg', (new LiveImage($this->jpeg))->get_image_params('format'));
        self::assertSame('gif', (new LiveImage($this->opaqueGif))->get_image_params('format'));
        self::assertSame('gif', (new LiveImage($this->transparentGif))->get_image_params('format'));
    }

    public function testGetImageReturnsGdImage(): void
    {
        self::assertInstanceOf(\GdImage::class, (new LiveImage($this->png))->get_image());
    }

    public function testConstructorThrowsForMissingFileWithoutWarnings(): void
    {
        $exception = null;

        $this->assertNoPhpErrors(function () use (&$exception): void {
            try {
                new LiveImage($this->dir . '/missing.png');
            } catch (LiveImageException $e) {
                $exception = $e;
            }
        });

        self::assertInstanceOf(LiveImageException::class, $exception);
        self::assertSame(3, $exception->getCode());
    }

    public function testResizeOpaqueGifIsPhp8Safe(): void
    {
        $this->assertNoPhpErrors(function (): void {
            $image = new LiveImage($this->opaqueGif);

            self::assertTrue($image->resize(50, 40));
            self::assertSame(50, $image->get_image_params('width'));
            self::assertSame(40, $image->get_image_params('height'));
        });
    }

    public function testCropOpaqueGifIsPhp8Safe(): void
    {
        $this->assertNoPhpErrors(function (): void {
            $image = new LiveImage($this->opaqueGif);

            self::assertTrue($image->crop(50, 40, 0, 0));
        });
    }

    public function testResizeTransparentGif(): void
    {
        $this->assertNoPhpErrors(function (): void {
            $image = new LiveImage($this->transparentGif);

            self::assertTrue($image->resize(50, 40));
        });
    }

    public function testResizeScalePreservesAspectRatio(): void
    {
        $image = new LiveImage($this->png);

        self::assertTrue($image->resize(150, null, true));
        self::assertSame(150, $image->get_image_params('width'));
        self::assertSame(100, $image->get_image_params('height'));
    }

    public function testCropSquareOnOddSizeIsPhp8Safe(): void
    {
        $this->assertNoPhpErrors(function (): void {
            $image = new LiveImage($this->oddPng);

            self::assertTrue($image->cropSquare());
            self::assertSame(200, $image->get_image_params('width'));
            self::assertSame(200, $image->get_image_params('height'));
        });
    }

    public function testCropProportionIsPhp8Safe(): void
    {
        $this->assertNoPhpErrors(function (): void {
            $image = new LiveImage($this->oddPng);

            self::assertTrue($image->cropProportion($image, 4, 3));
        });
    }

    public function testCropWithNonPositiveSizeReturnsFalse(): void
    {
        $image = new LiveImage($this->png);

        self::assertFalse($image->crop(0, 0, 0, 0));
        self::assertNotFalse($image->get_last_error());
    }

    public function testDestroyAllIsIdempotent(): void
    {
        $image = new LiveImage($this->png);

        self::assertTrue($image->destroy_all());
        self::assertTrue($image->destroy_all());
    }

    public function testSetImageRejectsInvalidArgument(): void
    {
        $image = new LiveImage($this->png);

        self::assertFalse($image->set_image('not-an-image'));
        self::assertSame('Failed image resource given', $image->get_last_error());
    }

    public function testSetImageAcceptsGdImage(): void
    {
        $image = new LiveImage($this->png);

        self::assertTrue($image->set_image(imagecreatetruecolor(20, 10)));
        self::assertSame(20, $image->get_image_params('width'));
        self::assertSame(10, $image->get_image_params('height'));
    }

    public function testRoundCornersIsDeprecationFree(): void
    {
        $this->assertNoPhpErrors(function (): void {
            $image = new LiveImage($this->png);

            self::assertTrue($image->round_corners(5, 5));
        });
    }

    public function testTtfTextWithoutExplicitColorIsWarningFree(): void
    {
        $this->assertNoPhpErrors(function (): void {
            $image = new LiveImage($this->png);
            $image->set_font(20, 0, $this->font);

            self::assertIsArray($image->ttf_text('Hello'));
        });
    }

    public function testTtfTextUnicode(): void
    {
        $image = new LiveImage($this->png);
        $image->set_font(18, 0, $this->font);
        $image->set_color(0, 0, 0, 0);

        self::assertIsArray($image->ttf_text('Привет', 0, 50, true));
    }

    public function testWatermarkWithInvalidFontReturnsFalse(): void
    {
        $this->assertNoPhpErrors(function (): void {
            $image = new LiveImage($this->png);
            $image->set_font(18, 0, $this->dir . '/missing.ttf');

            self::assertFalse($image->watermark('WM'));
            self::assertNotFalse($image->get_last_error());
        });
    }

    public function testWatermarkWithValidFont(): void
    {
        $this->assertNoPhpErrors(function (): void {
            $image = new LiveImage($this->png);
            $image->set_font(18, 0, $this->font);

            self::assertTrue($image->watermark('WM', [10, 10]));
            self::assertTrue($image->watermark('WM', ['1/2', '1/2']));
            self::assertTrue($image->watermark('WM', ['-10', '-10']));
        });
    }

    public function testPasteImageMissingFileReturnsFalseWithoutWarnings(): void
    {
        $this->assertNoPhpErrors(function (): void {
            $image = new LiveImage($this->png);

            self::assertFalse($image->paste_image($this->dir . '/missing.jpg'));
        });
    }

    public function testPasteImageCopiesImage(): void
    {
        $image = new LiveImage($this->png);

        self::assertTrue($image->paste_image($this->jpeg, false, [0, 0]));
    }

    public function testOutputWritesFile(): void
    {
        $image = new LiveImage($this->png);
        $out   = $this->dir . '/out.jpg';

        $image->output('jpg', $out);

        self::assertFileExists($out);
        $size = getimagesize($out);
        self::assertIsArray($size);
        self::assertSame('image/jpeg', $size['mime']);
    }

    public function testColorHelpers(): void
    {
        $image = new LiveImage($this->png);

        self::assertIsInt($image->setColor(10, 20, 30));
        self::assertIsInt($image->rgb(10, 20, 30));
        $image->set_jpg_quality(80);
    }

    /**
     * Run a callback while collecting any PHP warning/notice/deprecation.
     *
     * @return list<string>
     */
    private function capturePhpErrors(callable $callback): array
    {
        $errors = [];

        set_error_handler(static function (int $severity, string $message, string $file, int $line) use (&$errors): bool {
            // Respect the @-operator: a suppressed diagnostic is not an issue.
            if ((error_reporting() & $severity) === 0) {
                return true;
            }

            $errors[] = sprintf('[%d] %s in %s:%d', $severity, $message, $file, $line);

            return true;
        });

        try {
            $callback();
        } finally {
            restore_error_handler();
        }

        return $errors;
    }

    private function assertNoPhpErrors(callable $callback): void
    {
        $errors = $this->capturePhpErrors($callback);

        self::assertSame([], $errors, "Unexpected PHP diagnostics:\n" . implode("\n", $errors));
    }

    private function writeTrueColorPng(string $path, int $width, int $height): void
    {
        $image = imagecreatetruecolor($width, $height);
        imagefilledrectangle(
            $image,
            0,
            0,
            $width - 1,
            $height - 1,
            imagecolorallocate($image, 200, 50, 50)
        );
        imagepng($image, $path);
        imagedestroy($image);
    }

    private function writeJpeg(string $path, int $width, int $height): void
    {
        $image = imagecreatetruecolor($width, $height);
        imagefilledrectangle(
            $image,
            0,
            0,
            $width - 1,
            $height - 1,
            imagecolorallocate($image, 50, 120, 200)
        );
        imagejpeg($image, $path, 90);
        imagedestroy($image);
    }

    private function writeOpaqueGif(string $path, int $width, int $height): void
    {
        $image = imagecreate($width, $height);
        imagefilledrectangle(
            $image,
            0,
            0,
            $width - 1,
            $height - 1,
            imagecolorallocate($image, 10, 120, 10)
        );
        imagegif($image, $path);
        imagedestroy($image);
    }

    private function writeTransparentGif(string $path, int $width, int $height): void
    {
        $image = imagecreate($width, $height);
        $background = imagecolorallocate($image, 0, 0, 0);
        imagecolortransparent($image, $background);
        imagefilledrectangle(
            $image,
            10,
            10,
            $width - 11,
            $height - 11,
            imagecolorallocate($image, 255, 0, 0)
        );
        imagegif($image, $path);
        imagedestroy($image);
    }
}
