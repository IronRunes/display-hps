<?php

namespace Loom73\Weave\Models;

use DateTimeZone;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Throwable;
use Loom73\Beam\Model;
use Loom73\Beam\QueryResult;

class Clocks extends Model
{
    protected string $table = 'clocks';
    protected string $pkey = 'idclock';

    public const SKIN_DEFAULT = 'round';

    public const SKINS = [
        'round' => 'Rotondo',
        'square' => 'Quadrato',
    ];

    public static function timezones(): array
    {
        return DateTimeZone::listIdentifiers();
    }

    public static function isValidTimezone(string $timezone): bool
    {
        return in_array($timezone, self::timezones(), true);
    }

    public function move(int $id, string $direction): QueryResult
    {
        if ($id < 1 || !in_array($direction, ['up', 'down'], true)) {
            return QueryResult::failure(
                new InvalidArgumentException('Spostamento non valido.')
            );
        }

        if ($this->pdo->inTransaction()) {
            return QueryResult::failure(
                new LogicException('È già presente una transazione attiva.')
            );
        }

        try {
            $this->pdo->beginTransaction();

            $result = $this->query(
                'SELECT idclock, display_order
                 FROM clocks
                 ORDER BY display_order ASC, idclock ASC
                 FOR UPDATE'
            );

            if ($result->fails()) {
                throw $result->exception()
                    ?? new RuntimeException(
                        'Impossibile leggere gli orologi.'
                    );
            }

            $clocks = $result->all();

            $ids = array_map(
                static fn (object $clock): int => (int) $clock->idclock,
                $clocks
            );

            $index = array_search($id, $ids, true);

            if ($index === false) {
                throw new InvalidArgumentException(
                    'L’orologio richiesto non esiste.'
                );
            }

            $targetIndex = $index + ($direction === 'up' ? -1 : 1);

            if (!isset($clocks[$targetIndex])) {
                $this->pdo->commit();

                return QueryResult::success();
            }

            $current = $clocks[$index];
            $target = $clocks[$targetIndex];

            $updates = [
                [
                    'id' => (int) $current->idclock,
                    'position' => (int) $target->display_order,
                ],
                [
                    'id' => (int) $target->idclock,
                    'position' => (int) $current->display_order,
                ],
            ];

            foreach ($updates as $update) {
                $saved = $this->query(
                    'UPDATE clocks
                     SET display_order = :position
                     WHERE idclock = :id',
                    $update
                );

                if ($saved->fails()) {
                    throw $saved->exception()
                        ?? new RuntimeException(
                            'Impossibile aggiornare l’ordine degli orologi.'
                        );
                }
            }

            $newOrder = $ids;

            [$newOrder[$index], $newOrder[$targetIndex]] = [
                $newOrder[$targetIndex],
                $newOrder[$index],
            ];

            $this->pdo->commit();

            return QueryResult::success(
                rows: 2,
                data: [
                    (object) [
                        'moved_id' => $id,
                        'swapped_id' => (int) $target->idclock,
                        'direction' => $direction,
                        'previous_order' => $ids,
                        'new_order' => $newOrder,
                    ],
                ]
            );
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            return QueryResult::failure($exception);
        }
    }

    public function displayClocks(): QueryResult
    {
        return $this->query(
            'SELECT idclock, label, timezone, skin
         FROM ' . $this->tableName() . '
         WHERE is_visible = 1
         ORDER BY display_order ASC, idclock ASC'
        );
    }

    // Validate the selected skin
    public static function isValidSkin(string $skin): bool
    {
        return array_key_exists($skin, self::SKINS);
    }
}