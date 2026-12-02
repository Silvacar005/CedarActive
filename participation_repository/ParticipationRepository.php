<?php

require_once __DIR__ . '/../config/Database.php';

class ParticipationRepository
{
    public function joinEvent(int $eventId, string $playerKey): array
    {
        $pdo = Database::connect();

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT participant_count, max_players
                FROM sports_events
                WHERE event_id = :event_id
                FOR UPDATE
            ");
            $stmt->execute(['event_id' => $eventId]);
            $event = $stmt->fetch();

            if (!$event) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Event not found.'];
            }

            $duplicate = $pdo->prepare("
                SELECT 1 FROM event_participants
                WHERE event_id = :event_id AND player_key = :player_key
            ");
            $duplicate->execute([
                'event_id' => $eventId,
                'player_key' => $playerKey
            ]);

            if ($duplicate->fetchColumn()) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'You already joined this event.'];
            }

            $participantCount = (int) $event['participant_count'];
            $maxPlayers = (int) $event['max_players'];

            if ($participantCount >= $maxPlayers) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'This event is full.'];
            }

            $insert = $pdo->prepare("
                INSERT INTO event_participants (event_id, player_key)
                VALUES (:event_id, :player_key)
            ");
            $insert->execute([
                'event_id' => $eventId,
                'player_key' => $playerKey
            ]);

            $update = $pdo->prepare("
                UPDATE sports_events
                SET participant_count = participant_count + 1
                WHERE event_id = :event_id
                  AND participant_count < max_players
            ");
            $update->execute(['event_id' => $eventId]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Event capacity changed.');
            }

            $available = $maxPlayers - ($participantCount + 1);
            $pdo->commit();

            return [
                'success' => true,
                'message' => 'You joined the event!',
                'availableSpots' => $available,
                'participantCount' => $participantCount + 1
            ];
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($error->getMessage());
            return ['success' => false, 'message' => 'Unable to join the event.'];
        }
    }
}
