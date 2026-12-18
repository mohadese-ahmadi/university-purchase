-- MySQL 8.4. Run once in an empty application database.
-- DDL commits implicitly. Do not retry blindly after an error.
SET NAMES utf8mb4;

CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user','admin') NOT NULL DEFAULT 'user',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE university_units (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(32) NOT NULL UNIQUE,
    title VARCHAR(150) NOT NULL,
    detail_table_name VARCHAR(64) NOT NULL UNIQUE,
    schema_status ENUM('pending','ready','failed') NOT NULL DEFAULT 'pending',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE field_definitions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    university_unit_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(64) NOT NULL,
    label VARCHAR(150) NOT NULL,
    column_name VARCHAR(64) NOT NULL,
    field_type ENUM('text','number','date','textarea') NOT NULL,
    is_required BOOLEAN NOT NULL DEFAULT FALSE,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT FALSE,
    validation_rules JSON NOT NULL,
    schema_status ENUM('pending','ready','failed') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE (university_unit_id, name),
    UNIQUE (university_unit_id, column_name),
    INDEX idx_form (university_unit_id, is_active, schema_status, sort_order, id),
    FOREIGN KEY (university_unit_id) REFERENCES university_units(id),
    CHECK (JSON_TYPE(validation_rules) = 'OBJECT')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE purchase_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    university_unit_id BIGINT UNSIGNED NOT NULL,
    item_title VARCHAR(200) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    approximate_unit_price BIGINT UNSIGNED NOT NULL COMMENT 'Whole tomans per item',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (id, university_unit_id),
    INDEX idx_unit_requests (university_unit_id, created_at),
    FOREIGN KEY (university_unit_id) REFERENCES university_units(id),
    CHECK (quantity > 0),
    CHECK (approximate_unit_price > 0),
    CHECK (CHAR_LENGTH(TRIM(item_title)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dynamic columns stay nullable so inactive fields do not block later submissions.
-- PHP validates required answers against the current active definitions.
CREATE TABLE unit_details_eng (
    request_id BIGINT UNSIGNED PRIMARY KEY,
    university_unit_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
    department_name VARCHAR(150) NULL,
    project_title VARCHAR(255) NULL,
    approval_date DATE NULL,
    CHECK (university_unit_id = 1),
    FOREIGN KEY (request_id, university_unit_id)
        REFERENCES purchase_requests(id, university_unit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE unit_details_lit (
    request_id BIGINT UNSIGNED PRIMARY KEY,
    university_unit_id BIGINT UNSIGNED NOT NULL DEFAULT 2,
    meeting_number INT UNSIGNED NULL,
    meeting_date DATE NULL,
    description TEXT NULL,
    CHECK (university_unit_id = 2),
    FOREIGN KEY (request_id, university_unit_id)
        REFERENCES purchase_requests(id, university_unit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
