<?php

namespace Loom73\Shuttle;

use RuntimeException;
use Throwable;
use Loom73\Weave\Services\GalleryImageProcessor;
use Loom73\Woodframe\Config;
use Loom73\Yarn\AssetStorage;

class GalleryTest
{
    public function __construct(array $args = [])
    {
        if (count($args) !== 1):
            fwrite(
                STDERR,
                'Uso: php shuttle gallery.test "percorso/volantino.jpg"'
                . PHP_EOL
            );

            exit(1);
        endif;

        $temporary = null;
        $lock = null;
        $locked = false;
        $succeeded = false;

        try {
            $storage = new AssetStorage(Config::get('yarn'));

            $directory = $storage->tempRootPath()
                . DIRECTORY_SEPARATOR
                . 'gallery';

            if (
                !is_dir($directory)
                && !mkdir($directory, 0770, true)
                && !is_dir($directory)
            ):
                throw new RuntimeException(
                    'Impossibile creare la directory temporanea.'
                );
            endif;

            $lock = fopen(
                $directory . DIRECTORY_SEPARATOR . 'processing.lock',
                'c'
            );

            if ($lock === false):
                throw new RuntimeException(
                    'Impossibile aprire il lock di elaborazione.'
                );
            endif;

            $locked = flock($lock, LOCK_EX | LOCK_NB);

            if (!$locked):
                throw new RuntimeException(
                    'È già in corso un’elaborazione. Riprova tra poco.'
                );
            endif;

            $temporary = tempnam($directory, 'gallery-test-');

            if ($temporary === false):
                throw new RuntimeException(
                    'Impossibile creare il file temporaneo.'
                );
            endif;

            if (
                realpath(dirname($temporary))
                !== realpath($directory)
            ):
                throw new RuntimeException(
                    'Il file temporaneo non è nella directory prevista.'
                );
            endif;

            $startedAt = microtime(true);

            $processor = new GalleryImageProcessor();

            $result = $processor->process(
                sourcePath: $args[0],
                destinationPath: $temporary
            );

            $succeeded = true;

            echo 'Conversione riuscita.' . PHP_EOL;
            echo 'File: ' . $temporary . PHP_EOL;

            echo 'Dimensioni: '
                . $result['width']
                . ' × '
                . $result['height']
                . ' px'
                . PHP_EOL;

            echo 'Formato: ' . $result['mime_type'] . PHP_EOL;

            echo 'Peso: '
                . number_format(
                    $result['size_bytes'] / 1024,
                    1,
                    ',',
                    '.'
                )
                . ' KiB'
                . PHP_EOL;

            echo 'Durata: '
                . number_format(
                    microtime(true) - $startedAt,
                    2,
                    ',',
                    '.'
                )
                . ' secondi'
                . PHP_EOL;
        } catch (Throwable $exception) {
            fwrite(
                STDERR,
                'Test fallito: '
                . $exception->getMessage()
                . PHP_EOL
            );
        } finally {
            if (
                !$succeeded
                && is_string($temporary)
                && is_file($temporary)
            ):
                @unlink($temporary);
            endif;

            if (is_resource($lock)):
                if ($locked):
                    flock($lock, LOCK_UN);
                endif;

                fclose($lock);
            endif;
        }

        if (!$succeeded):
            exit(1);
        endif;
    }
}