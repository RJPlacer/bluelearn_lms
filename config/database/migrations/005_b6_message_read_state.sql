-- BlueLearn B6: import ONCE into the existing lmsdb after backing it up.
-- No message content or legacy active_user field is modified.
ALTER TABLE `messages`
  ADD COLUMN `read_at` DATETIME NULL DEFAULT NULL,
  ADD KEY `idx_bl_messages_unread` (`receiver_id`, `read_at`, `sender_id`);
