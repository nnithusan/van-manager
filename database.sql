-- Van Manager database tables (MySQL / MariaDB)
-- install.php runs this automatically. To import by hand in phpMyAdmin:
-- create a database called van_manager first, select it, then import this file.

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS trips (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  trip_date   DATE NOT NULL,
  pickup_time VARCHAR(5)   NOT NULL DEFAULT '',
  hire_type   ENUM('Normal','PickMe','Family') NOT NULL DEFAULT 'Normal',
  status      ENUM('done','booked','request') NOT NULL DEFAULT 'done',
  customer    VARCHAR(150) NOT NULL DEFAULT '',
  phone       VARCHAR(20)  NOT NULL DEFAULT '',
  from_place  VARCHAR(120) NOT NULL,
  to_place    VARCHAR(120) NOT NULL,
  round_trip  TINYINT(1)   NOT NULL DEFAULT 0,
  start_km    INT UNSIGNED NULL,
  end_km      INT UNSIGNED NULL,
  distance_km DECIMAL(9,1)  NOT NULL DEFAULT 0,
  amount      DECIMAL(12,2) NOT NULL DEFAULT 0,
  advance     DECIMAL(12,2) NOT NULL DEFAULT 0,
  commission  DECIMAL(12,2) NOT NULL DEFAULT 0,
  other_cost  DECIMAL(12,2) NOT NULL DEFAULT 0,
  paid        TINYINT(1)    NOT NULL DEFAULT 1,
  note        VARCHAR(255)  NOT NULL DEFAULT '',
  created_by  INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_trip_date (trip_date),
  KEY idx_hire_type (hire_type),
  KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS expenses (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  exp_date        DATE NOT NULL,
  category        VARCHAR(60)   NOT NULL,
  amount          DECIMAL(12,2) NOT NULL DEFAULT 0,
  litres          DECIMAL(9,2)  NOT NULL DEFAULT 0,
  price_per_litre DECIMAL(9,2)  NOT NULL DEFAULT 0,
  odometer        INT UNSIGNED NULL,
  note            VARCHAR(255)  NOT NULL DEFAULT '',
  created_by      INT UNSIGNED NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_exp_date (exp_date),
  KEY idx_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  skey   VARCHAR(50) PRIMARY KEY,
  svalue TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
