<?php

namespace Loom73\Weave\Services;

use Imagick;
use RuntimeException;
use Throwable;
use Loom73\Woodframe\Config;
use Loom73\Woodframe\Logger;

class GalleryImageProcessor
{
    public function process(
        string $sourcePath,
        string $destinationPath
    ): array {
        $image = null;
        $writeStarted = false;

        try {
            if (!extension_loaded('imagick')):
                throw new RuntimeException(
                    'L’estensione Imagick non è disponibile.'
                );
            endif;

            $source = realpath($sourcePath);
            $destinationDirectory = realpath(dirname($destinationPath));

            if (
                $source === false
                || !is_file($source)
                || !is_readable($source)
            ):
                throw new RuntimeException(
                    'Immagine originale non disponibile.'
                );
            endif;

            if (
                $destinationDirectory === false
                || !is_writable($destinationDirectory)
            ):
                throw new RuntimeException(
                    'Directory di elaborazione non disponibile.'
                );
            endif;

            // Non sovrascrivere l’originale, neppure tramite symlink.
            if (
                realpath($destinationPath) === $source
                || is_link($destinationPath)
            ):
                throw new RuntimeException(
                    'Destinazione dell’immagine non valida.'
                );
            endif;

            $maxPixels = (int) Config::get(
                'gallery.images.max_pixels',
                25_000_000
            );

            $maxWidth = (int) Config::get(
                'gallery.images.display.max_width',
                1080
            );

            $maxHeight = (int) Config::get(
                'gallery.images.display.max_height',
                1760
            );

            $quality = (int) Config::get(
                'gallery.images.display.quality',
                92
            );

            $allowUpscale = (bool) Config::get(
                'gallery.images.display.allow_upscale',
                false
            );

            $lossless = (bool) Config::get(
                'gallery.images.display.lossless',
                false
            );

            $format = Config::get(
                'gallery.images.display.format',
                'webp'
            );

            if (
                $maxPixels < 1
                || $maxWidth < 1
                || $maxHeight < 1
                || $quality < 1
                || $quality > 100
                || $format !== 'webp'
            ):
                throw new RuntimeException(
                    'Configurazione delle immagini gallery non valida.'
                );
            endif;

            // Controllo preliminare prima della decodifica completa.
            $info = @getimagesize($source);

            if (
                $info === false
                || !in_array(
                    $info[2],
                    [IMAGETYPE_JPEG, IMAGETYPE_PNG],
                    true
                )
            ):
                throw new RuntimeException(
                    'Sono ammesse soltanto immagini JPEG e PNG.'
                );
            endif;

            if (
                $info[0] < 1
                || $info[1] < 1
                || $info[0] > $maxPixels / $info[1]
            ):
                throw new RuntimeException(
                    'L’immagine supera il limite di pixel consentito.'
                );
            endif;

            $image = new Imagick();

            // Decoder esplicito, scelto dal formato rilevato.
            $decoder = $info[2] === IMAGETYPE_JPEG ? 'JPEG:' : 'PNG:';

            $image->pingImage($decoder . $source);

            if ($image->getNumberImages() !== 1):
                throw new RuntimeException(
                    'Sono ammesse soltanto immagini statiche.'
                );
            endif;

            $image->clear();
            $image->readImage($decoder . $source);

            if ($image->getNumberImages() !== 1):
                throw new RuntimeException(
                    'Sono ammesse soltanto immagini statiche.'
                );
            endif;

            $image->autoOrient();
            $image->setImageOrientation(Imagick::ORIENTATION_TOPLEFT);

            $srgbProfile = $this->convertToSrgb($image);

            $width = $image->getImageWidth();
            $height = $image->getImageHeight();

            $scale = min(
                $maxWidth / $width,
                $maxHeight / $height
            );

            if (!$allowUpscale):
                $scale = min(1.0, $scale);
            endif;

            $targetWidth = max(1, (int) round($width * $scale));
            $targetHeight = max(1, (int) round($height * $scale));

            if (
                $targetWidth !== $width
                || $targetHeight !== $height
            ):
                $image->resizeImage(
                    $targetWidth,
                    $targetHeight,
                    Imagick::FILTER_LANCZOS,
                    1
                );
            endif;

            $image->setImagePage(0, 0, 0, 0);

            // Elimina EXIF, commenti e profili dopo la conversione.
            // Riassocia soltanto il profilo sRGB di destinazione.
            $image->stripImage();
            $image->profileImage('icc', $srgbProfile);

            $image->setImageFormat('webp');
            $image->setImageCompressionQuality($quality);

            $image->setOption(
                'webp:lossless',
                $lossless ? 'true' : 'false'
            );

            $writeStarted = true;

            if (!$image->writeImage($destinationPath)):
                throw new RuntimeException(
                    'Scrittura del WebP non riuscita.'
                );
            endif;

            clearstatcache(true, $destinationPath);

            $size = filesize($destinationPath);

            if ($size === false || $size < 1):
                throw new RuntimeException(
                    'Il WebP generato è vuoto o non disponibile.'
                );
            endif;

            return [
                'width' => $image->getImageWidth(),
                'height' => $image->getImageHeight(),
                'mime_type' => 'image/webp',
                'extension' => 'webp',
                'size_bytes' => $size,
            ];
        } catch (Throwable $exception) {
            if ($writeStarted && is_file($destinationPath)):
                @unlink($destinationPath);
            endif;

            Logger::error(
                source: 'GalleryImageProcessor',
                message: 'Elaborazione dell’immagine non riuscita.',
                context: [
                    'exception_type' => get_class($exception),
                    'error_code' => $exception->getCode(),
                    'detail' => $exception->getMessage(),
                ]
            );

            throw $exception;
        } finally {
            if ($image instanceof Imagick):
                $image->clear();
            endif;
        }
    }

    private function convertToSrgb(Imagick $image): string
    {
        $profilePath = Config::get('gallery.images.srgb_profile');

        if (
            !is_string($profilePath)
            || !is_file($profilePath)
            || !is_readable($profilePath)
        ):
            throw new RuntimeException(
                'Profilo sRGB non configurato o non leggibile.'
            );
        endif;

        $srgbProfile = @file_get_contents($profilePath);

        if ($srgbProfile === false || $srgbProfile === ''):
            throw new RuntimeException(
                'Impossibile leggere il profilo sRGB.'
            );
        endif;

        $profiles = $image->getImageProfiles('icc', false);

        if ($profiles !== []):
            // Con un profilo sorgente presente, applica la
            // conversione ICC verso quello di destinazione.
            $image->profileImage('icc', $srgbProfile);

            return $srgbProfile;
        endif;

        $colorspace = $image->getImageColorspace();

        if (
            !in_array(
                $colorspace,
                [
                    Imagick::COLORSPACE_SRGB,
                    Imagick::COLORSPACE_RGB,
                    Imagick::COLORSPACE_GRAY,
                ],
                true
            )
        ):
            throw new RuntimeException(
                'L’immagine richiede un profilo colore incorporato. '
                . 'Esportala in sRGB oppure includi il profilo originale.'
            );
        endif;

        if ($colorspace !== Imagick::COLORSPACE_SRGB):
            $image->transformImageColorspace(Imagick::COLORSPACE_SRGB);
        endif;

        // Senza ICC sorgente, assegna il profilo ai dati ormai sRGB.
        $image->profileImage('icc', $srgbProfile);

        return $srgbProfile;
    }
}