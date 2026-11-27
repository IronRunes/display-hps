<?php

namespace Loom73\Weave\Services;

use Loom73\Weave\Models\GalleryImage;
use Loom73\Beam\QueryResult;
use Loom73\Woodframe\Config;
use Loom73\Woodframe\Logger;
use Loom73\Yarn\AssetStorage;
use RuntimeException;

class GalleryRemover
{
    public function remove(int $id): QueryResult
    {
        try {
            $config = Config::get('yarn');

            if (!is_array($config)):
                throw new RuntimeException(
                    'Configurazione Yarn non disponibile.'
                );
            endif;

            // Prepariamo lo storage prima di modificare il database.
            $storage = new AssetStorage($config);

            $images = new GalleryImage();
            $result = $images->remove($id);
        } catch (\Throwable $exception) {
            Logger::error(
                source: 'GalleryRemover',
                message: 'Rimozione della slide interrotta.',
                context: [
                    'gallery_image_id' => $id,
                    'exception_type' => get_class($exception),
                    'detail' => $exception->getMessage(),
                ]
            );

            return QueryResult::failure($exception);
        }

        if ($result->fails()):
            return $result;
        endif;

        // Il model ha completato il commit.
        $slide = $result->first();

        $files = [
            [
                'asset_id' => (int) $slide->original_asset_id,
                'path' => $slide->original_path,
            ],
            [
                'asset_id' => (int) $slide->display_asset_id,
                'path' => $slide->display_path,
            ],
        ];

        $pendingAssetIds = [];

        foreach ($files as $file):
            try {
                $absolutePath = $storage->absolutePath($file['path']);

                // Un file già assente non richiede altra pulizia.
                if (
                    !file_exists($absolutePath)
                    && !is_link($absolutePath)
                ):
                    continue;
                endif;

                if (
                    !is_file($absolutePath)
                    || !$storage->delete($file['path'])
                ):
                    throw new RuntimeException(
                        'Impossibile eliminare il file dell’asset.'
                    );
                endif;
            } catch (\Throwable $exception) {
                $pendingAssetIds[] = $file['asset_id'];

                Logger::error(
                    source: 'GalleryRemover',
                    message: 'Slide rimossa; pulizia di un file non riuscita.',
                    context: [
                        'gallery_image_id' => $id,
                        'asset_id' => $file['asset_id'],
                        'relative_path' => $file['path'],
                        'exception_type' => get_class($exception),
                        'detail' => $exception->getMessage(),
                    ]
                );
            }
        endforeach;

        return QueryResult::success(
            rows: 1,
            data: [
                (object) [
                    'gallery_image_id' => $id,
                    'original_name' => $slide->original_name,
                    'original_asset_id' => (int) $slide->original_asset_id,
                    'display_asset_id' => (int) $slide->display_asset_id,
                    'cleanup_complete' => $pendingAssetIds === [],
                    'pending_asset_ids' => $pendingAssetIds,
                ],
            ]
        );
    }
}