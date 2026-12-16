CREATE DATABASE IF NOT EXISTS nesl_pulse CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nesl_pulse;

CREATE TABLE team (
    team_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    team_name VARCHAR(40) NOT NULL UNIQUE
);

CREATE TABLE player (
    player_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    player_name VARCHAR(40) NOT NULL,
    team_id INT NOT NULL,
    FOREIGN KEY (team_id) REFERENCES team (team_id)
);

CREATE TABLE fixture (
    match_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    home_team_id INT NOT NULL,
    away_team_id INT NOT NULL,
    match_status ENUM('upcoming', 'live', 'finished') NOT NULL DEFAULT 'upcoming',
    FOREIGN KEY (home_team_id) REFERENCES team (team_id),
    FOREIGN KEY (away_team_id) REFERENCES team (team_id)
);

CREATE TABLE user (
    user_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    user_dob DATE NOT NULL,
    user_role ENUM('fan', 'player', 'coach', 'sponsor', 'admin') NOT NULL DEFAULT 'fan',
    is_private BOOLEAN NOT NULL DEFAULT TRUE,
    failed_login_count INT NOT NULL DEFAULT 0,
    locked_until DATETIME NULL
);

CREATE TABLE consent_record (
    consent_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    consent_type ENUM('personalisation', 'marketing', 'parent') NOT NULL,
    is_given BOOLEAN NOT NULL DEFAULT FALSE,
    given_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES user (user_id) ON DELETE CASCADE
);

CREATE TABLE follow (
    user_id INT NOT NULL,
    team_id INT NOT NULL,
    PRIMARY KEY (user_id, team_id),
    FOREIGN KEY (user_id) REFERENCES user (user_id) ON DELETE CASCADE,
    FOREIGN KEY (team_id) REFERENCES team (team_id) ON DELETE CASCADE
);

CREATE TABLE match_event (
    event_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    match_id INT NOT NULL,
    event_time DATETIME NOT NULL,
    event_type VARCHAR(30) NOT NULL,
    team_id INT NOT NULL,
    FOREIGN KEY (match_id) REFERENCES fixture (match_id),
    FOREIGN KEY (team_id) REFERENCES team (team_id)
);

CREATE TABLE ai_commentary (
    commentary_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL UNIQUE,
    commentary_text VARCHAR(280) NOT NULL,
    is_hidden BOOLEAN NOT NULL DEFAULT FALSE,
    FOREIGN KEY (event_id) REFERENCES match_event (event_id) ON DELETE CASCADE
);

CREATE TABLE player_match_stat (
    stat_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    match_id INT NOT NULL,
    player_id INT NOT NULL,
    kills INT NOT NULL DEFAULT 0,
    deaths INT NOT NULL DEFAULT 0,
    assists INT NOT NULL DEFAULT 0,
    FOREIGN KEY (match_id) REFERENCES fixture (match_id),
    FOREIGN KEY (player_id) REFERENCES player (player_id)
);

CREATE TABLE campaign (
    campaign_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    sponsor_id INT NOT NULL,
    campaign_name VARCHAR(80) NOT NULL,
    FOREIGN KEY (sponsor_id) REFERENCES user (user_id) ON DELETE CASCADE
);

CREATE TABLE campaign_stat (
    stat_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT NOT NULL,
    region_name VARCHAR(60) NOT NULL,
    fan_count INT NOT NULL DEFAULT 0,
    engagement_count INT NOT NULL DEFAULT 0,
    FOREIGN KEY (campaign_id) REFERENCES campaign (campaign_id) ON DELETE CASCADE
);

CREATE TABLE product (
    product_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(80) NOT NULL,
    product_category ENUM('merch', 'collectible', 'pass') NOT NULL,
    product_price DECIMAL(8,2) NOT NULL,
    stock_count INT NOT NULL DEFAULT 0
);

CREATE TABLE `order` (
    order_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_status ENUM('basket', 'paid', 'cancelled') NOT NULL DEFAULT 'basket',
    order_total DECIMAL(8,2) NOT NULL,
    delivery_name VARCHAR(80) NOT NULL,
    address_line VARCHAR(100) NOT NULL,
    city VARCHAR(50) NOT NULL,
    postcode VARCHAR(8) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES user (user_id) ON DELETE CASCADE
);

CREATE TABLE order_item (
    order_item_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    item_quantity INT NOT NULL,
    unit_price DECIMAL(8,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES `order` (order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES product (product_id)
);

INSERT INTO team (team_id, team_name) VALUES (1, 'Apex Foxes'), (2, 'Neon Wolves');

INSERT INTO player (player_id, player_name, team_id) VALUES
    (1, 'Vexa', 1), (2, 'Rook', 1), (3, 'Mizu', 1),
    (4, 'Dash', 2), (5, 'Kira', 2), (6, 'Bolt', 2);

INSERT INTO fixture (match_id, home_team_id, away_team_id, match_status) VALUES (1, 1, 2, 'live');

INSERT INTO match_event (event_id, match_id, event_time, event_type, team_id) VALUES
    (1, 1, DATE_SUB(NOW(), INTERVAL 25 MINUTE), 'round_won', 1),
    (2, 1, DATE_SUB(NOW(), INTERVAL 20 MINUTE), 'round_won', 2),
    (3, 1, DATE_SUB(NOW(), INTERVAL 15 MINUTE), 'round_won', 1),
    (4, 1, DATE_SUB(NOW(), INTERVAL 5 MINUTE), 'round_won', 1);

INSERT INTO ai_commentary (event_id, commentary_text) VALUES
    (1, 'Apex Foxes take the opening round and lead 1-0.'),
    (2, 'Neon Wolves level things up at 1-1.'),
    (3, 'Apex Foxes win another round and move ahead 2-1.'),
    (4, 'Apex Foxes make it 3-1 and look in control.');

INSERT INTO player_match_stat (match_id, player_id, kills, deaths, assists) VALUES
    (1, 1, 14, 8, 5), (1, 2, 9, 7, 11), (1, 3, 6, 9, 8),
    (1, 4, 12, 10, 4), (1, 5, 10, 8, 6), (1, 6, 5, 11, 9);

INSERT INTO product (product_id, product_name, product_category, product_price, stock_count) VALUES
    (1, 'Apex Foxes Home Jersey', 'merch', 39.99, 25),
    (2, 'Neon Wolves Cap', 'merch', 19.99, 40),
    (3, 'Vexa Collectible Figure', 'collectible', 24.99, 8),
    (4, 'Limited Edition Pin Set', 'collectible', 9.99, 0),
    (5, 'Grand Final VIP Pass', 'pass', 120.00, 5);

INSERT INTO user (user_id, email, password_hash, user_dob, user_role, is_private) VALUES
    (1, 'fan@example.com', '$2y$10$FcnB.LB7xjol5fl5qKvYoOf/TvTNHbLOd6/cccwm/Q4vgcrV5oGOG', '2001-03-14', 'fan', 0);

INSERT INTO user (email, password_hash, user_dob, user_role, is_private) VALUES
    ('sponsor@example.com', '$2y$10$FcnB.LB7xjol5fl5qKvYoOf/TvTNHbLOd6/cccwm/Q4vgcrV5oGOG', '1990-06-01', 'sponsor', 0);

INSERT INTO campaign (sponsor_id, campaign_name)
    SELECT user_id, 'Grand Final Energy Drink Campaign' FROM user WHERE email = 'sponsor@example.com';

INSERT INTO campaign_stat (campaign_id, region_name, fan_count, engagement_count)
    SELECT campaign_id, r.region_name, r.fan_count, r.engagement_count
    FROM campaign,
    (SELECT 'London' AS region_name, 240 AS fan_count, 1180 AS engagement_count
     UNION ALL SELECT 'North West', 95, 410
     UNION ALL SELECT 'Scotland', 7, 22
     UNION ALL SELECT 'Wales', 4, 15
     UNION ALL SELECT 'West Midlands', 61, 230) r
    WHERE campaign_name = 'Grand Final Energy Drink Campaign';
