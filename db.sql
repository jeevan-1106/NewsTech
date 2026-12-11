CREATE DATABASE IF NOT EXISTS newstech_php CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE newstech_php;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('reader', 'admin') NOT NULL DEFAULT 'reader',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(120) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS articles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    author_id INT NULL,
    title VARCHAR(220) NOT NULL,
    slug VARCHAR(240) NOT NULL UNIQUE,
    summary TEXT NOT NULL,
    body MEDIUMTEXT NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    status ENUM('draft', 'published') NOT NULL DEFAULT 'published',
    published_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_articles_status_pub (status, published_at),
    INDEX idx_articles_category (category_id),
    CONSTRAINT fk_articles_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_articles_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    article_id INT NOT NULL,
    user_id INT NULL,
    author_name VARCHAR(100) NOT NULL,
    body TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_comments_article (article_id),
    CONSTRAINT fk_comments_article FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Seed users: admin@newstech.local / Admin@123, reader@newstech.local / Reader@123
INSERT INTO users (name, email, password_hash, role)
SELECT 'Site Admin', 'admin@newstech.local', '$2y$10$.lr6cPOyEZrfnFhPcAES1.gwo7TFnfBh9gIMIosd6JgbVZHaRrL/K', 'admin'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@newstech.local');

INSERT INTO users (name, email, password_hash, role)
SELECT 'Asha Reader', 'reader@newstech.local', '$2y$10$T3/okoVIOsc.3FdwJCH/9u0VNFNwrrHluPBpdK8eJROP1Bdhrt12m', 'reader'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'reader@newstech.local');

-- Seed categories
INSERT INTO categories (name, slug)
SELECT 'Artificial Intelligence', 'artificial-intelligence'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'artificial-intelligence');

INSERT INTO categories (name, slug)
SELECT 'Smartphones', 'smartphones'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'smartphones');

INSERT INTO categories (name, slug)
SELECT 'Cybersecurity', 'cybersecurity'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'cybersecurity');

INSERT INTO categories (name, slug)
SELECT 'Space Technology', 'space-technology'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'space-technology');

-- Seed articles
INSERT INTO articles (category_id, author_id, title, slug, summary, body, image, status, published_at)
SELECT c.id, u.id,
    'AI Tools Are Becoming More Useful',
    'ai-tools-are-becoming-more-useful',
    'AI tools are being used for learning, writing and everyday tasks.',
    'AI tools can help summarize information, generate ideas and complete repetitive tasks. Students and businesses are exploring ways to use them responsibly. Always check AI-generated information for accuracy and verify primary sources before publishing.',
    'ai.png', 'published', NOW() - INTERVAL 1 DAY
FROM categories c, users u
WHERE c.slug = 'artificial-intelligence' AND u.email = 'admin@newstech.local'
  AND NOT EXISTS (SELECT 1 FROM articles WHERE slug = 'ai-tools-are-becoming-more-useful');

INSERT INTO articles (category_id, author_id, title, slug, summary, body, image, status, published_at)
SELECT c.id, u.id,
    'Smartphones Continue to Improve',
    'smartphones-continue-to-improve',
    'New phone features focus on cameras, battery life and performance.',
    'Smartphone makers continue to improve camera quality, battery efficiency and performance. Buyers should compare price, long-term software support and battery endurance before choosing a device.',
    'phone.png', 'published', NOW() - INTERVAL 2 DAY
FROM categories c, users u
WHERE c.slug = 'smartphones' AND u.email = 'admin@newstech.local'
  AND NOT EXISTS (SELECT 1 FROM articles WHERE slug = 'smartphones-continue-to-improve');

INSERT INTO articles (category_id, author_id, title, slug, summary, body, image, status, published_at)
SELECT c.id, u.id,
    'Why Strong Passwords Matter',
    'why-strong-passwords-matter',
    'Good password habits help protect online accounts.',
    'Use a different, strong password for each account and store credentials in a trusted password manager. Multi-factor authentication adds another layer of protection against credential stuffing and phishing attacks.',
    'security.png', 'published', NOW() - INTERVAL 3 DAY
FROM categories c, users u
WHERE c.slug = 'cybersecurity' AND u.email = 'admin@newstech.local'
  AND NOT EXISTS (SELECT 1 FROM articles WHERE slug = 'why-strong-passwords-matter');

INSERT INTO articles (category_id, author_id, title, slug, summary, body, image, status, published_at)
SELECT c.id, u.id,
    'Satellites Help Connect Remote Areas',
    'satellites-help-connect-remote-areas',
    'Satellite systems can provide communication where network coverage is limited.',
    'Communication satellites can help deliver internet and emergency services to remote regions. Engineering challenges include launch costs, signal latency, spectrum interference and managing orbital debris responsibly.',
    'satellite.png', 'published', NOW() - INTERVAL 4 DAY
FROM categories c, users u
WHERE c.slug = 'space-technology' AND u.email = 'admin@newstech.local'
  AND NOT EXISTS (SELECT 1 FROM articles WHERE slug = 'satellites-help-connect-remote-areas');

INSERT INTO articles (category_id, author_id, title, slug, summary, body, image, status, published_at)
SELECT c.id, u.id,
    'Open Weights Models Run Locally on Laptops',
    'open-weights-models-run-locally-on-laptops',
    'Quantized AI models allow developers to test inference offline.',
    'Advances in model quantization and unified memory hardware mean small language models can now run directly on developer laptops without cloud latency, enabling private offline prototyping.',
    'ai.png', 'published', NOW() - INTERVAL 5 DAY
FROM categories c, users u
WHERE c.slug = 'artificial-intelligence' AND u.email = 'admin@newstech.local'
  AND NOT EXISTS (SELECT 1 FROM articles WHERE slug = 'open-weights-models-run-locally-on-laptops');

INSERT INTO articles (category_id, author_id, title, slug, summary, body, image, status, published_at)
SELECT c.id, u.id,
    'Passkeys Replace Traditional Logins',
    'passkeys-replace-traditional-logins',
    'Phishing-resistant FIDO2 credentials are rolling out across major sites.',
    'Passkeys use public-key cryptography bound to a user device, eliminating shared secrets that attackers can phish or replay. Major browsers and mobile operating systems now support synced passkeys natively.',
    'security.png', 'published', NOW() - INTERVAL 6 DAY
FROM categories c, users u
WHERE c.slug = 'cybersecurity' AND u.email = 'admin@newstech.local'
  AND NOT EXISTS (SELECT 1 FROM articles WHERE slug = 'passkeys-replace-traditional-logins');

INSERT INTO articles (category_id, author_id, title, slug, summary, body, image, status, published_at)
SELECT c.id, u.id,
    'Upcoming Foldable Phone Durability Review',
    'upcoming-foldable-phone-durability-review',
    'Draft preview: testing hinge seals and ultra-thin glass over 30 days.',
    'This article is saved as a draft so editors and admins can verify the draft vs published workflow before releasing it to readers.',
    'phone.png', 'draft', NULL
FROM categories c, users u
WHERE c.slug = 'smartphones' AND u.email = 'admin@newstech.local'
  AND NOT EXISTS (SELECT 1 FROM articles WHERE slug = 'upcoming-foldable-phone-durability-review');

-- Seed sample comment
INSERT INTO comments (article_id, user_id, author_name, body)
SELECT a.id, u.id, u.name, 'Great overview of practical AI verification habits for students.'
FROM articles a, users u
WHERE a.slug = 'ai-tools-are-becoming-more-useful' AND u.email = 'reader@newstech.local'
  AND NOT EXISTS (SELECT 1 FROM comments WHERE article_id = a.id);
