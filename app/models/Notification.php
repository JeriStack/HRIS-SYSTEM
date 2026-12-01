<?php
/**
 * Notification Model
 * Employee HRIS & Leave Management System
 */

namespace App\Models;

use Core\Database;
use Core\ServerDataTable;
use PDO;

class Notification
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        if ($db !== null) {
            $this->db = $db;
        } else {
            $this->db = Database::getInstance()->getConnection();
        }
    }

    /**
     * Get all notifications for a specific user
     */
    public function getByUser(int $userId, int $limit = 50): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT n.*, hst.ticket_ref AS hr_support_ref
                 FROM notifications n
                 LEFT JOIN hr_support_tickets hst
                   ON n.event_type LIKE 'hr_support.%' AND n.entity_id = hst.id
                 WHERE n.user_id = :user_id
                 ORDER BY n.created_at DESC
                 LIMIT :limit"
            );
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable) {
            $stmt = $this->db->prepare(
                "SELECT * FROM notifications
                 WHERE user_id = :user_id
                 ORDER BY created_at DESC
                 LIMIT :limit"
            );
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    /**
     * Get unread notification count for a user
     */
    public function getUnreadCount(int $userId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM notifications 
             WHERE user_id = :user_id AND is_read = 0"
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    /**
     * Get total / unread / read notification counts for a user.
     *
     * @return array{all: int, unread: int, read: int}
     */
    public function getCountsByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                COUNT(*) AS total_cnt,
                SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) AS unread_cnt
             FROM notifications
             WHERE user_id = :user_id"
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $total = (int)($row['total_cnt'] ?? 0);
        $unread = (int)($row['unread_cnt'] ?? 0);

        return [
            'all'    => $total,
            'unread' => $unread,
            'read'   => max(0, $total - $unread),
        ];
    }

    /**
     * Server-side paginated and searchable notifications for a user.
     *
     * @param int                  $userId
     * @param string|null          $readState 'unread' | 'read' | null
     * @param array<string, mixed> $dtState
     * @return array<string, mixed>
     */
    public function paginateByUser(int $userId, ?string $readState, array $dtState): array
    {
        $where = ['n.user_id = :user_id'];
        $params = ['user_id' => $userId];

        if ($readState === 'unread') {
            $where[] = 'n.is_read = 0';
        } elseif ($readState === 'read') {
            $where[] = 'n.is_read = 1';
        }

        $search = trim((string)($dtState['search'] ?? ''));
        if ($search !== '') {
            $term = '%' . $search . '%';
            $where[] = "(COALESCE(n.title, '') LIKE :ns1 OR COALESCE(n.message, '') LIKE :ns2 OR COALESCE(n.type, '') LIKE :ns3)";
            $params['ns1'] = $term;
            $params['ns2'] = $term;
            $params['ns3'] = $term;
        }

        $whereSql = implode(' AND ', $where);
        try {
            $fromJoins = "
                FROM notifications n
                LEFT JOIN hr_support_tickets hst
                  ON n.event_type LIKE 'hr_support.%' AND n.entity_id = hst.id
                WHERE {$whereSql}
            ";
            return ServerDataTable::paginateSql(
                $this->db,
                "SELECT COUNT(n.id) {$fromJoins}",
                "SELECT n.*, hst.ticket_ref AS hr_support_ref {$fromJoins}",
                $params,
                $dtState,
                'n.created_at DESC, n.id DESC'
            );
        } catch (\Throwable) {
            $fromSimple = "FROM notifications n WHERE {$whereSql}";
            return ServerDataTable::paginateSql(
                $this->db,
                "SELECT COUNT(n.id) {$fromSimple}",
                "SELECT n.* {$fromSimple}",
                $params,
                $dtState,
                'n.created_at DESC, n.id DESC'
            );
        }
    }

    /**
     * Create a notification for a user.
     *
     * @param string|null $eventType Real-time event key (e.g. 'leave_request.approved'); null for inbox-only
     * @param int|null $entityId Related record id (e.g. leave request id)
     */
    public function create(
        int $userId,
        string $title,
        string $message,
        string $type = 'info',
        ?string $eventType = null,
        ?int $entityId = null
    ): int {
        $validTypes = ['info', 'success', 'warning', 'error'];
        if (!in_array($type, $validTypes, true)) {
            $type = 'info';
        }

        if ($eventType !== null && !preg_match('/^[a-z_]{1,30}\.[a-z_]{1,30}$/D', $eventType)) {
            $eventType = null;
        }

        $stmt = $this->db->prepare(
            "INSERT INTO notifications (user_id, title, message, type, event_type, entity_id, is_read, created_at)
             VALUES (:user_id, :title, :message, :type, :event_type, :entity_id, 0, NOW())"
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':title', $title, PDO::PARAM_STR);
        $stmt->bindValue(':message', $message, PDO::PARAM_STR);
        $stmt->bindValue(':type', $type, PDO::PARAM_STR);
        $stmt->bindValue(':event_type', $eventType, $eventType === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':entity_id', $entityId, $entityId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->execute();

        return (int)$this->db->lastInsertId();
    }

    /**
     * Notify all active users with a specific role.
     *
     * @return int Number of notifications created
     */
    public function notifyRole(
        string $role,
        string $title,
        string $message,
        string $type = 'info',
        ?string $eventType = null,
        ?int $entityId = null
    ): int {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE role = :role AND status = 'Active'");
        $stmt->bindValue(':role', $role, PDO::PARAM_STR);
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($users as $userId) {
            $this->create((int)$userId, $title, $message, $type, $eventType, $entityId);
        }

        return count($users);
    }

    /**
     * Whether a notification with this id exists and belongs to the given user.
     * Lets callers distinguish "not your notification / does not exist" (404) from
     * "already read" (a valid no-op), since marking an already-read row changes 0 rows.
     */
    public function belongsToUser(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM notifications WHERE id = :id AND user_id = :user_id LIMIT 1"
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Whether a notification already exists for a given workflow event and entity.
     * Used to keep decision notifications idempotent so the immediate controller write
     * and a later outbox-worker delivery of the same event cannot create duplicates.
     */
    public function existsForEvent(int $userId, string $eventType, int $entityId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM notifications
             WHERE user_id = :user_id AND event_type = :event_type AND entity_id = :entity_id
             LIMIT 1"
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':event_type', $eventType, PDO::PARAM_STR);
        $stmt->bindValue(':entity_id', $entityId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Mark a single notification as read
     */
    public function markAsRead(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE notifications 
             SET is_read = 1 
             WHERE id = :id AND user_id = :user_id"
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        // Report whether a notification owned by this user was actually marked.
        // A false result means the id does not exist or belongs to another user,
        // so callers can respond 404 instead of a misleading success.
        return $stmt->rowCount() > 0;
    }

    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead(int $userId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE notifications 
             SET is_read = 1 
             WHERE user_id = :user_id AND is_read = 0"
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Permanently delete a single notification owned by the user.
     * Returns false when the id does not exist or belongs to another user.
     */
    public function deleteForUser(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM notifications WHERE id = :id AND user_id = :user_id"
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}
