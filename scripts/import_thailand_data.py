#!/usr/bin/env python3
# scripts/import_thailand_data.py
# ============================================================
# สคริปต์แปลงข้อมูลที่อยู่ไทย (JSON) → MySQL
# ============================================================
# วิธีใช้งาน:
#   1. pip install mysql-connector-python requests
#   2. ดาวน์โหลด dataset ก่อน (รันก็ได้หรือดาวน์โหลดเอง)
#   3. python import_thailand_data.py
# ============================================================

import json
import os
import sys
import urllib.request
import mysql.connector
from mysql.connector import Error

# ─── ตั้งค่าฐานข้อมูล ────────────────────────────────────────
DB_CONFIG = {
    "host":     "localhost",
    "port":     3306,
    "user":     "root",
    "password": "",          # ค่าเริ่มต้น XAMPP ไม่มีรหัสผ่าน
    "database": "user_registration",
    "charset":  "utf8mb4",
}

# ─── URL ของ Dataset (จาก github.com/earthchie/jquery.Thailand.js) ──
DATASET_URL = (
    "https://raw.githubusercontent.com/earthchie/"
    "jquery.Thailand.js/master/jquery.Thailand.js/database/raw_database/raw_db.json"
)
LOCAL_JSON = os.path.join(os.path.dirname(__file__), "raw_db.json")


# ─── SQL สร้างตาราง ─────────────────────────────────────────────

SQL_CREATE_DB = "CREATE DATABASE IF NOT EXISTS `user_registration` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

SQL_TABLES = """
CREATE TABLE IF NOT EXISTS `provinces` (
    `id`      INT          NOT NULL AUTO_INCREMENT,
    `name_th` VARCHAR(150) NOT NULL,
    `name_en` VARCHAR(150) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_name_th` (`name_th`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `districts` (
    `id`          INT          NOT NULL AUTO_INCREMENT,
    `province_id` INT          NOT NULL,
    `name_th`     VARCHAR(150) NOT NULL,
    `name_en`     VARCHAR(150) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_province_id` (`province_id`),
    CONSTRAINT `fk_district_province`
        FOREIGN KEY (`province_id`) REFERENCES `provinces`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `subdistricts` (
    `id`          INT          NOT NULL AUTO_INCREMENT,
    `district_id` INT          NOT NULL,
    `name_th`     VARCHAR(150) NOT NULL,
    `name_en`     VARCHAR(150) NOT NULL,
    `zipcode`     CHAR(5)      NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_district_id` (`district_id`),
    KEY `idx_zipcode`     (`zipcode`),
    CONSTRAINT `fk_subdistrict_district`
        FOREIGN KEY (`district_id`) REFERENCES `districts`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
    `id`             INT          NOT NULL AUTO_INCREMENT,
    `first_name`     VARCHAR(100) NOT NULL,
    `last_name`      VARCHAR(100) NOT NULL,
    `email`          VARCHAR(255) NOT NULL,
    `phone`          VARCHAR(20)  NOT NULL,
    `address`        VARCHAR(255) NOT NULL,
    `province_id`    INT          NOT NULL,
    `district_id`    INT          NOT NULL,
    `subdistrict_id` INT          NOT NULL,
    `zipcode`        CHAR(5)      NOT NULL,
    `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME                 DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_email` (`email`),
    KEY `idx_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
"""


def download_dataset() -> None:
    """ดาวน์โหลด raw_db.json จาก GitHub ถ้ายังไม่มีในเครื่อง"""
    if os.path.exists(LOCAL_JSON):
        print(f"[✓] พบไฟล์ {LOCAL_JSON} แล้ว — ข้ามการดาวน์โหลด")
        return

    print(f"[→] กำลังดาวน์โหลด dataset จาก GitHub …")
    try:
        urllib.request.urlretrieve(DATASET_URL, LOCAL_JSON)
        print(f"[✓] ดาวน์โหลดสำเร็จ → {LOCAL_JSON}")
    except Exception as e:
        print(f"[✗] ดาวน์โหลดไม่สำเร็จ: {e}")
        print("    กรุณาดาวน์โหลดไฟล์ raw_db.json เองจาก:")
        print(f"    {DATASET_URL}")
        print("    แล้วนำมาวางในโฟลเดอร์ scripts/")
        sys.exit(1)


def load_json() -> list:
    """โหลดข้อมูล JSON"""
    print(f"[→] กำลังโหลด {LOCAL_JSON} …")
    with open(LOCAL_JSON, encoding="utf-8") as f:
        data = json.load(f)
    print(f"[✓] โหลดได้ {len(data):,} รายการ")
    return data


def get_connection(with_db: bool = True):
    cfg = DB_CONFIG.copy()
    if not with_db:
        cfg.pop("database", None)
    return mysql.connector.connect(**cfg)


def setup_database() -> None:
    """สร้างฐานข้อมูลและตารางทั้งหมด"""
    print("[→] กำลังสร้างฐานข้อมูลและตาราง …")
    conn = get_connection(with_db=False)
    cur  = conn.cursor()
    cur.execute(SQL_CREATE_DB)
    cur.execute(f"USE `{DB_CONFIG['database']}`")

    for statement in SQL_TABLES.strip().split(";"):
        s = statement.strip()
        if s:
            cur.execute(s)

    conn.commit()
    cur.close()
    conn.close()
    print("[✓] สร้างตารางสำเร็จ")


def import_data(records: list) -> None:
    """Import จังหวัด / อำเภอ / ตำบล เข้า MySQL"""
    conn = get_connection()
    cur  = conn.cursor()

    # ล้างข้อมูลเก่า (ลำดับสำคัญ — ต้องลบ child ก่อน parent)
    print("[→] กำลังล้างข้อมูลเก่า …")
    cur.execute("SET FOREIGN_KEY_CHECKS = 0")
    for tbl in ("subdistricts", "districts", "provinces"):
        cur.execute(f"TRUNCATE TABLE `{tbl}`")
    cur.execute("SET FOREIGN_KEY_CHECKS = 1")
    conn.commit()

    # ─── สร้าง lookup maps ──────────────────────────────────────
    province_map:    dict[str, int] = {}   # name_th → id
    district_map:    dict[tuple, int] = {} # (province_id, name_th) → id

    province_rows:    list = []
    district_rows:    list = []
    subdistrict_rows: list = []

    province_id  = 0
    district_id  = 0
    subdistrict_id = 0

    # raw_db.json schema: [{d, a, p, po}] → ตำบล, อำเภอ, จังหวัด, ไปรษณีย์
    # หรือ [{subdistrict, district, province, zipcode}] ขึ้นกับเวอร์ชัน
    # สคริปต์นี้รองรับทั้งสองรูปแบบ

    def get_field(rec: dict, *keys) -> str:
        for k in keys:
            v = rec.get(k, "")
            if v:
                return str(v).strip()
        return ""

    seen_provinces: set = set()
    seen_districts: set = set()

    for rec in records:
        p_th  = get_field(rec, "province", "p")
        d_th  = get_field(rec, "amphoe",   "a")
        s_th  = get_field(rec, "district", "d")
        zipco = get_field(rec, "zipcode",     "po", "zip")
        p_en  = get_field(rec, "province_en", "")
        d_en  = get_field(rec, "district_en", "")
        s_en  = get_field(rec, "subdistrict_en", "")

        if not (p_th and d_th and s_th and zipco):
            continue  # ข้ามรายการที่ข้อมูลไม่ครบ

        # จังหวัด
        if p_th not in seen_provinces:
            province_id += 1
            province_map[p_th] = province_id
            province_rows.append((province_id, p_th, p_en or p_th))
            seen_provinces.add(p_th)

        pid = province_map[p_th]

        # อำเภอ
        d_key = (pid, d_th)
        if d_key not in seen_districts:
            district_id += 1
            district_map[d_key] = district_id
            district_rows.append((district_id, pid, d_th, d_en or d_th))
            seen_districts.add(d_key)

        did = district_map[d_key]

        # ตำบล
        subdistrict_id += 1
        subdistrict_rows.append((subdistrict_id, did, s_th, s_en or s_th, zipco))

    # ─── Batch INSERT ────────────────────────────────────────────
    BATCH = 500

    print(f"[→] Import จังหวัด {len(province_rows):,} รายการ …")
    for i in range(0, len(province_rows), BATCH):
        cur.executemany(
            "INSERT INTO provinces (id, name_th, name_en) VALUES (%s, %s, %s)",
            province_rows[i:i+BATCH]
        )
    conn.commit()

    print(f"[→] Import อำเภอ {len(district_rows):,} รายการ …")
    for i in range(0, len(district_rows), BATCH):
        cur.executemany(
            "INSERT INTO districts (id, province_id, name_th, name_en) VALUES (%s, %s, %s, %s)",
            district_rows[i:i+BATCH]
        )
    conn.commit()

    print(f"[→] Import ตำบล {len(subdistrict_rows):,} รายการ …")
    for i in range(0, len(subdistrict_rows), BATCH):
        cur.executemany(
            "INSERT INTO subdistricts (id, district_id, name_th, name_en, zipcode) VALUES (%s, %s, %s, %s, %s)",
            subdistrict_rows[i:i+BATCH]
        )
    conn.commit()

    cur.close()
    conn.close()

    print(f"\n{'='*50}")
    print(f"[✓] Import สำเร็จ!")
    print(f"    จังหวัด   : {len(province_rows):>6,} รายการ")
    print(f"    อำเภอ/เขต : {len(district_rows):>6,} รายการ")
    print(f"    ตำบล/แขวง : {len(subdistrict_rows):>6,} รายการ")
    print(f"{'='*50}")


def main():
    print("=" * 50)
    print("  Thailand Location Data Importer")
    print("  ระบบนำเข้าข้อมูลที่อยู่ไทย → MySQL")
    print("=" * 50)

    try:
        download_dataset()
        records = load_json()
        setup_database()
        import_data(records)
        print("\n[✓] เสร็จสมบูรณ์! พร้อมใช้งานระบบ")
    except Error as e:
        print(f"\n[✗] MySQL Error: {e}")
        print("    ตรวจสอบว่า XAMPP MySQL กำลังทำงานอยู่")
        sys.exit(1)
    except KeyboardInterrupt:
        print("\n[!] ยกเลิกการทำงาน")
        sys.exit(0)


if __name__ == "__main__":
    main()
