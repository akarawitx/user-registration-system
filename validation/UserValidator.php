<?php
// validation/UserValidator.php
// ตรวจสอบความถูกต้องของข้อมูลผู้ใช้

class UserValidator {
    private array $errors = [];

    public function validate(array $data, bool $isUpdate = false): bool {
        $this->errors = [];

        // ชื่อ
        if (empty(trim($data['first_name'] ?? ''))) {
            $this->errors['first_name'] = 'กรุณากรอกชื่อ';
        } elseif (mb_strlen(trim($data['first_name'])) > 100) {
            $this->errors['first_name'] = 'ชื่อต้องไม่เกิน 100 ตัวอักษร';
        }

        // นามสกุล
        if (empty(trim($data['last_name'] ?? ''))) {
            $this->errors['last_name'] = 'กรุณากรอกนามสกุล';
        } elseif (mb_strlen(trim($data['last_name'])) > 100) {
            $this->errors['last_name'] = 'นามสกุลต้องไม่เกิน 100 ตัวอักษร';
        }

        // อีเมล
        if (empty(trim($data['email'] ?? ''))) {
            $this->errors['email'] = 'กรุณากรอกอีเมล';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->errors['email'] = 'รูปแบบอีเมลไม่ถูกต้อง';
        } elseif (mb_strlen($data['email']) > 255) {
            $this->errors['email'] = 'อีเมลต้องไม่เกิน 255 ตัวอักษร';
        }

        // เบอร์โทรศัพท์
        if (empty(trim($data['phone'] ?? ''))) {
            $this->errors['phone'] = 'กรุณากรอกเบอร์โทรศัพท์';
        } elseif (!preg_match('/^0[0-9]{8,9}$/', preg_replace('/[\s\-]/', '', $data['phone']))) {
            $this->errors['phone'] = 'เบอร์โทรศัพท์ไม่ถูกต้อง (ตัวอย่าง: 0812345678)';
        }

        // บ้านเลขที่
        if (empty(trim($data['address'] ?? ''))) {
            $this->errors['address'] = 'กรุณากรอกบ้านเลขที่/ที่อยู่';
        } elseif (mb_strlen(trim($data['address'])) > 255) {
            $this->errors['address'] = 'ที่อยู่ต้องไม่เกิน 255 ตัวอักษร';
        }

        // จังหวัด
        if (empty($data['province_id'] ?? '')) {
            $this->errors['province_id'] = 'กรุณาเลือกจังหวัด';
        } elseif (!is_numeric($data['province_id'])) {
            $this->errors['province_id'] = 'ข้อมูลจังหวัดไม่ถูกต้อง';
        }

        // อำเภอ
        if (empty($data['district_id'] ?? '')) {
            $this->errors['district_id'] = 'กรุณาเลือกอำเภอ/เขต';
        } elseif (!is_numeric($data['district_id'])) {
            $this->errors['district_id'] = 'ข้อมูลอำเภอไม่ถูกต้อง';
        }

        // ตำบล
        if (empty($data['subdistrict_id'] ?? '')) {
            $this->errors['subdistrict_id'] = 'กรุณาเลือกตำบล/แขวง';
        } elseif (!is_numeric($data['subdistrict_id'])) {
            $this->errors['subdistrict_id'] = 'ข้อมูลตำบลไม่ถูกต้อง';
        }

        // รหัสไปรษณีย์
        if (empty(trim($data['zipcode'] ?? ''))) {
            $this->errors['zipcode'] = 'กรุณากรอกรหัสไปรษณีย์';
        } elseif (!preg_match('/^[0-9]{5}$/', $data['zipcode'])) {
            $this->errors['zipcode'] = 'รหัสไปรษณีย์ต้องเป็นตัวเลข 5 หลัก';
        }

        return empty($this->errors);
    }

    public function getErrors(): array {
        return $this->errors;
    }

    public function sanitize(array $data): array {
        return [
            'first_name'     => htmlspecialchars(trim($data['first_name'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'last_name'      => htmlspecialchars(trim($data['last_name'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'email'          => strtolower(trim($data['email'] ?? '')),
            'phone'          => preg_replace('/[\s\-]/', '', trim($data['phone'] ?? '')),
            'address'        => htmlspecialchars(trim($data['address'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'province_id'    => (int)($data['province_id'] ?? 0),
            'district_id'    => (int)($data['district_id'] ?? 0),
            'subdistrict_id' => (int)($data['subdistrict_id'] ?? 0),
            'zipcode'        => trim($data['zipcode'] ?? ''),
        ];
    }
}
