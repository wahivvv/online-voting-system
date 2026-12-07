
-- =====================================
-- ONLINE VOTING SYSTEM
-- COMPLETE DATABASE
-- =====================================

CREATE DATABASE IF NOT EXISTS online_voting_system;
USE online_voting_system;

-- RESET TABLES
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS votes;
DROP TABLE IF EXISTS candidates;
DROP TABLE IF EXISTS elections;
DROP TABLE IF EXISTS positions;
DROP TABLE IF EXISTS voters;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================
-- 1. USERS TABLE
-- =====================================

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'voter') NOT NULL DEFAULT 'voter',
    account_status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================
-- 2. VOTERS TABLE
-- =====================================

CREATE TABLE voters (
    voter_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    voter_number VARCHAR(30) NOT NULL UNIQUE,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    course VARCHAR(100),
    year_level VARCHAR(30),

    FOREIGN KEY (user_id)
    REFERENCES users(user_id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================
-- 3. POSITIONS TABLE
-- =====================================

CREATE TABLE positions (
    position_id INT AUTO_INCREMENT PRIMARY KEY,
    position_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT
) ENGINE=InnoDB;

-- =====================================
-- 4. ELECTIONS TABLE
-- =====================================

CREATE TABLE elections (
    election_id INT AUTO_INCREMENT PRIMARY KEY,
    election_name VARCHAR(150) NOT NULL,
    description TEXT,
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    status ENUM('draft', 'published', 'closed')
    DEFAULT 'draft',

    CHECK (end_date > start_date)
) ENGINE=InnoDB;

-- =====================================
-- 5. CANDIDATES TABLE
-- =====================================

CREATE TABLE candidates (
    candidate_id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT NOT NULL,
    position_id INT NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    party_name VARCHAR(100),
    biography TEXT,
    photo VARCHAR(255),

    UNIQUE KEY unique_candidate
    (candidate_id, election_id, position_id),

    FOREIGN KEY (election_id)
    REFERENCES elections(election_id)
    ON DELETE CASCADE,

    FOREIGN KEY (position_id)
    REFERENCES positions(position_id)
    ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================
-- 6. VOTES TABLE
-- =====================================

CREATE TABLE votes (
    vote_id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT NOT NULL,
    position_id INT NOT NULL,
    candidate_id INT NOT NULL,
    voter_id INT NOT NULL,
    voted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY prevent_duplicate_vote
    (voter_id, election_id, position_id),

    FOREIGN KEY (voter_id)
    REFERENCES voters(voter_id)
    ON DELETE RESTRICT,

    FOREIGN KEY (election_id)
    REFERENCES elections(election_id)
    ON DELETE CASCADE,

    FOREIGN KEY (position_id)
    REFERENCES positions(position_id)
    ON DELETE RESTRICT,

    FOREIGN KEY (candidate_id, election_id, position_id)
    REFERENCES candidates(candidate_id, election_id, position_id)
    ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================
-- 7. ACTIVITY LOGS TABLE
-- =====================================

CREATE TABLE activity_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    activity VARCHAR(255) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
    REFERENCES users(user_id)
    ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================
-- SAMPLE ADMIN ACCOUNT
-- =====================================

-- Password hashes will be generated through PHP.
-- Do not use a plain-text password here.

-- =====================================
-- SAMPLE POSITIONS
-- =====================================

INSERT INTO positions (position_name, description)
VALUES
('President', 'Student Council President'),
('Vice President', 'Student Council Vice President'),
('Secretary', 'Student Council Secretary'),
('Treasurer', 'Student Council Treasurer');

-- =====================================
-- SAMPLE ELECTION
-- =====================================

INSERT INTO elections
(election_name, description, start_date, end_date, status)
VALUES
(
    'Student Council Election 2026',
    'Student Council Election Sample',
    DATE_SUB(NOW(), INTERVAL 1 DAY),
    DATE_ADD(NOW(), INTERVAL 7 DAY),
    'published'
);

-- =====================================
-- SAMPLE CANDIDATES
-- =====================================

INSERT INTO candidates
(election_id, position_id, first_name, last_name, party_name, biography)
VALUES
(1, 1, 'Xander', 'Dayrit', 'Unity Party',
 'Responsible student leader.'),

(1, 1, 'John Mark', 'Germinal', 'Progress Party',
 'Dedicated to student development.'),

(1, 2, 'Jerryco', 'Araes', 'Unity Party',
 'Committed to student service.'),

(1, 2, 'Mark', 'Lopez', 'Progress Party',
 'Focused on student activities.'),

(1, 3, 'Wahiv', 'Paquibot', 'Unity Party',
 'Organized and hardworking.'),

(1, 3, 'James', 'Ramos', 'Progress Party',
 'Interested in student leadership.'),

(1, 4, 'Carlo', 'Mendoza', 'Unity Party',
 'Responsible with finances.'),

(1, 4, 'Angela', 'Flores', 'Progress Party',
 'Committed to transparency.');

-- =====================================
-- CHECK DATABASE
-- =====================================

SHOW TABLES;

SELECT * FROM positions;
SELECT * FROM elections;
SELECT * FROM candidates;


SELECT user_id, username, role, account_status
FROM users
WHERE username = 'admin';

CREATE TABLE IF NOT EXISTS system_settings (
    setting_id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);

INSERT IGNORE INTO system_settings (setting_key, setting_value)
VALUES
('system_name', 'Online Voting System'),
('school_name', 'Your School Name'),
('system_description', 'Student Council Election System'),
('contact_email', 'admin@example.com');