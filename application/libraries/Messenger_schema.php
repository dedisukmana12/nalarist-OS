<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Messenger_schema — Idempotent PDO-based migration methods for NOS Messenger tables.
 *
 * All tables use ENGINE=InnoDB, charset utf8mb4, collation utf8mb4_unicode_ci.
 * All methods follow the applyWithPdo(PDO $pdo, bool $apply): array pattern.
 *
 * Methods:
 *   applyMessengerRoomsWithPdo()       — creates nos_message_rooms
 *   applyMessengerMessagesWithPdo()    — creates nos_messages (body encrypted at rest)
 *   applyMessengerRoomMembersWithPdo() — creates nos_message_room_members
 */
class Messenger_schema
{
    /**
     * Checks whether a table exists in the current database.
     */
    private static function tableExists(PDO $pdo, string $table): bool
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE()
               AND table_name = :table"
        );
        $stmt->execute([':table' => $table]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Checks whether an index exists on a table in the current database.
     */
    private static function indexExists(PDO $pdo, string $table, string $indexName): bool
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.statistics
             WHERE table_schema = DATABASE()
               AND table_name = :table
               AND index_name = :idx"
        );
        $stmt->execute([':table' => $table, ':idx' => $indexName]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Step 20261211_messenger_rooms:
     * Creates nos_message_rooms — one room per conversation context (direct / group),
     * scoped to tahun_ajaran to support per-year archiving.
     *
     * Idempotent: uses CREATE TABLE IF NOT EXISTS.
     */
    public static function applyMessengerRoomsWithPdo(PDO $pdo, bool $apply): array
    {
        $actions = [];

        if (self::tableExists($pdo, 'nos_message_rooms')) {
            $actions[] = 'OK nos_message_rooms already exists';
            return $actions;
        }

        $sql = "CREATE TABLE IF NOT EXISTS `nos_message_rooms` (
            `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `room_type`    ENUM('direct','group') NOT NULL,
            `context_type` VARCHAR(50) NULL COMMENT 'e.g. wali_kelas, mapel, pengumuman',
            `context_id`   INT NULL COMMENT 'e.g. id_kelas',
            `tahun_ajaran` VARCHAR(10) NOT NULL COMMENT 'e.g. 2026/2027',
            `nama_room`    VARCHAR(255) NULL,
            `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_rooms_tahun_ajaran` (`tahun_ajaran`),
            KEY `idx_rooms_context` (`context_type`, `context_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
          COMMENT='Messenger conversation rooms, scoped per tenant and tahun_ajaran'";

        if (!$apply) {
            $actions[] = 'WOULD CREATE TABLE nos_message_rooms';
            return $actions;
        }

        $pdo->exec($sql);
        $actions[] = 'APPLIED CREATE TABLE nos_message_rooms';
        return $actions;
    }

    /**
     * Step 20261211_messenger_messages:
     * Creates nos_messages — individual messages per room.
     * body is stored encrypted (Pdp_crypto enc:v2:) per UU PDP compliance.
     * read_at NULL = unread; set to timestamp when recipient reads.
     *
     * Idempotent: uses CREATE TABLE IF NOT EXISTS.
     */
    public static function applyMessengerMessagesWithPdo(PDO $pdo, bool $apply): array
    {
        $actions = [];

        if (self::tableExists($pdo, 'nos_messages')) {
            $actions[] = 'OK nos_messages already exists';
            return $actions;
        }

        $sql = "CREATE TABLE IF NOT EXISTS `nos_messages` (
            `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `room_id`      INT UNSIGNED NOT NULL,
            `sender_type`  ENUM('guru','siswa','orangtua','admin') NOT NULL,
            `sender_id`    INT UNSIGNED NOT NULL,
            `body`         TEXT NOT NULL COMMENT 'Encrypted with Pdp_crypto enc:v2:',
            `is_emergency` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = pesan darurat',
            `sent_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `read_at`      TIMESTAMP NULL DEFAULT NULL COMMENT 'NULL = belum dibaca',
            PRIMARY KEY (`id`),
            KEY `idx_messages_room_sent` (`room_id`, `sent_at`),
            KEY `idx_messages_room_read` (`room_id`, `read_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
          COMMENT='Encrypted messenger messages per room, tenant-scoped'";

        if (!$apply) {
            $actions[] = 'WOULD CREATE TABLE nos_messages';
            return $actions;
        }

        $pdo->exec($sql);
        $actions[] = 'APPLIED CREATE TABLE nos_messages';
        return $actions;
    }

    /**
     * Step 20261211_messenger_room_members:
     * Creates nos_message_room_members — membership table linking users to rooms.
     * Supports heterogeneous member types (guru, siswa, orangtua, admin).
     *
     * Idempotent: uses CREATE TABLE IF NOT EXISTS.
     */
    public static function applyMessengerRoomMembersWithPdo(PDO $pdo, bool $apply): array
    {
        $actions = [];

        if (self::tableExists($pdo, 'nos_message_room_members')) {
            $actions[] = 'OK nos_message_room_members already exists';
            return $actions;
        }

        $sql = "CREATE TABLE IF NOT EXISTS `nos_message_room_members` (
            `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `room_id`     INT UNSIGNED NOT NULL,
            `member_type` ENUM('guru','siswa','orangtua','admin') NOT NULL,
            `member_id`   INT UNSIGNED NOT NULL,
            `joined_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_room_member` (`room_id`, `member_type`, `member_id`),
            KEY `idx_members_by_type_id` (`member_type`, `member_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
          COMMENT='Room membership — links users of any role to a message room'";

        if (!$apply) {
            $actions[] = 'WOULD CREATE TABLE nos_message_room_members';
            return $actions;
        }

        $pdo->exec($sql);
        $actions[] = 'APPLIED CREATE TABLE nos_message_room_members';
        return $actions;
    }

    /**
     * Step 20261214_messenger_preferences:
     * Creates nos_messenger_preferences — per-user notification preferences.
     * Idempotent: uses CREATE TABLE IF NOT EXISTS.
     */
    public static function applyMessengerPreferencesWithPdo(PDO $pdo, bool $apply): array
    {
        $actions = [];

        if (self::tableExists($pdo, 'nos_messenger_preferences')) {
            $actions[] = 'OK nos_messenger_preferences already exists';
            return $actions;
        }

        $sql = "CREATE TABLE IF NOT EXISTS `nos_messenger_preferences` (
            `id`                   INT NOT NULL AUTO_INCREMENT,
            `user_id`              INT NOT NULL,
            `member_type`          ENUM('guru','siswa','orangtua','admin') NOT NULL,
            `notif_enabled`        TINYINT(1) NOT NULL DEFAULT 1,
            `notif_jam_mulai`      TIME NOT NULL DEFAULT '06:00:00',
            `notif_jam_selesai`    TIME NOT NULL DEFAULT '21:00:00',
            `emergency_bypass`     TINYINT(1) NOT NULL DEFAULT 1,
            `diluar_jam_dialihkan` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at`           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at`           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_user_member` (`user_id`, `member_type`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
          COMMENT='Per-user notification preferences for Messenger (Tahap 4)'";

        if (!$apply) {
            $actions[] = 'WOULD CREATE TABLE nos_messenger_preferences';
            return $actions;
        }

        $pdo->exec($sql);
        $actions[] = 'APPLIED CREATE TABLE nos_messenger_preferences';
        return $actions;
    }

    /**
     * Step 20261213_messenger_rooms_archived_at:
     * Adds archived_at TIMESTAMP NULL DEFAULT NULL to nos_message_rooms.
     * Idempotent: checks information_schema before ALTER TABLE.
     */
    public static function applyArchivedAtColumnWithPdo(PDO $pdo, bool $apply): array
    {
        $actions = [];

        if (!self::tableExists($pdo, 'nos_message_rooms')) {
            $actions[] = 'SKIPPED: nos_message_rooms does not exist yet';
            return $actions;
        }

        // Check if column already exists
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = 'nos_message_rooms'
               AND column_name = 'archived_at'"
        );
        $stmt->execute();
        if ((int)$stmt->fetchColumn() > 0) {
            $actions[] = 'OK archived_at column already exists on nos_message_rooms';
            return $actions;
        }

        if (!$apply) {
            $actions[] = 'WOULD ADD COLUMN archived_at to nos_message_rooms';
            return $actions;
        }

        $pdo->exec(
            "ALTER TABLE `nos_message_rooms`
             ADD COLUMN `archived_at` TIMESTAMP NULL DEFAULT NULL
             COMMENT 'Set when this room is archived at year-end'"
        );
        $actions[] = 'APPLIED ADD COLUMN archived_at to nos_message_rooms';
        return $actions;
    }
}
