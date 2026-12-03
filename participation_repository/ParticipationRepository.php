<?php

require_once __DIR__ . '/../config/Database.php';

class ParticipationRepository
{
    public function joinEvent(
        int $eventId,
        string $playerKey,
        string $playerName = 'Guest'
    ): array {
        $playerName = trim($playerName);

        if ($playerName === '' || strlen($playerName) > 100) {
            return [
                'success' => false,
                'message' => 'Please enter a valid name.'
            ];
        }

        $pdo = Database::connect();

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT participant_count, max_players,
                       event_date, event_time
                FROM sports_events
                WHERE event_id = :event_id
                FOR UPDATE
            ");

            $stmt->execute(['event_id' => $eventId]);
            $event = $stmt->fetch();

            if (!$event) {
                $pdo->rollBack();

                return [
                    'success' => false,
                    'message' => 'Event not found.'
                ];
            }

            $timezone = new DateTimeZone('America/Denver');

            $eventDateTime = new DateTimeImmutable(
                $event['event_date'] . ' ' . $event['event_time'],
                $timezone
            );

            if ($eventDateTime <= new DateTimeImmutable('now', $timezone)) {
                $pdo->rollBack();

                return [
                    'success' => false,
                    'message' => 'This event has already started.'
                ];
            }

            $duplicate = $pdo->prepare("
                SELECT 1
                FROM event_participants
                WHERE event_id = :event_id
                  AND player_key = :player_key
            ");

            $duplicate->execute([
                'event_id' => $eventId,
                'player_key' => $playerKey
            ]);

            if ($duplicate->fetchColumn()) {
                $pdo->rollBack();

                return [
                    'success' => false,
                    'message' => 'You already joined this event.'
                ];
            }

            $participantCount = (int) $event['participant_count'];
            $maxPlayers = (int) $event['max_players'];

            if ($participantCount >= $maxPlayers) {
                $pdo->rollBack();

                return [
                    'success' => false,
                    'message' => 'This event is full.'
                ];
            }

            $insert = $pdo->prepare("
                INSERT INTO event_participants
                    (event_id, player_key, player_name)
                VALUES
                    (:event_id, :player_key, :player_name)
            ");

            $insert->execute([
                'event_id' => $eventId,
                'player_key' => $playerKey,
                'player_name' => $playerName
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

            $participantCount++;

            $pdo->commit();

            return [
                'success' => true,
                'message' => 'You successfully joined the event!',
                'joined' => true,
                'playerName' => $playerName,
                'availableSpots' => $maxPlayers - $participantCount,
                'participantCount' => $participantCount
            ];

        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($error->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to join the event.'
            ];
        }
    }

    public function leaveEvent(
        int $eventId,
        string $playerKey
    ): array {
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

                return [
                    'success' => false,
                    'message' => 'Event not found.'
                ];
            }

            $delete = $pdo->prepare("
                DELETE FROM event_participants
                WHERE event_id = :event_id
                  AND player_key = :player_key
            ");

            $delete->execute([
                'event_id' => $eventId,
                'player_key' => $playerKey
            ]);

            if ($delete->rowCount() !== 1) {
                $pdo->rollBack();

                return [
                    'success' => false,
                    'message' => 'You have not joined this event.'
                ];
            }

            $update = $pdo->prepare("
                UPDATE sports_events
                SET participant_count = participant_count - 1
                WHERE event_id = :event_id
                  AND participant_count > 0
            ");

            $update->execute(['event_id' => $eventId]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Invalid participant count.');
            }

            $participantCount = (int) $event['participant_count'] - 1;
            $maxPlayers = (int) $event['max_players'];

            $pdo->commit();

            return [
                'success' => true,
                'message' => 'You successfully left the event.',
                'joined' => false,
                'availableSpots' => $maxPlayers - $participantCount,
                'participantCount' => $participantCount
            ];

        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($error->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to leave the event.'
            ];
        }
    }

    public function getJoinedEventIds(string $playerKey): array
    {
        $pdo = Database::connect();

        $stmt = $pdo->prepare("
            SELECT event_id
            FROM event_participants
            WHERE player_key = :player_key
        ");

        $stmt->execute(['player_key' => $playerKey]);

        return array_map(
            'intval',
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        );
    }
}
