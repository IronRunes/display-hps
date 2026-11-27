<?php

namespace Loom73\Brocade;

use DOMDocument;
use Loom73\Woodframe\Config;
use Loom73\Woodframe\Logger;
use RuntimeException;
use Throwable;

final class Svg
{
    public static function inline(string $file): string
    {
        try {
            $path = self::resolvePath($file);

            $content = file_get_contents($path);

            if ($content === false):
                throw new RuntimeException(
                    'Lettura del file SVG non riuscita.'
                );
            endif;

            return self::extractSvg($content);
        } catch (Throwable $exception) {
            Logger::error(
                source: 'BrocadeSvg',
                message: 'Inclusione del file SVG non riuscita.',
                context: [
                    'file' => $file,
                    'exception_type' => get_class($exception),
                    'detail' => $exception->getMessage(),
                ]
            );

            throw $exception;
        }
    }

    private static function resolvePath(string $file): string
    {
        if (
            $file === ''
            || str_contains($file, "\0")
            || strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'svg'
        ):
            throw new RuntimeException(
                'Nome del file SVG non valido.'
            );
        endif;

        $directory = Config::get(
            'brocade.svg_path',
            ROOT_DIR . '/public_html/public/svg'
        );

        if (!is_string($directory) || $directory === ''):
            throw new RuntimeException(
                'Directory degli SVG non configurata correttamente.'
            );
        endif;

        $root = realpath($directory);

        if ($root === false || !is_dir($root)):
            throw new RuntimeException(
                'Directory degli SVG non disponibile.'
            );
        endif;

        $path = realpath(
            $root . DIRECTORY_SEPARATOR . $file
        );

        if ($path === false || !is_file($path) || !is_readable($path)):
            throw new RuntimeException(
                'File SVG non disponibile o non leggibile.'
            );
        endif;

        $prefix = rtrim($root, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR;

        $insideRoot = PHP_OS_FAMILY === 'Windows'
            ? strncasecmp($path, $prefix, strlen($prefix)) === 0
            : str_starts_with($path, $prefix);

        if (!$insideRoot):
            throw new RuntimeException(
                'Il file SVG si trova fuori dalla directory consentita.'
            );
        endif;

        return $path;
    }

    private static function extractSvg(string $content): string
    {
        $previousErrors = libxml_use_internal_errors(true);

        try {
            $document = new DOMDocument();

            $loaded = $document->loadXML(
                $content,
                LIBXML_NONET
            );

            if (!$loaded || $document->doctype !== null):
                throw new RuntimeException(
                    'Documento SVG non valido o contenente un DOCTYPE.'
                );
            endif;

            $svg = $document->documentElement;

            if (
                $svg === null
                || $svg->localName !== 'svg'
                || $svg->namespaceURI !== 'http://www.w3.org/2000/svg'
            ):
                throw new RuntimeException(
                    'Il documento non contiene una radice SVG valida.'
                );
            endif;

            $markup = $document->saveXML($svg);

            if ($markup === false):
                throw new RuntimeException(
                    'Generazione del markup SVG non riuscita.'
                );
            endif;

            return $markup;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }
    }
}