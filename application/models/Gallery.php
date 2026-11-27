<?php

namespace Loom73\Weave\Models;

use InvalidArgumentException;
use Loom73\Beam\Model;
use Loom73\Beam\QueryResult;
use Loom73\Yarn\Asset;

class Gallery extends Model
{
    protected string $table = 'gallery';
    protected string $pkey = 'idgallery';

    public const int ID = 1;

    public const LAYOUT_DEFAULT = 'portrait';

    public const LAYOUTS = [
        'portrait' => 'A4 verticale',
        'landscape' => 'A4 orizzontale',
    ];


    public const int SLIDE_DURATION_MIN = 5;
    public const int SLIDE_DURATION_MAX = 300;

    /**
     * Configurazione dell’unica gallery.
     */
    public function settings(): QueryResult
    {
        return $this->getById(self::ID);
    }

    /**
     * Elenco per la gestione amministrativa.
     * Include i riferimenti agli originali e ai derivati.
     */
    public function images(): QueryResult
    {
        return $this->query(
            'SELECT
                gi.idgallery_image,
                gi.original_asset_id,
                gi.display_asset_id,
                gi.display_order,
                gi.is_visible,
                gi.created_at,
                gi.modified_at,

                original.uuid AS original_uuid,
                original.original_name AS original_name,
                original.mime_type AS original_mime_type,
                original.size_bytes AS original_size_bytes,
                original.status AS original_status,

                display.uuid AS display_uuid,
                display.mime_type AS display_mime_type,
                display.size_bytes AS display_size_bytes,
                display.status AS display_status

             FROM gallery_images AS gi

             INNER JOIN assets AS original
                ON original.idasset = gi.original_asset_id

             INNER JOIN assets AS display
                ON display.idasset = gi.display_asset_id

             WHERE gi.idgallery = :gallery_id

             ORDER BY
                gi.display_order ASC,
                gi.idgallery_image ASC',
            [
                'gallery_id' => self::ID,
            ]
        );
    }

    /**
     * Elenco destinato allo slideshow.
     * Espone soltanto i derivati pubblici delle slide utilizzabili.
     */
    public function displayImages(): QueryResult
    {
        return $this->query(
            'SELECT
                gi.idgallery_image,
                gi.display_order,
                display.uuid AS display_uuid,
                display.mime_type AS display_mime_type,
                display.size_bytes AS display_size_bytes
             FROM gallery_images AS gi
             INNER JOIN assets AS original
                ON original.idasset = gi.original_asset_id
             INNER JOIN assets AS display
                ON display.idasset = gi.display_asset_id
             INNER JOIN asset_types AS original_type
                ON original_type.idasset_type = original.asset_type
             INNER JOIN asset_types AS display_type
                ON display_type.idasset_type = display.asset_type
             WHERE 
                 
                gi.idgallery = :gallery_id
                AND gi.is_visible = 1    

                AND original.owner_type = :original_owner_type
                AND original.owner_id = :original_owner_id
                AND original.owner_slot = :original_slot
                AND original_type.slug = :original_type
                AND original.status = :original_status

                AND display.owner_type = :display_owner_type
                AND display.owner_id = :display_owner_id
                AND display.owner_slot = :display_slot
                AND display_type.slug = :display_type
                AND display.status = :display_status
                AND display.visibility = :display_visibility
                AND display.mime_type = :display_mime

             ORDER BY
                gi.display_order ASC,
                gi.idgallery_image ASC',
            [
                'gallery_id' => self::ID,

                'original_owner_type' => 'gallery',
                'original_owner_id' => (string) self::ID,
                'original_slot' => 'originals',
                'original_type' => 'gallery_original',
                'original_status' => self::STATUS_ACTIVE,

                'display_owner_type' => 'gallery',
                'display_owner_id' => (string) self::ID,
                'display_slot' => 'display',
                'display_type' => 'gallery_display',
                'display_status' => self::STATUS_ACTIVE,
                'display_visibility' => Asset::VISIBILITY_PUBLIC,
                'display_mime' => 'image/webp',
            ]
        );
    }

    /** Salva le impostazioni */
    public function saveSettings(int $seconds, string $layout): QueryResult
    {
        if (
            $seconds < self::SLIDE_DURATION_MIN
            || $seconds > self::SLIDE_DURATION_MAX
            || !self::isValidLayout($layout)
        ):
            return QueryResult::failure(
                new InvalidArgumentException(
                    'Impostazioni della gallery non valide.'
                )
            );
        endif;

        return $this->query(
            'UPDATE gallery
         SET slide_duration_seconds = :seconds,
             layout = :layout
         WHERE idgallery = :idgallery',
            [
                'seconds' => $seconds,
                'layout' => $layout,
                'idgallery' => self::ID,
            ]
        );
    }

    /** Validazione orientamento */
    public static function isValidLayout(string $layout): bool
    {
        return array_key_exists($layout, self::LAYOUTS);
    }

}