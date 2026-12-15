-- ساختار جدول لایسنس‌ها (بر اساس کوئری‌های license-api.php)
CREATE TABLE IF NOT EXISTS licenses (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  license_key VARCHAR(191) NOT NULL,
  product VARCHAR(191) NOT NULL,
  domain VARCHAR(255) NOT NULL DEFAULT '*',
  status VARCHAR(32) NOT NULL DEFAULT 'active',
  pro TINYINT(1) NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  last_check DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_license (license_key, product, domain)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
