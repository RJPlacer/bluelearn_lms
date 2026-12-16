-- Preserve message content and the legacy active_user field.
-- Add each missing schema object so a partial import can be resumed.
SET @bluelearn_alter = CONCAT_WS(', ',
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages'
      AND COLUMN_NAME = 'read_at'),
    NULL, 'ADD COLUMN `read_at` DATETIME NULL DEFAULT NULL'),
  IF(EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages'
      AND INDEX_NAME = 'idx_bl_messages_unread'),
    NULL, 'ADD KEY `idx_bl_messages_unread` (`receiver_id`, `read_at`, `sender_id`)')
);
SET @bluelearn_ddl = IF(@bluelearn_alter = '', 'DO 0',
  CONCAT('ALTER TABLE `messages` ', @bluelearn_alter));
PREPARE bluelearn_migration FROM @bluelearn_ddl;
EXECUTE bluelearn_migration;
DEALLOCATE PREPARE bluelearn_migration;
