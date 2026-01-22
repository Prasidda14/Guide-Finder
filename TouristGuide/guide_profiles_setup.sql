USE guide;


CREATE TABLE IF NOT EXISTS guides (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    city VARCHAR(255) DEFAULT 'Various Locations',
    specialization VARCHAR(255) DEFAULT 'General Tour Guide',
    daily_charge DECIMAL(10, 2) DEFAULT 0.00,
    phone VARCHAR(20) DEFAULT 'Not Available',
    experience_years INT DEFAULT 0,
    languages VARCHAR(500) DEFAULT 'English',
    bio TEXT DEFAULT 'No bio available',
    rating DECIMAL(3, 2) DEFAULT 0.00,
    total_tours INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Add profile_pic column to users table if it doesn't exist
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS profile_pic VARCHAR(255) DEFAULT NULL;

-- Add gender column to users table if it doesn't exist
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS gender ENUM('male', 'female', 'other') DEFAULT NULL;

-- Insert sample guide profiles (optional - for testing)
-- Make sure you have guide users in your users table first
INSERT INTO guides (user_id, city, specialization, daily_charge, phone, experience_years, languages, bio, rating) 
VALUES 
(
    (SELECT id FROM users WHERE user_type = 'guide' LIMIT 1),
    'Paris',
    'Historical Tours & Museums',
    150.00,
    '+33 1 23 45 67 89',
    8,
    'English, French, Spanish',
    'Passionate about French history and culture. I have been guiding tourists through the beautiful streets of Paris for over 8 years, specializing in historical landmarks, world-class museums, and hidden gems that only locals know about.',
    4.8
),
(
    (SELECT id FROM users WHERE user_type = 'guide' LIMIT 1 OFFSET 1),
    'Rome',
    'Ancient History & Architecture',
    180.00,
    '+39 06 1234 5678',
    12,
    'English, Italian, German',
    'Expert in Roman history and archaeology. I love sharing the fascinating stories behind ancient Rome\'s iconic monuments and ruins. With over a decade of experience, I bring history to life!',
    4.9
),
(
    (SELECT id FROM users WHERE user_type = 'guide' LIMIT 1 OFFSET 2),
    'Tokyo',
    'Cultural Tours & Traditional Arts',
    120.00,
    '+81 3-1234-5678',
    5,
    'English, Japanese, Korean',
    'Born and raised in Tokyo, I specialize in showing visitors the perfect blend of traditional and modern Japan. From ancient temples to cutting-edge technology districts, I cover it all!',
    4.7
);

-- Note: The above INSERT statements will only work if you have guide users.
-- You may need to adjust the user_id values or create guide users first.
