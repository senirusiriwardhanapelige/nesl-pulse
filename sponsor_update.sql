USE nesl_pulse;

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
