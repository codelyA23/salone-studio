-- Import after schema.sql. Safe to run again.
USE salone_studio_group;

CREATE TABLE IF NOT EXISTS member_profiles (
    user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    bio VARCHAR(600) NOT NULL DEFAULT '',
    interest VARCHAR(24) NOT NULL DEFAULT '',
    is_admin BOOLEAN NOT NULL DEFAULT FALSE,
    is_mentor BOOLEAN NOT NULL DEFAULT FALSE,
    is_suspended BOOLEAN NOT NULL DEFAULT FALSE,
    CONSTRAINT fk_profile_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS member_photos (
    user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    mime VARCHAR(16) NOT NULL,
    image MEDIUMBLOB NOT NULL,
    CONSTRAINT fk_photo_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    description VARCHAR(1600) NOT NULL,
    event_type ENUM('Workshop', 'Training', 'Meetup') NOT NULL,
    location VARCHAR(140) NOT NULL,
    starts_at DATETIME NOT NULL,
    capacity SMALLINT UNSIGNED NOT NULL,
    is_archived BOOLEAN NOT NULL DEFAULT FALSE,
    INDEX idx_events_start (is_archived, starts_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS event_registrations (
    event_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    registered_at DATETIME NOT NULL,
    status ENUM('Registered', 'Attended', 'Absent', 'Cancelled') NOT NULL DEFAULT 'Registered',
    PRIMARY KEY (event_id, user_id),
    INDEX idx_event_member (user_id, event_id),
    CONSTRAINT fk_registration_event FOREIGN KEY (event_id) REFERENCES events(id),
    CONSTRAINT fk_registration_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS resources (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    starter_key VARCHAR(32) NULL UNIQUE,
    title VARCHAR(100) NOT NULL,
    description VARCHAR(600) NOT NULL,
    topic VARCHAR(24) NOT NULL,
    url VARCHAR(500) NOT NULL,
    is_archived BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE=InnoDB;

INSERT IGNORE INTO resources (starter_key, title, description, topic, url) VALUES
('django', 'Django Girls tutorial', 'Build a website with Python and Django using a beginner-friendly, step-by-step guide.', 'Python & Django', 'https://tutorial.djangogirls.org/en/'),
('mdn', 'MDN: Learn web development', 'Learn the building blocks of the web, from meaningful HTML to responsive CSS.', 'HTML & CSS', 'https://developer.mozilla.org/en-US/docs/Learn_web_development'),
('php', 'The PHP manual', 'Read about PHP syntax, forms, functions and language features.', 'PHP', 'https://www.php.net/manual/en/'),
('coaching', 'Django Girls coaching guide', 'Ideas for helping beginners learn with patience, clarity and encouragement.', 'Community', 'https://coach.djangogirls.org/'),
('hashing', 'PHP password hashing', 'Understand how password_hash and password_verify protect stored passwords.', 'Security', 'https://www.php.net/manual/en/faq.passwords.php'),
('github', 'GitHub Skills', 'Practise Git, repositories and the everyday workflow of sharing code.', 'Git & GitHub', 'https://skills.github.com/');

CREATE TABLE IF NOT EXISTS discussions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    author_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(120) NOT NULL,
    body VARCHAR(3000) NOT NULL,
    created_at DATETIME NOT NULL,
    is_hidden BOOLEAN NOT NULL DEFAULT FALSE,
    INDEX idx_discussion_visibility (is_hidden, id),
    CONSTRAINT fk_discussion_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS discussion_replies (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    discussion_id BIGINT UNSIGNED NOT NULL,
    author_id BIGINT UNSIGNED NOT NULL,
    body VARCHAR(3000) NOT NULL,
    created_at DATETIME NOT NULL,
    is_hidden BOOLEAN NOT NULL DEFAULT FALSE,
    INDEX idx_reply_discussion (discussion_id, is_hidden, id),
    CONSTRAINT fk_reply_discussion FOREIGN KEY (discussion_id) REFERENCES discussions(id) ON DELETE CASCADE,
    CONSTRAINT fk_reply_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mentorships (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    learner_id BIGINT UNSIGNED NOT NULL,
    mentor_id BIGINT UNSIGNED NOT NULL,
    message VARCHAR(600) NOT NULL,
    status ENUM('Pending', 'Accepted', 'Declined', 'Withdrawn', 'Closed') NOT NULL DEFAULT 'Pending',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY uq_mentorship_pair (learner_id, mentor_id),
    INDEX idx_mentorship_mentor (mentor_id, status),
    CONSTRAINT fk_mentorship_learner FOREIGN KEY (learner_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_mentorship_mentor FOREIGN KEY (mentor_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
