# 📋 ระบบลงทะเบียนผู้ใช้งาน (User Registration System)

ระบบ Fullstack CRUD สำหรับจัดการข้อมูลผู้ใช้งาน พัฒนาด้วย PHP + MySQL + JavaScript  
รองรับ Dependent Dropdown ที่อยู่ไทย (จังหวัด → อำเภอ → ตำบล → รหัสไปรษณีย์) จากข้อมูลจริง

---

## 🗂️ โครงสร้างโปรเจกต์

```
user-registration-system/
│
├── config/
│   ├── database.php        ← ตั้งค่าเชื่อมต่อ MySQL (PDO Singleton)
│   └── app.php             ← ค่าตั้งค่าทั่วไป (APP_NAME, pagination ฯลฯ)
│
├── repository/
│   ├── UserRepository.php      ← CRUD สำหรับตาราง users
│   └── LocationRepository.php  ← ดึงข้อมูล จังหวัด/อำเภอ/ตำบล
│
├── validation/
│   └── UserValidator.php   ← Validate + Sanitize ฝั่ง Server
│
├── api/
│   ├── users.php           ← REST API: GET/POST/PUT/DELETE users
│   └── locations.php       ← API: provinces / districts / subdistricts / zipcode
│
├── assets/
│   ├── css/style.css       ← Design System + UI Stylesheet
│   └── js/app.js           ← Frontend Logic (Dropdown, CRUD, Pagination)
│
├── database/
│   └── schema.sql          ← สคริปต์ SQL สร้างตาราง
│
├── scripts/
│   └── import_thailand_data.py  ← Python script: JSON → MySQL
│
└── index.php               ← หน้าหลัก (UI ทั้งหมด)
```

---

## ⚡ ขั้นตอนการติดตั้ง

### 1. ติดตั้ง XAMPP

ดาวน์โหลด XAMPP จาก https://www.apachefriends.org  
เปิดใช้ **Apache** และ **MySQL** ใน XAMPP Control Panel

### 2. วางโปรเจกต์

```
C:\xampp\htdocs\user-registration-system\
```

> บน macOS: `/Applications/XAMPP/htdocs/user-registration-system/`

### 3. ดาวน์โหลด Dataset ที่อยู่ไทย

#### วิธีที่ 1: ใช้ Python Script (แนะนำ — ดาวน์โหลดและ import อัตโนมัติ)

> **หมายเหตุ:** ไฟล์ `scripts/raw_db.json` ไม่ได้อยู่ใน repository
> เพราะมีขนาดใหญ่ กรุณารัน `python scripts/import_thailand_data.py`
> เพื่อดาวน์โหลดและ import ข้อมูลอัตโนมัติ

```bash
# ติดตั้ง dependencies
pip install mysql-connector-python requests

# รันสคริปต์ (จะดาวน์โหลด raw_db.json จาก GitHub อัตโนมัติ)
cd scripts
python import_thailand_data.py
```

#### วิธีที่ 2: ดาวน์โหลดด้วยตนเอง

1. ไปที่ GitHub: https://github.com/earthchie/jquery.Thailand.js
2. ดาวน์โหลดไฟล์:  
   `jquery.Thailand.js/database/raw_database/raw_db.json`
3. วางไฟล์ไว้ที่ `scripts/raw_db.json`
4. รัน: `python scripts/import_thailand_data.py`

#### วิธีที่ 3: Import SQL โดยตรง (ถ้ามีไฟล์ SQL สำเร็จรูป)

บาง repository มี `.sql` สำเร็จรูปให้ดาวน์โหลด เช่น:  
https://github.com/kongvut/thai-province-data

```bash
# Import ผ่าน MySQL CLI
mysql -u root -p user_registration < thai_provinces.sql
```

### 4. สร้างฐานข้อมูล (ถ้ายังไม่ได้ทำ)

#### วิธี A: Python Script (ทำให้อัตโนมัติ)
สคริปต์ `import_thailand_data.py` จะสร้าง DB และตารางให้เองทั้งหมด

#### วิธี B: phpMyAdmin
1. เปิด http://localhost/phpmyadmin
2. คลิก **New** → ตั้งชื่อ `user_registration` → Collation: `utf8mb4_unicode_ci` → Create
3. เลือก database → แท็บ **SQL** → วางเนื้อหาจาก `database/schema.sql` → Go

#### วิธี C: MySQL CLI
```bash
mysql -u root -p < database/schema.sql
```

### 5. ตั้งค่าการเชื่อมต่อ

แก้ไข `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');           // ใส่รหัสผ่านถ้ามี
define('DB_NAME', 'user_registration');
```

### 6. เปิดใช้งาน

เปิดเบราว์เซอร์ที่:  
```
http://localhost/user-registration-system/
```

---

## 🔌 API Reference

### Users API — `api/users.php`

| Method | URL | คำอธิบาย |
|--------|-----|---------|
| `GET` | `/api/users.php` | ดึงรายการทั้งหมด (pagination) |
| `GET` | `/api/users.php?page=2&search=สมชาย` | ค้นหา + pagination |
| `GET` | `/api/users.php?id=1` | ดึงผู้ใช้รายเดียว |
| `POST` | `/api/users.php` | สร้างผู้ใช้ใหม่ |
| `PUT` | `/api/users.php?id=1` | แก้ไขข้อมูล |
| `DELETE` | `/api/users.php?id=1` | ลบผู้ใช้ |

**ตัวอย่าง Request Body (POST/PUT):**
```json
{
  "first_name": "สมชาย",
  "last_name": "ใจดี",
  "email": "somchai@example.com",
  "phone": "0812345678",
  "address": "123/45 ซอยสุขุมวิท 1",
  "province_id": 1,
  "district_id": 1,
  "subdistrict_id": 1,
  "zipcode": "10200"
}
```

### Location API — `api/locations.php`

| URL | คำอธิบาย |
|-----|---------|
| `?action=provinces` | ดึงจังหวัดทั้งหมด |
| `?action=districts&province_id=1` | ดึงอำเภอตามจังหวัด |
| `?action=subdistricts&district_id=1` | ดึงตำบลตามอำเภอ |
| `?action=zipcode&subdistrict_id=1` | ดึงรหัสไปรษณีย์ |

---

## ✅ ฟีเจอร์ทั้งหมด

- [x] **CRUD ครบถ้วน** — Create / Read / Update / Delete
- [x] **Dependent Dropdown** — จังหวัด → อำเภอ → ตำบล → รหัสไปรษณีย์ (อัตโนมัติ)
- [x] **ข้อมูลจริงของไทย** — จาก jquery.Thailand.js dataset (77 จังหวัด)
- [x] **Validation ทั้งสองฝั่ง** — Client (JS) + Server (PHP)
- [x] **Pagination** — แบ่งหน้าพร้อมค้นหา
- [x] **REST API** — JSON response พร้อม HTTP status code ที่เหมาะสม
- [x] **UI มินิมอล** — ออกแบบเรียบร้อย ใช้งานง่าย
- [x] **Toast Notification** — แจ้งเตือนผลการดำเนินการ
- [x] **Modal Dialog** — เพิ่ม/แก้ไขผู้ใช้โดยไม่ออกจากหน้า
- [x] **รองรับ Mobile** — Responsive Design
- [x] **Python Import Script** — นำเข้าข้อมูลที่อยู่อัตโนมัติ

---

## 🛠️ เทคโนโลยีที่ใช้

| ฝั่ง | เทคโนโลยี |
|------|---------|
| Frontend | HTML5, CSS3, Vanilla JavaScript (ES6+) |
| Backend | PHP 8.x (PDO, OOP) |
| Database | MySQL 8.x (InnoDB, utf8mb4) |
| Server | Apache (XAMPP) |
| Dataset | jquery.Thailand.js (earthchie) |
| Script | Python 3.x + mysql-connector-python |

---

## 📌 หมายเหตุ

- รหัสไปรษณีย์จะเติมอัตโนมัติเมื่อเลือกตำบล
- อีเมลต้อง unique ในระบบ (ตรวจสอบทั้งฝั่ง server)
- ข้อมูล location ไม่ได้ hardcode แต่ดึงจากฐานข้อมูลจริง
- ปิด `display_errors` ใน `config/app.php` ก่อน deploy จริง

---

## 🔒 Security ที่ใช้

- **PDO Prepared Statements** — ป้องกัน SQL Injection
- **htmlspecialchars** — ป้องกัน XSS
- **Server-side Validation** — ตรวจสอบทุก input
- **Input Sanitization** — ล้างข้อมูลก่อนบันทึก
