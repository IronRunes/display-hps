<?php

namespace Loom73\Weave\Models;

use Loom73\Beam\Model;
use Loom73\Beam\QueryResult;
use Loom73\Woodframe\Logger;
use Loom73\Yarn\Asset;
use RuntimeException;
use LogicException;

class GalleryImage extends Model
{
    protected string $table = 'gallery_images';
    protected string $pkey = 'idgallery_image';

    public function append(
        int $originalAssetId,
        int $displayAssetId
    ): QueryResult {
        if (!$this->pdo->inTransaction()):
            return QueryResult::failure(
                new LogicException(
                    'L’inserimento della slide richiede una transazione.'
                )
            );
        endif;

        // Il record della gallery diventa il punto di sincronizzazione.
        $gallery = $this->query(
            'SELECT idgallery
         FROM gallery
         WHERE idgallery = :id
         FOR UPDATE',
            ['id' => Gallery::ID]
        );

        if ($gallery->fails()):
            return $gallery;
        endif;

        if (!$gallery->first()):
            return QueryResult::failure(
                new RuntimeException('Gallery non disponibile.')
            );
        endif;

        $position = $this->query(
            'SELECT COALESCE(MAX(display_order), 0) + 1 AS next_order
         FROM gallery_images
         WHERE idgallery = :id',
            ['id' => Gallery::ID]
        );

        if ($position->fails()):
            return $position;
        endif;

        return $this->create([
            'idgallery' => Gallery::ID,
            'original_asset_id' => $originalAssetId,
            'display_asset_id' => $displayAssetId,
            'display_order' => (int) $position->first()->next_order,
        ]);
    }

    /** Cambia la visibilità dell'immagine/slide */
    public function setVisibility(int $id, bool $isVisible): QueryResult
    {
        return $this->query(
            'UPDATE gallery_images
         SET is_visible = :is_visible
         WHERE idgallery_image = :id
           AND idgallery = :idgallery',
            [
                'is_visible' => (int) $isVisible,
                'id' => $id,
                'idgallery' => Gallery::ID,
            ]
        );
    }

    /** Sposta le immagini della gallery di posizione */
    public function move(int $id, string $direction): QueryResult
    {
        if (!in_array($direction, ['up', 'down'], true)):
            return QueryResult::failure(
                new \InvalidArgumentException('Direzione non valida.')
            );
        endif;

        if ($this->pdo->inTransaction()):
            return QueryResult::failure(
                new \LogicException(
                    'Il riordinamento richiede una transazione autonoma.'
                )
            );
        endif;

        try {
            $this->pdo->beginTransaction();

            $lock = $this->pdo->prepare(
                'SELECT idgallery
             FROM gallery
             WHERE idgallery = :idgallery
             FOR UPDATE'
            );

            $lock->execute(['idgallery' => Gallery::ID]);

            if ($lock->fetchColumn() === false):
                throw new \RuntimeException('Gallery non trovata.');
            endif;

            $statement = $this->pdo->prepare(
                'SELECT idgallery_image, display_order
             FROM gallery_images
             WHERE idgallery = :idgallery
             ORDER BY display_order ASC, idgallery_image ASC
             FOR UPDATE'
            );

            $statement->execute(['idgallery' => Gallery::ID]);
            $slides = $statement->fetchAll(\PDO::FETCH_OBJ);

            $currentIndex = null;

            foreach ($slides as $index => $slide):
                if ((int) $slide->idgallery_image === $id):
                    $currentIndex = $index;
                    break;
                endif;
            endforeach;

            if ($currentIndex === null):
                throw new \RuntimeException('Slide non trovata.');
            endif;

            $targetIndex = $direction === 'up'
                ? $currentIndex - 1
                : $currentIndex + 1;

            if (!array_key_exists($targetIndex, $slides)):
                $this->pdo->commit();

                return QueryResult::success();
            endif;

            $otherId = (int) $slides[$targetIndex]->idgallery_image;

            $temporary = $slides[$targetIndex];
            $slides[$targetIndex] = $slides[$currentIndex];
            $slides[$currentIndex] = $temporary;

            $update = $this->pdo->prepare(
                'UPDATE gallery_images
             SET display_order = :display_order
             WHERE idgallery_image = :id
               AND idgallery = :idgallery'
            );

            $changedRows = 0;

            foreach ($slides as $index => $slide):
                $position = $index + 1;

                if ((int) $slide->display_order === $position):
                    continue;
                endif;

                $update->execute([
                    'display_order' => $position,
                    'id' => (int) $slide->idgallery_image,
                    'idgallery' => Gallery::ID,
                ]);

                $changedRows += $update->rowCount();
            endforeach;

            $this->pdo->commit();

            return QueryResult::success(
                rows: $changedRows,
                data: [
                    (object) [
                        'gallery_image_id' => $id,
                        'swapped_with_id' => $otherId,
                        'direction' => $direction,
                        'previous_position' => $currentIndex + 1,
                        'position' => $targetIndex + 1,
                    ],
                ]
            );
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()):
                try {
                    $this->pdo->rollBack();
                } catch (\Throwable $rollbackException) {
                    Logger::error(
                        source: 'GalleryImage',
                        message: 'Rollback del riordinamento non riuscito.',
                        context: [
                            'detail' => $rollbackException->getMessage(),
                        ]
                    );
                }
            endif;

            Logger::error(
                source: 'GalleryImage',
                message: 'Riordinamento delle slide non riuscito.',
                context: [
                    'gallery_image_id' => $id,
                    'direction' => $direction,
                    'exception_type' => get_class($exception),
                    'detail' => $exception->getMessage(),
                ]
            );

            return QueryResult::failure($exception);
        }
    }

    public function remove(int $id): QueryResult
    {
        if ($this->pdo->inTransaction()):
            return QueryResult::failure(
                new \LogicException(
                    'La rimozione richiede una transazione autonoma.'
                )
            );
        endif;

        try {
            $this->pdo->beginTransaction();

            $lock = $this->pdo->prepare(
                'SELECT idgallery
             FROM gallery
             WHERE idgallery = :idgallery
             FOR UPDATE'
            );

            $lock->execute(['idgallery' => Gallery::ID]);

            if ($lock->fetchColumn() === false):
                throw new \RuntimeException('Gallery non trovata.');
            endif;

            $statement = $this->pdo->prepare(
                'SELECT
                gi.idgallery_image,
                original.idasset AS original_asset_id,
                original.uuid AS original_uuid,
                original.disk_path AS original_path,
                original.original_name,
                display.idasset AS display_asset_id,
                display.uuid AS display_uuid,
                display.disk_path AS display_path
             FROM gallery_images AS gi
             INNER JOIN assets AS original
                ON original.idasset = gi.original_asset_id
                AND original.owner_type = \'gallery\'
                AND original.owner_id = :original_owner_id
                AND original.owner_slot = \'originals\'
             INNER JOIN assets AS display
                ON display.idasset = gi.display_asset_id
                AND display.owner_type = \'gallery\'
                AND display.owner_id = :display_owner_id
                AND display.owner_slot = \'display\'
             WHERE gi.idgallery_image = :id
               AND gi.idgallery = :idgallery
             FOR UPDATE'
            );

            $statement->execute([
                'original_owner_id' => (string) Gallery::ID,
                'display_owner_id' => (string) Gallery::ID,
                'id' => $id,
                'idgallery' => Gallery::ID,
            ]);

            $slide = $statement->fetch(\PDO::FETCH_OBJ);

            if (!$slide):
                throw new \RuntimeException(
                    'Slide non trovata o collegamenti agli asset non validi.'
                );
            endif;

            $assets = new Asset($this->pdo);

            $original = $assets->deactivateByUuidForOwner(
                uuid: $slide->original_uuid,
                ownerType: 'gallery',
                ownerId: (string) Gallery::ID,
                ownerSlot: 'originals'
            );

            if ($original->fails()):
                throw $original->exception()
                    ?? new \RuntimeException(
                        'Disattivazione dell’originale non riuscita.'
                    );
            endif;

            $display = $assets->deactivateByUuidForOwner(
                uuid: $slide->display_uuid,
                ownerType: 'gallery',
                ownerId: (string) Gallery::ID,
                ownerSlot: 'display'
            );

            if ($display->fails()):
                throw $display->exception()
                    ?? new \RuntimeException(
                        'Disattivazione del WebP non riuscita.'
                    );
            endif;

            $delete = $this->pdo->prepare(
                'DELETE FROM gallery_images
             WHERE idgallery_image = :id
               AND idgallery = :idgallery'
            );

            $delete->execute([
                'id' => $id,
                'idgallery' => Gallery::ID,
            ]);

            if ($delete->rowCount() !== 1):
                throw new \RuntimeException(
                    'Rimozione della slide non riuscita.'
                );
            endif;

            $this->pdo->commit();

            return QueryResult::success(
                rows: 1,
                data: [$slide]
            );
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()):
                try {
                    $this->pdo->rollBack();
                } catch (\Throwable $rollbackException) {
                    Logger::error(
                        source: 'GalleryImage',
                        message: 'Rollback della rimozione non riuscito.',
                        context: [
                            'gallery_image_id' => $id,
                            'detail' => $rollbackException->getMessage(),
                        ]
                    );
                }
            endif;

            Logger::error(
                source: 'GalleryImage',
                message: 'Rimozione della slide non riuscita.',
                context: [
                    'gallery_image_id' => $id,
                    'exception_type' => get_class($exception),
                    'detail' => $exception->getMessage(),
                ]
            );

            return QueryResult::failure($exception);
        }
    }
}