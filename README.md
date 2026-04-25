# 📋 ระบบลงทะเบียนผู้ใช้งาน (User Registration System)

ระบบ Fullstack CRUD สำหรับจัดการข้อมูลผู้ใช้งาน พัฒนาด้วย PHP + MySQL + JavaScript  
รองรับ Dependent Dropdown ที่อยู่ไทย (จังหวัด → อำเภอ → ตำบล → รหัสไปรษณีย์) จากข้อมูลจริง

🌐 **Live Demo:** http://akarawit-reg-crud.atwebpages.com/

---

## 🗂️ โครงสร้างโปรเจกต์

```
user-registration-system/
│
├── .env                    ← ค่า config ตามสภาพแวดล้อม (ไม่ commit)
├── .env.example            ← Template สำหรับสร้าง .env
│
├── config/
│   ├── database.php        ← ตั้งค่าเชื่อมต่อ MySQL (PDO Singleton + .env)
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

## ⚡ ขั้นตอนการติดตั้ง (Local — XAMPP)

### 1. ติดตั้ง XAMPP

ดาวน์โหลด XAMPP จาก https://www.apachefriends.org  
เปิดใช้ **Apache** และ **MySQL** ใน XAMPP Control Panel

### 2. วางโปรเจกต์

```
C:\xampp\htdocs\user-registration-system\
```

> บน macOS: `/Applications/XAMPP/htdocs/user-registration-system/`

### 3. ตั้งค่า Environment

คัดลอก `.env.example` แล้วเปลี่ยนชื่อเป็น `.env`:

```bash
cp .env.example .env
```

แก้ไขค่าใน `.env` สำหรับ Local:

```env
APP_ENV=local
APP_URL=http://localhost/user-registration-system
DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=user_registration
```

### 4. ดาวน์โหลด Dataset ที่อยู่ไทย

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
2. ดาวน์โหลดไฟล์: `jquery.Thailand.js/database/raw_database/raw_db.json`
3. วางไฟล์ไว้ที่ `scripts/raw_db.json`
4. รัน: `python scripts/import_thailand_data.py`

#### วิธีที่ 3: Import SQL โดยตรง

```bash
mysql -u root -p user_registration < thai_provinces.sql
```

### 5. สร้างฐานข้อมูล (ถ้า Python Script ไม่ได้ทำให้)

#### วิธี A: phpMyAdmin
1. เปิด http://localhost/phpmyadmin
2. คลิก **New** → ตั้งชื่อ `user_registration` → Collation: `utf8mb4_unicode_ci` → Create
3. เลือก database → แท็บ **SQL** → วางเนื้อหาจาก `database/schema.sql` → Go

#### วิธี B: MySQL CLI
```bash
mysql -u root -p < database/schema.sql
```

### 6. เปิดใช้งาน

```
http://localhost/user-registration-system/
```

---

## 🚀 การ Deploy บน AwardSpace (Free Hosting)

### 1. สมัครและเตรียม AwardSpace

1. สมัครบัญชีฟรีที่ https://www.awardspace.com
2. เข้า Control Panel → **"Domain Manager"** → สร้าง Free Subdomain เช่น `yourname.atwebpages.com`
3. เข้า **"MySQL Database"** → **"Create Database"** → จดค่าเหล่านี้ไว้:
   - Database Host
   - Database Name
   - Database User
   - Database Password

### 2. สร้างตารางใน phpMyAdmin

เข้า Control Panel → **"phpMyAdmin"** → เลือก database → แท็บ **"SQL"**  
วางเนื้อหาจาก `database/schema.sql` (ลบ 2 บรรทัดนี้ออกก่อน เพราะ database มีแล้ว):

```sql
-- ลบสองบรรทัดนี้ออก
CREATE DATABASE IF NOT EXISTS `user_registration` ...;
USE `user_registration`;
```

### 3. Import ข้อมูลที่อยู่ไทย

Export ข้อมูลจาก XAMPP ก่อน โดยเปิด phpMyAdmin Local → เลือก database `user_registration` → แท็บ **"Export"** → เลือก **"Custom"**:

- เลือกเฉพาะ 3 ตาราง: `provinces`, `districts`, `subdistricts`
- ส่วน **Object creation options** → ปิด `Add CREATE TABLE statement`
- ส่วน **Structure/Data** → เลือก `data` อย่างเดียว
- กด **"Go"** → ได้ 3 ไฟล์ `.sql`

นำ 3 ไฟล์ไป Import ใน AwardSpace phpMyAdmin **ตามลำดับนี้เท่านั้น**:

```
1. provinces.sql    ← ก่อนสุด
2. districts.sql    ← สอง
3. subdistricts.sql ← สุดท้าย
```

> ⚠️ ต้อง import ที่ระดับ **Database** (คลิกที่ชื่อ database ทางซ้าย) ไม่ใช่ระดับ Table

### 4. ตั้งค่า .env สำหรับ AwardSpace

สร้างไฟล์ `.env` ใหม่ที่มีค่า AwardSpace:

```env
APP_ENV=production
APP_URL=http://yourname.atwebpages.com
DB_HOST=fdbXXXX.awardspace.net
DB_USER=XXXXXXX_dbname
DB_PASS=รหัสผ่านที่ตั้งไว้
DB_NAME=XXXXXXX_dbname
```

> ดูค่า `DB_HOST` ได้จากหน้า Database Details ใน Control Panel

### 5. Upload ไฟล์

เข้า Control Panel → **"File Manager"** → เข้าโฟลเดอร์ชื่อ domain ของคุณ  
อัปโหลดไฟล์ทั้งหมด **ยกเว้น**:

```
❌ scripts/raw_db.json   (ไฟล์ใหญ่ ไม่จำเป็น)
❌ .git/                 (ไม่ต้องขึ้น server)
❌ .gitignore
❌ README.md
```

โครงสร้างที่ต้องอัปโหลด:

```
www/yourname.atwebpages.com/
├── .env                ← ไฟล์ค่า AwardSpace (สร้างใหม่)
├── index.php
├── api/
├── assets/
├── config/
├── database/
├── repository/
├── scripts/
└── validation/
```

### 6. ทดสอบ

เปิดเบราว์เซอร์ไปที่ subdomain ของคุณ ถ้าขึ้น error ให้แก้ `config/app.php` เปิด error ชั่วคราว:

```php
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

ดู error แก้เสร็จแล้วปิดกลับ (`APP_ENV=production` จะปิดให้อัตโนมัติ)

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
- [x] **Environment Config (.env)** — แยก config Local / Production ไม่ต้องแก้โค้ด
- [x] **Deploy บน AwardSpace** — รองรับ Free Hosting

---

## 🛠️ เทคโนโลยีที่ใช้

| ฝั่ง | เทคโนโลยี |
|------|---------|
| Frontend | HTML5, CSS3, Vanilla JavaScript (ES6+) |
| Backend | PHP 8.x (PDO, OOP) |
| Database | MySQL 8.x (InnoDB, utf8mb4) |
| Server (Local) | Apache (XAMPP) |
| Server (Production) | AwardSpace Free Hosting |
| Dataset | jquery.Thailand.js (earthchie) |
| Script | Python 3.x + mysql-connector-python |

---

## 📌 หมายเหตุ

- รหัสไปรษณีย์จะเติมอัตโนมัติเมื่อเลือกตำบล
- อีเมลต้อง unique ในระบบ (ตรวจสอบทั้งฝั่ง server)
- ข้อมูล location ไม่ได้ hardcode แต่ดึงจากฐานข้อมูลจริง
- ไฟล์ `.env` ห้าม commit ขึ้น Git เด็ดขาด (อยู่ใน `.gitignore` แล้ว)
- `APP_ENV=production` จะปิด `display_errors` อัตโนมัติ

---

## 🔒 Security ที่ใช้

- **PDO Prepared Statements** — ป้องกัน SQL Injection
- **htmlspecialchars** — ป้องกัน XSS
- **Server-side Validation** — ตรวจสอบทุก input
- **Input Sanitization** — ล้างข้อมูลก่อนบันทึก
- **.env file** — แยก credentials ออกจาก codebase