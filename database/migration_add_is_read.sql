-- Migration: Add is_read column to messages table for existing databases
-- Run this in phpMyAdmin SQL or MySQL console if your database was created before this feature.

USE portfolio_db;

ALTER TABLE messages
    ADD COLUMN IF NOT EXISTS is_read TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 AFTER ip_hash;

ALTER TABLE messages
    ADD INDEX IF NOT EXISTS idx_messages_read (is_read);
