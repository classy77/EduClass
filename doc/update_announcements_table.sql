-- Add priority column to announcements table
ALTER TABLE announcements
ADD COLUMN priority ENUM('normal', 'important', 'urgent') DEFAULT 'normal' AFTER content;

-- Add created_by column to announcements table
ALTER TABLE announcements
ADD COLUMN created_by INT UNSIGNED AFTER priority,
ADD FOREIGN KEY (created_by) REFERENCES users(id);