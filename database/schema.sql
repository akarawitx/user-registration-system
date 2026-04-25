-- ============================================================
-- database/schema.sql
-- สคริปต์สร้างฐานข้อมูลและโครงสร้างตาราง
-- ใช้สำหรับ import ใน phpMyAdmin หรือ MySQL CLI
-- ============================================================

-- สร้างฐานข้อมูล (ทำคอมเม้นเมื่อเอาขึ้น awardspace)
CREATE DATABASE IF NOT EXISTS `user_registration`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `user_registration`;

-- ─── ตารางจังหวัด ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `provinces` (
    `id`      INT          NOT NULL AUTO_INCREMENT,
    `name_th` VARCHAR(150) NOT NULL COMMENT 'ชื่อจังหวัด (ภาษาไทย)',
    `name_en` VARCHAR(150) NOT NULL COMMENT 'ชื่อจังหวัด (ภาษาอังกฤษ)',
    PRIMARY KEY (`id`),
    KEY `idx_name_th` (`name_th`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ตารางจังหวัด';

-- ─── ตารางอำเภอ/เขต ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `districts` (
    `id`          INT          NOT NULL AUTO_INCREMENT,
    `province_id` INT          NOT NULL COMMENT 'รหัสจังหวัด',
    `name_th`     VARCHAR(150) NOT NULL COMMENT 'ชื่ออำเภอ/เขต (ภาษาไทย)',
    `name_en`     VARCHAR(150) NOT NULL COMMENT 'ชื่ออำเภอ/เขต (ภาษาอังกฤษ)',
    PRIMARY KEY (`id`),
    KEY `idx_province_id` (`province_id`),
    CONSTRAINT `fk_district_province`
        FOREIGN KEY (`province_id`)
        REFERENCES `provinces`(`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ตารางอำเภอ/เขต';

-- ─── ตารางตำบล/แขวง ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `subdistricts` (
    `id`          INT          NOT NULL AUTO_INCREMENT,
    `district_id` INT          NOT NULL COMMENT 'รหัสอำเภอ',
    `name_th`     VARCHAR(150) NOT NULL COMMENT 'ชื่อตำบล/แขวง (ภาษาไทย)',
    `name_en`     VARCHAR(150) NOT NULL COMMENT 'ชื่อตำบล/แขวง (ภาษาอังกฤษ)',
    `zipcode`     CHAR(5)      NOT NULL COMMENT 'รหัสไปรษณีย์',
    PRIMARY KEY (`id`),
    KEY `idx_district_id` (`district_id`),
    KEY `idx_zipcode`     (`zipcode`),
    CONSTRAINT `fk_subdistrict_district`
        FOREIGN KEY (`district_id`)
        REFERENCES `districts`(`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ตารางตำบล/แขวง พร้อมรหัสไปรษณีย์';

-- ─── ตารางผู้ใช้งาน ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `users` (
    `id`             INT          NOT NULL AUTO_INCREMENT,
    `first_name`     VARCHAR(100) NOT NULL COMMENT 'ชื่อ',
    `last_name`      VARCHAR(100) NOT NULL COMMENT 'นามสกุล',
    `email`          VARCHAR(255) NOT NULL COMMENT 'อีเมล (unique)',
    `phone`          VARCHAR(20)  NOT NULL COMMENT 'เบอร์โทรศัพท์',
    `address`        VARCHAR(255) NOT NULL COMMENT 'บ้านเลขที่/ที่อยู่',
    `province_id`    INT          NOT NULL COMMENT 'รหัสจังหวัด',
    `district_id`    INT          NOT NULL COMMENT 'รหัสอำเภอ',
    `subdistrict_id` INT          NOT NULL COMMENT 'รหัสตำบล',
    `zipcode`        CHAR(5)      NOT NULL COMMENT 'รหัสไปรษณีย์',
    `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME              DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_email` (`email`),
    KEY `idx_phone`      (`phone`),
    KEY `idx_province`   (`province_id`),
    KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ตารางผู้ใช้งาน';
