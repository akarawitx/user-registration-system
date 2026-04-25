<?php
// index.php
// หน้าหลักของระบบ User Registration

require_once __DIR__ . '/config/app.php';
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= APP_NAME ?></title>

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&family=IBM+Plex+Sans+Thai:wght@300;400;500;600&display=swap" rel="stylesheet">

  <!-- App CSS -->
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- ─── Toast Container ─────────────────────────────────────── -->
<div class="toast-container" id="toastContainer"></div>

<!-- ─── App Layout ──────────────────────────────────────────── -->
<div class="app-wrapper">

  <!-- ═══ SIDEBAR ══════════════════════════════════════════════ -->
  <aside class="sidebar">
    <div class="sidebar-brand">
      <div class="brand-icon">👤</div>
      <h1>ระบบลงทะเบียน<br>ผู้ใช้งาน</h1>
      <p>User Registration v1.0</p>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-label">เมนูหลัก</div>
      <a class="nav-item active" href="index.php">
        <span class="nav-icon">📋</span> รายการผู้ใช้งาน
      </a>
      <button class="nav-item" onclick="App.openCreate()">
        <span class="nav-icon">➕</span> เพิ่มผู้ใช้ใหม่
      </button>
      <div class="nav-label" style="margin-top:24px">ระบบ</div>
      <a class="nav-item" href="api/users.php" target="_blank">
        <span class="nav-icon">🔌</span> Users API
      </a>
      <a class="nav-item" href="api/locations.php?action=provinces" target="_blank">
        <span class="nav-icon">🗺️</span> Location API
      </a>
    </nav>
    <div style="padding:16px 24px;border-top:1px solid rgba(255,255,255,.08)">
      <p style="font-size:11px;color:rgba(255,255,255,.3);line-height:1.6">
        PHP + MySQL + XAMPP<br>
        © 2025 User Registration System
      </p>
    </div>
  </aside>

  <!-- ═══ MAIN CONTENT ══════════════════════════════════════════ -->
  <main class="main-content">

    <!-- Topbar -->
    <div class="topbar">
      <div>
        <button id="menuBtn" class="btn btn-outline btn-icon" style="display:none;margin-right:12px">☰</button>
        <div class="page-title">รายการผู้ใช้งาน</div>
        <div class="page-subtitle">จัดการข้อมูลผู้ใช้งานทั้งหมดในระบบ</div>
      </div>
      <div class="topbar-right">
        <span id="totalCount" style="font-size:13px;color:var(--color-muted)"></span>
        <button class="btn btn-primary" onclick="App.openCreate()">
          ➕ เพิ่มผู้ใช้ใหม่
        </button>
      </div>
    </div>

    <!-- Content -->
    <div class="content-area">

      <!-- Stats -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon blue">👥</div>
          <div>
            <div class="stat-value" id="statTotal">—</div>
            <div class="stat-label">ผู้ใช้งานทั้งหมด</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green">✅</div>
          <div>
            <div class="stat-value" style="font-size:18px">CRUD Ready</div>
            <div class="stat-label">ระบบพร้อมใช้งาน</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon orange">🗺️</div>
          <div>
            <div class="stat-value" style="font-size:18px">77 จังหวัด</div>
            <div class="stat-label">ข้อมูลที่อยู่ไทยครบถ้วน</div>
          </div>
        </div>
      </div>

      <!-- Table Card -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">📋 รายการผู้ใช้งาน</div>
          <div class="search-bar">
            <div class="search-input-wrapper">
              <span class="search-icon">🔍</span>
              <input type="text" id="searchInput" class="form-control"
                     placeholder="ค้นหาชื่อ, อีเมล, เบอร์โทร…"
                     style="width:260px">
            </div>
          </div>
        </div>

        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th style="width:48px">#</th>
                <th>ชื่อ-นามสกุล</th>
                <th>อีเมล</th>
                <th>เบอร์โทร</th>
                <th>ที่อยู่</th>
                <th>ตำบล / จังหวัด</th>
                <th>ไปรษณีย์</th>
                <th style="width:100px">จัดการ</th>
              </tr>
            </thead>
            <tbody id="userTableBody">
              <tr>
                <td colspan="8" style="padding:40px;text-align:center;color:#94A3B8">
                  ⏳ กำลังโหลดข้อมูล…
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div id="pagination" class="pagination"></div>
      </div>

    </div><!-- /content-area -->
  </main>
</div><!-- /app-wrapper -->


<!-- ════════════════════════════════════════════════════════════
     MODAL: เพิ่ม / แก้ไขผู้ใช้
════════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="userModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="modalTitle">เพิ่มผู้ใช้งานใหม่</div>
      <button class="modal-close" onclick="App.closeModal()">✕</button>
    </div>

    <form id="userForm" novalidate>
      <div class="modal-body">

        <!-- ─── ข้อมูลส่วนตัว ─── -->
        <div class="form-grid" style="margin-bottom:20px">
          <div class="section-divider">ข้อมูลส่วนตัว</div>

          <!-- ชื่อ -->
          <div class="form-group">
            <label class="form-label">ชื่อ <span class="required">*</span></label>
            <input type="text" name="first_name" class="form-control" placeholder="ชื่อจริง" maxlength="100">
            <span class="form-error"></span>
          </div>

          <!-- นามสกุล -->
          <div class="form-group">
            <label class="form-label">นามสกุล <span class="required">*</span></label>
            <input type="text" name="last_name" class="form-control" placeholder="นามสกุล" maxlength="100">
            <span class="form-error"></span>
          </div>

          <!-- อีเมล -->
          <div class="form-group">
            <label class="form-label">อีเมล <span class="required">*</span></label>
            <input type="email" name="email" class="form-control" placeholder="example@email.com" maxlength="255">
            <span class="form-error"></span>
          </div>

          <!-- เบอร์โทร -->
          <div class="form-group">
            <label class="form-label">เบอร์โทรศัพท์ <span class="required">*</span></label>
            <input type="tel" name="phone" class="form-control" placeholder="0812345678" maxlength="15">
            <span class="form-hint">ตัวอย่าง: 0812345678</span>
            <span class="form-error"></span>
          </div>
        </div>

        <!-- ─── ที่อยู่ ─── -->
        <div class="form-grid cols-1" style="margin-bottom:20px">
          <div class="section-divider">ที่อยู่</div>
        </div>

        <div class="form-grid" style="margin-bottom:20px">
          <!-- บ้านเลขที่ / ที่อยู่ -->
          <div class="form-group col-span-2">
            <label class="form-label">บ้านเลขที่ / ที่อยู่ <span class="required">*</span></label>
            <input type="text" name="address" class="form-control"
                   placeholder="บ้านเลขที่, ซอย, ถนน" maxlength="255">
            <span class="form-error"></span>
          </div>

          <!-- จังหวัด -->
          <div class="form-group">
            <label class="form-label">จังหวัด <span class="required">*</span></label>
            <select name="province_id" class="form-control">
              <option value="">⏳ กำลังโหลด…</option>
            </select>
            <span class="form-error"></span>
          </div>

          <!-- อำเภอ -->
          <div class="form-group">
            <label class="form-label">อำเภอ / เขต <span class="required">*</span></label>
            <select name="district_id" class="form-control" disabled>
              <option value="">— เลือกจังหวัดก่อน —</option>
            </select>
            <span class="form-error"></span>
          </div>

          <!-- ตำบล -->
          <div class="form-group">
            <label class="form-label">ตำบล / แขวง <span class="required">*</span></label>
            <select name="subdistrict_id" class="form-control" disabled>
              <option value="">— เลือกอำเภอก่อน —</option>
            </select>
            <span class="form-error"></span>
          </div>

          <!-- รหัสไปรษณีย์ -->
          <div class="form-group">
            <label class="form-label">รหัสไปรษณีย์ <span class="required">*</span></label>
            <input type="text" name="zipcode" class="form-control"
                   placeholder="กรอกอัตโนมัติ" maxlength="5" pattern="\d{5}">
            <span class="form-hint">เติมอัตโนมัติเมื่อเลือกตำบล</span>
            <span class="form-error"></span>
          </div>
        </div>

      </div><!-- /modal-body -->

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="App.closeModal()">ยกเลิก</button>
        <button type="submit" class="btn btn-primary" id="submitBtn">💾 บันทึก</button>
      </div>
    </form>
  </div>
</div>


<!-- ════════════════════════════════════════════════════════════
     MODAL: ยืนยันการลบ
════════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="confirmModal">
  <div class="modal" style="max-width:420px">
    <div class="modal-header">
      <div class="modal-title">⚠️ ยืนยันการลบ</div>
      <button class="modal-close" onclick="App.closeConfirm()">✕</button>
    </div>
    <div class="modal-body">
      <p id="confirmMsg" style="color:var(--color-text);font-size:15px;line-height:1.6"></p>
      <p style="margin-top:8px;font-size:13px;color:var(--color-danger)">
        ⚠️ การดำเนินการนี้ไม่สามารถเรียกคืนได้
      </p>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="App.closeConfirm()">ยกเลิก</button>
      <button class="btn btn-danger" id="confirmDeleteBtn">🗑️ ยืนยันลบ</button>
    </div>
  </div>
</div>


<!-- ─── Scripts ──────────────────────────────────────────── -->
<script src="assets/js/app.js"></script>
</body>
</html>
