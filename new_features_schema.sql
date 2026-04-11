-- ═══════════════════════════════════════════════════════════════════
-- CARPOOL CONNECT - FULL FEATURES SCHEMA
-- Run this in phpMyAdmin on your 'carpooling' database
-- ═══════════════════════════════════════════════════════════════════

-- ── 1. RATINGS & REVIEWS ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS ratings (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    booking_id    INT NOT NULL,
    ride_id       INT NOT NULL,
    reviewer_id   INT NOT NULL,
    reviewed_id   INT NOT NULL,
    role          ENUM('passenger','driver') NOT NULL,
    rating        TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment       TEXT DEFAULT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_booking_role (booking_id, role),
    FOREIGN KEY (booking_id)  REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewer_id) REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (reviewed_id) REFERENCES users(id)    ON DELETE CASCADE
);

-- ── 2. MESSAGES / IN-APP CHAT ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS messages (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    booking_id  INT NOT NULL,
    sender_id   INT NOT NULL,
    receiver_id INT NOT NULL,
    message     TEXT NOT NULL,
    is_read     TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id)  REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id)   REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id)    ON DELETE CASCADE
);

-- ── 3. NOTIFICATIONS ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    type       VARCHAR(50) NOT NULL,
    title      VARCHAR(150) NOT NULL,
    body       TEXT NOT NULL,
    link       VARCHAR(255) DEFAULT NULL,
    is_read    TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── 4. WALLET ───────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS wallets (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL UNIQUE,
    balance    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS wallet_transactions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    type        ENUM('topup','payment','refund','commission') NOT NULL,
    amount      DECIMAL(10,2) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    booking_id  INT DEFAULT NULL,
    mpesa_code  VARCHAR(50) DEFAULT NULL,
    balance_after DECIMAL(12,2) NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── 5. PROMO CODES ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS promo_codes (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    code            VARCHAR(20) NOT NULL UNIQUE,
    discount_type   ENUM('percent','fixed') NOT NULL DEFAULT 'fixed',
    discount_value  DECIMAL(10,2) NOT NULL,
    max_uses        INT DEFAULT NULL,
    used_count      INT DEFAULT 0,
    expires_at      DATETIME DEFAULT NULL,
    is_active       TINYINT(1) DEFAULT 1,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS promo_uses (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    promo_id   INT NOT NULL,
    user_id    INT NOT NULL,
    booking_id INT NOT NULL,
    used_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_promo (promo_id, user_id),
    FOREIGN KEY (promo_id) REFERENCES promo_codes(id),
    FOREIGN KEY (user_id)  REFERENCES users(id)
);

-- ── 6. WAITLIST ─────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS waitlist (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    ride_id    INT NOT NULL,
    user_id    INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_waitlist (ride_id, user_id),
    FOREIGN KEY (ride_id) REFERENCES rides(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── 7. EMERGENCY CONTACTS & SOS ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS emergency_contacts (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    name       VARCHAR(100) NOT NULL,
    phone      VARCHAR(20) NOT NULL,
    relation   VARCHAR(50) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS sos_alerts (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    booking_id   INT DEFAULT NULL,
    latitude     DECIMAL(10,7) DEFAULT NULL,
    longitude    DECIMAL(10,7) DEFAULT NULL,
    status       ENUM('active','resolved') DEFAULT 'active',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ── 8. DRIVER VERIFICATION ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS driver_verifications (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL UNIQUE,
    national_id     VARCHAR(20) DEFAULT NULL,
    id_photo        VARCHAR(255) DEFAULT NULL,
    license_photo   VARCHAR(255) DEFAULT NULL,
    status          ENUM('pending','approved','rejected') DEFAULT 'pending',
    admin_notes     TEXT DEFAULT NULL,
    submitted_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at     DATETIME DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── 9. ADMIN PANEL ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS admin_users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL UNIQUE,
    role       ENUM('superadmin','support','finance') DEFAULT 'support',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ── 10. LOCATION TRACKING ───────────────────────────────────────────
ALTER TABLE rides
    ADD COLUMN IF NOT EXISTS pickup_lat   DECIMAL(10,7) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS pickup_lng   DECIMAL(10,7) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS dropoff_lat  DECIMAL(10,7) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS dropoff_lng  DECIMAL(10,7) DEFAULT NULL;

ALTER TABLE bookings
    ADD COLUMN IF NOT EXISTS pickup_lat   DECIMAL(10,7) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS pickup_lng   DECIMAL(10,7) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS pickup_address VARCHAR(255) DEFAULT NULL;

-- ── 11. ADD avg_rating to users ─────────────────────────────────────
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS avg_rating    DECIMAL(3,2) DEFAULT 0.00,
    ADD COLUMN IF NOT EXISTS total_ratings INT DEFAULT 0,
    ADD COLUMN IF NOT EXISTS is_verified   TINYINT(1) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS is_suspended  TINYINT(1) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS phone         VARCHAR(20) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS profile_photo VARCHAR(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS bio           TEXT DEFAULT NULL;

-- ── 12. COMMISSION SETTINGS ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS settings (
    `key`   VARCHAR(100) PRIMARY KEY,
    `value` VARCHAR(255) NOT NULL
);
INSERT IGNORE INTO settings (`key`, `value`) VALUES
    ('commission_percent', '10'),
    ('min_ride_price', '10'),
    ('max_ride_price', '2000'),
    ('platform_name', 'Carpool Connect'),
    ('sms_enabled', '1');

-- ── Seed a test promo code ───────────────────────────────────────────
INSERT IGNORE INTO promo_codes (code, discount_type, discount_value, max_uses, expires_at)
VALUES ('FIRST50', 'percent', 50, 100, DATE_ADD(NOW(), INTERVAL 6 MONTH));

-- ── Indexes ──────────────────────────────────────────────────────────
CREATE INDEX IF NOT EXISTS idx_messages_booking   ON messages(booking_id);
CREATE INDEX IF NOT EXISTS idx_notif_user_unread  ON notifications(user_id, is_read);
CREATE INDEX IF NOT EXISTS idx_ratings_reviewed   ON ratings(reviewed_id);
CREATE INDEX IF NOT EXISTS idx_waitlist_ride      ON waitlist(ride_id);
