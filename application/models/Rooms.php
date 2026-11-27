<?php

namespace Loom73\Weave\Models;

use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Throwable;
use Loom73\Beam\Model;
use Loom73\Beam\QueryResult;

class Rooms extends Model
{
    protected string $table = 'rooms';
    protected string $pkey = 'idroom';

    public function move(int $id, string $direction): QueryResult
    {
        if ($id < 1 || !in_array($direction, ['up', 'down'], true)):
            return QueryResult::failure( new InvalidArgumentException('Spostamento non valido.'));
        endif;

        // Questo metodo gestisce autonomamente la propria transazione.
        if ($this->pdo->inTransaction()):
            return QueryResult::failure( new LogicException('È già presente una transazione attiva.'));
        endif;

        try {
            $this->pdo->beginTransaction();

            // Blocca tutte le sale, incluse quelle nascoste,
            // leggendo l'ordine corrente dentro la transazione.
            $result = $this->query(
                'SELECT idroom, display_order
                         FROM rooms
                         ORDER BY display_order ASC, idroom ASC
                         FOR UPDATE'
                        );

            if ($result->fails()):
                throw $result->exception() ?? new RuntimeException('Impossibile leggere le sale.');
            endif;

            $rooms = $result->all();

            $ids = array_map(
                static fn (object $room): int => (int) $room->idroom,
                $rooms
            );

            $index = array_search($id, $ids, true);

            if ($index === false):
                throw new InvalidArgumentException('La sala richiesta non esiste.');
            endif;

            $targetIndex = $index + ($direction === 'up' ? -1 : 1);

            // Prima sala verso l'alto oppure ultima verso il basso.
            if (!isset($rooms[$targetIndex])):
                $this->pdo->commit();
                return QueryResult::success();
            endif;

            $current = $rooms[$index];
            $target = $rooms[$targetIndex];

            $updates = [
                [
                    'id' => (int) $current->idroom,
                    'position' => (int) $target->display_order,
                ],
                [
                    'id' => (int) $target->idroom,
                    'position' => (int) $current->display_order,
                ],
            ];

            foreach ($updates as $update):
                $saved = $this->query(
                    'UPDATE rooms
                             SET display_order = :position
                             WHERE idroom = :id',
                                $update
                            );

                if ($saved->fails()):
                    throw $saved->exception() ?? new RuntimeException('Impossibile aggiornare l’ordine delle sale.');
                endif;

            endforeach;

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
                        'swapped_id' => (int) $target->idroom,
                        'direction' => $direction,
                        'previous_order' => $ids,
                        'new_order' => $newOrder,
                    ],
                ]
            );
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()): $this->pdo->rollBack(); endif;
            return QueryResult::failure($exception);
        }
    }

    /** Display Methods - for public printing */
    public function getBySlug(string $slug): QueryResult
    {
        return $this->query(
            'SELECT *
         FROM ' . $this->tableName() . '
         WHERE slug = :slug
         LIMIT 1',
            [
                'slug' => $slug,
            ]
        );
    }

    public function displayRooms(): QueryResult
    {
        return $this->query(
            'SELECT *
         FROM ' . $this->tableName() . '
         WHERE is_visible = 1
         ORDER BY display_order ASC, idroom ASC'
        );
    }
}