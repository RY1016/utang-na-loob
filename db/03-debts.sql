-- =============================================
-- Migration 03: debts and payments for Utang Na Loob
-- =============================================

CREATE TABLE IF NOT EXISTS debts (
    debt_id INT AUTO_INCREMENT PRIMARY KEY,
    debt_user_id INT NOT NULL,
    debt_amount DECIMAL(10,2) NOT NULL,
    debt_due_date DATE NOT NULL,
    debt_status ENUM('unpaid', 'paid') NOT NULL DEFAULT 'unpaid',
    debt_created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_debts_user
        FOREIGN KEY (debt_user_id) REFERENCES users(user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    debt_id INT NOT NULL,
    payment_amount DECIMAL(10,2) NOT NULL,
    payment_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_debt
        FOREIGN KEY (debt_id) REFERENCES debts(debt_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Two extra friends so the leaderboard has something to rank.
-- Password for both is admin123, the same hash used in db/schema.sql.
INSERT INTO users (user_email, user_username, user_password, user_role)
VALUES
    ('juan@gmail.com', 'juan', '$2a$05$bvIG6Nmid91Mu9RcmmWZfO5HJIMCT8riNW0hEp8f6/FuA2/mHZFpe', 'user'),
    ('maria@gmail.com', 'maria', '$2a$05$bvIG6Nmid91Mu9RcmmWZfO5HJIMCT8riNW0hEp8f6/FuA2/mHZFpe', 'user')
ON DUPLICATE KEY UPDATE user_username = VALUES(user_username);

-- Sample debts so the Day 1 screens can be checked before the CRUD form exists.
INSERT INTO debts (debt_user_id, debt_amount, debt_due_date, debt_status)
SELECT user_id, 1500.00, CURDATE() - INTERVAL 12 DAY, 'unpaid'
FROM users
WHERE user_username = 'user'
  AND NOT EXISTS (
      SELECT 1 FROM debts d WHERE d.debt_user_id = users.user_id
  );

INSERT INTO debts (debt_user_id, debt_amount, debt_due_date, debt_status)
SELECT user_id, 800.00, CURDATE() + INTERVAL 7 DAY, 'unpaid'
FROM users
WHERE user_username = 'juan'
  AND NOT EXISTS (
      SELECT 1 FROM debts d WHERE d.debt_user_id = users.user_id
  );

INSERT INTO debts (debt_user_id, debt_amount, debt_due_date, debt_status)
SELECT user_id, 3000.00, CURDATE() - INTERVAL 1 DAY, 'unpaid'
FROM users
WHERE user_username = 'maria'
  AND NOT EXISTS (
      SELECT 1 FROM debts d WHERE d.debt_user_id = users.user_id
  );
