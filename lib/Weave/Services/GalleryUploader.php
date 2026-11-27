<?php

namespace Loom73\Weave\Services;

use InvalidArgumentException;
use RuntimeException;
use Throwable;
use Loom73\Beam\Connection;
use Loom73\Beam\QueryResult;
use Loom73\Weave\Models\Gallery;
use Loom73\Weave\Models\GalleryImage;
use Loom73\Woodframe\Config;
use Loom73\Woodframe\Logger;
use Loom73\Yarn\Asset;
use Loom73\Yarn\AssetPolicy;
use Loom73\Yarn\AssetStorage;
use Loom73\Yarn\AssetValidator;

class GalleryUploader
{
    public function upload(array $file, int $uploadedBy): QueryResult
    {
        $phase = 'configuration';

        $pdo = null;
        $storage = null;
        $lock = null;
        $locked = false;
        $temporary = null;

        $storedFiles = [];
        $originalAssetId = null;
        $displayAssetId = null;

        $transactionStarted = false;
        $commitAttempted = false;
        $committed = false;

        try {
            if ($uploadedBy < 1):
                throw new InvalidArgumentException(
                    'Utente del caricamento non valido.'
                );
            endif;

            $config = Config::get('yarn');

            if (!is_array($config)):
                throw new RuntimeException(
                    'Configurazione Yarn non disponibile.'
                );
            endif;

            $storage = new AssetStorage($config);
            $policy = new AssetPolicy();

            // Le policy risolvono gli slug nei rispettivi ID numerici.
            $originalPolicy = $policy->resolve(
                ownerType: 'gallery',
                ownerSlot: 'originals',
                visibility: Asset::VISIBILITY_PRIVATE,
                replaceExisting: false
            );

            $displayPolicy = $policy->resolve(
                ownerType: 'gallery',
                ownerSlot: 'display',
                visibility: Asset::VISIBILITY_PUBLIC,
                replaceExisting: false
            );

            $originalConfig = $config;
            $originalConfig['allowed_mimes'] = [
                'image/jpeg' => ['jpg', 'jpeg'],
                'image/png' => ['png'],
            ];

            $displayConfig = $config;
            $displayConfig['allowed_mimes'] = [
                'image/webp' => ['webp'],
            ];

            $originalValidator = new AssetValidator($originalConfig);
            $displayValidator = new AssetValidator($displayConfig);

            $phase = 'validate_original';

            $originalValidation = $originalValidator
                ->validateUploadedFile($file);

            if ($originalValidation->fails()):
                throw new InvalidArgumentException(
                    implode(' ', $originalValidation->errors)
                );
            endif;

            $phase = 'prepare_workspace';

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

            $temporary = tempnam($directory, 'gallery-');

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

            $phase = 'store_original';

            $original = $storage->storeUploadedFile(
                tmpPath: $file['tmp_name'],
                extension: $originalValidation->extension,
                originalName: $originalValidation->originalName
            );

            $storedFiles[] = $original;

            $phase = 'conversion';

            $processor = new GalleryImageProcessor();

            $imageInfo = $processor->process(
                sourcePath: $original['absolute_path'],
                destinationPath: $temporary
            );

            $phase = 'validate_display';

            $displayName = pathinfo(
                    $originalValidation->originalName,
                    PATHINFO_FILENAME
                ) . '.webp';

            $displayValidation = $displayValidator->validateLocalFile(
                $temporary,
                $displayName
            );

            if ($displayValidation->fails()):
                throw new RuntimeException(
                    implode(' ', $displayValidation->errors)
                );
            endif;

            $phase = 'store_display';

            $display = $storage->storeLocalFile(
                sourcePath: $temporary,
                extension: 'webp',
                originalName: $displayName
            );

            $storedFiles[] = $display;

            $phase = 'register_assets';

            $pdo = Connection::pdo();

            if ($pdo->inTransaction()):
                throw new RuntimeException(
                    'Il caricamento richiede una transazione autonoma.'
                );
            endif;

            $assets = new Asset($pdo);
            $slides = new GalleryImage($pdo);

            $pdo->beginTransaction();
            $transactionStarted = true;

            $registeredOriginal = $assets->register(
                storedFile: $original,
                validation: $originalValidation,
                ownerType: 'gallery',
                ownerId: (string) Gallery::ID,
                ownerSlot: 'originals',
                assetType: $originalPolicy['asset_type_id'],
                uploadedBy: $uploadedBy,
                visibility: $originalPolicy['visibility']
            );

            if ($registeredOriginal->fails()):
                throw $registeredOriginal->exception()
                    ?? new RuntimeException(
                        'Registrazione dell’originale non riuscita.'
                    );
            endif;

            $originalAssetId = $registeredOriginal->insertId;

            $registeredDisplay = $assets->register(
                storedFile: $display,
                validation: $displayValidation,
                ownerType: 'gallery',
                ownerId: (string) Gallery::ID,
                ownerSlot: 'display',
                assetType: $displayPolicy['asset_type_id'],
                uploadedBy: $uploadedBy,
                visibility: $displayPolicy['visibility']
            );

            if ($registeredDisplay->fails()):
                throw $registeredDisplay->exception()
                    ?? new RuntimeException(
                        'Registrazione del WebP non riuscita.'
                    );
            endif;

            $displayAssetId = $registeredDisplay->insertId;

            $phase = 'create_slide';

            $slide = $slides->append(
                originalAssetId: $originalAssetId,
                displayAssetId: $displayAssetId
            );

            if ($slide->fails()):
                throw $slide->exception()
                    ?? new RuntimeException(
                        'Inserimento della slide non riuscito.'
                    );
            endif;

            $phase = 'commit';
            $commitAttempted = true;

            $pdo->commit();
            $committed = true;

            return QueryResult::success(
                rows: 1,
                insertId: $slide->insertId,
                data: [
                    (object) [
                        'original_asset_id' => $originalAssetId,
                        'display_asset_id' => $displayAssetId,
                        'width' => $imageInfo['width'],
                        'height' => $imageInfo['height'],
                    ],
                ]
            );
        } catch (Throwable $exception) {
            Logger::error(
                source: 'GalleryUploader',
                message: 'Caricamento della slide interrotto.',
                context: [
                    'phase' => $phase,
                    'original_asset_id' => $originalAssetId,
                    'display_asset_id' => $displayAssetId,
                    'exception_type' => get_class($exception),
                    'error_code' => $exception->getCode(),
                    // Il processor registra già il dettaglio tecnico.
                    'detail' => $phase === 'conversion'
                        ? 'Vedere il precedente errore del processor.'
                        : $exception->getMessage(),
                ]
            );

            $safeToDelete = !$commitAttempted;

            if ($transactionStarted && !$committed):
                try {
                    if ($pdo->inTransaction()):
                        $pdo->rollBack();
                        $safeToDelete = true;
                    endif;
                } catch (Throwable $rollbackError) {
                    $safeToDelete = false;

                    Logger::error(
                        source: 'GalleryUploader',
                        message: 'Rollback non riuscito; file conservati.',
                        context: [
                            'original_asset_id' => $originalAssetId,
                            'display_asset_id' => $displayAssetId,
                            'detail' => $rollbackError->getMessage(),
                        ]
                    );
                }
            endif;

            if ($safeToDelete && $storage instanceof AssetStorage):
                foreach ($storedFiles as $stored):
                    $this->cleanupStoredFile($storage, $stored);
                endforeach;
            elseif ($storedFiles !== []):
                Logger::error(
                    source: 'GalleryUploader',
                    message: 'Esito della transazione incerto. '
                    . 'Verificare database e file prima della pulizia.',
                    context: [
                        'files' => array_column(
                            $storedFiles,
                            'relative_path'
                        ),
                        'original_asset_id' => $originalAssetId,
                        'display_asset_id' => $displayAssetId,
                    ]
                );
            endif;

            return QueryResult::failure($exception);
        } finally {
            if (is_string($temporary) && is_file($temporary)):
                if (!@unlink($temporary)):
                    Logger::error(
                        source: 'GalleryUploader',
                        message: 'Eliminazione del temporaneo non riuscita.',
                        context: ['path' => $temporary]
                    );
                endif;
            endif;

            if (is_resource($lock)):
                if ($locked):
                    flock($lock, LOCK_UN);
                endif;

                fclose($lock);
            endif;
        }
    }

    private function cleanupStoredFile(
        AssetStorage $storage,
        array $stored
    ): void {
        try {
            $path = $stored['relative_path'];

            if ($storage->exists($path)):
                if (!$storage->delete($path)):
                    throw new RuntimeException(
                        'Eliminazione del file non riuscita.'
                    );
                endif;
            endif;
        } catch (Throwable $exception) {
            Logger::error(
                source: 'GalleryUploader',
                message: 'Pulizia del file archiviato non riuscita.',
                context: [
                    'path' => $stored['relative_path'] ?? null,
                    'detail' => $exception->getMessage(),
                ]
            );
        }
    }
}