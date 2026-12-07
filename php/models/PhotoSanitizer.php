<?php
declare(strict_types=1);

final class PhotoSanitizer
{
    public static function clean(string $path, array $info): string
    {
        if (!class_exists(Imagick::class)) {
            throw new RuntimeException('Photo uploads require the PHP Imagick extension.');
        }
        $format = ['jpg'=>'JPEG', 'png'=>'PNG', 'gif'=>'GIF', 'webp'=>'WEBP'][$info['extension']];
        $image = new Imagick();
        try {
            // Inspect animation dimensions before allocating decoded frames.
            $input = $format . ':' . $path;
            $image->pingImage($input);
            $pixels = 0;
            foreach ($image as $frame) {
                $canvas = $frame->getImagePage();
                $pixels += max($frame->getImageWidth(), $canvas['width']) * max($frame->getImageHeight(), $canvas['height']);
                if ($pixels > 40000000 || $image->getNumberImages() > 512) {
                    throw new InvalidArgumentException('The decoded photo or animation is too large.');
                }
            }
            $image->clear();
            $image->readImage($input);
            foreach ($image as $frame) {
                $frame->autoOrient();
                $frame->stripImage();
                $frame->setImageFormat($format);
            }
            $image->setFirstIterator();
            $bytes = $image->getImagesBlob();
            if (!$bytes || strlen($bytes) > 8 * 1024 * 1024) {
                throw new InvalidArgumentException('The processed photo exceeds the 8 MB limit.');
            }
            return $bytes;
        } catch (ImagickException $e) {
            throw new InvalidArgumentException('The photo could not be safely processed.', 0, $e);
        } finally {
            $image->clear();
        }
    }
}
