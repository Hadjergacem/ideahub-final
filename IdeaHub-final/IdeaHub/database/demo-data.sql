-- Optional demo accounts and ideas. Import after schema.sql, on a fresh database.
--   Admin : admin@ideahub.local  / Admin@12345
--   Member: member@ideahub.local / Member@12345
-- Change these passwords (or delete the accounts) before any real use.

SET NAMES utf8mb4;
USE ideahub;

INSERT IGNORE INTO users (username, email, password_hash, full_name, role) VALUES
('admin',  'admin@ideahub.local',  '$2y$10$MiED00nVj3FeytGfOkfdk.GwCLjb1ow/Wzw0/NJlZS3LJABMSJ84.', 'Site Admin', 'admin'),
('member', 'member@ideahub.local', '$2y$10$mCdIJiQf1pa6LahMwhnUxu/FI7sfJNeToC2sLxNhUZ5diAP88Qd3i', 'Demo Member', 'member');

INSERT INTO ideas (user_id, title, description, category, status, published_at)
SELECT u.id, 'Smart campus recycling', 'Bins that report when they are full, so collection happens only when needed.', 'Environment', 'approved', NOW()
FROM users u
WHERE u.email = 'member@ideahub.local'
  AND NOT EXISTS (SELECT 1 FROM ideas WHERE title = 'Smart campus recycling');

INSERT INTO ideas (user_id, title, description, category, status, published_at)
SELECT u.id, 'مكتبة رقمية للطلاب', 'منصة يتبادل فيها الطلاب الملخصات والمراجع بدل ما كل واحد يبدأ من الصفر.', 'Education', 'approved', NOW()
FROM users u
WHERE u.email = 'member@ideahub.local'
  AND NOT EXISTS (SELECT 1 FROM ideas WHERE title = 'مكتبة رقمية للطلاب');

INSERT INTO ideas (user_id, title, description, category, status)
SELECT u.id, 'Peer tutoring app', 'Match students who need help with students who can give it.', 'Technology', 'pending'
FROM users u
WHERE u.email = 'member@ideahub.local'
  AND NOT EXISTS (SELECT 1 FROM ideas WHERE title = 'Peer tutoring app');
