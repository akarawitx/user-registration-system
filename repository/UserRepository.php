<?php
// repository/UserRepository.php
// จัดการข้อมูลผู้ใช้กับฐานข้อมูล

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

class UserRepository {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    // ดึงข้อมูลผู้ใช้ทั้งหมด + pagination
    public function findAll(int $page = 1, string $search = ''): array {
        $offset = ($page - 1) * RECORDS_PER_PAGE;
        $params = [];
        $where  = '';

        if (!empty($search)) {
            $where = "WHERE (u.first_name LIKE :search
                         OR u.last_name  LIKE :search
                         OR u.email      LIKE :search
                         OR u.phone      LIKE :search)";
            $params['search'] = '%' . $search . '%';
        }

        $sql = "SELECT u.*,
                       p.name_th  AS province_name,
                       d.name_th  AS district_name,
                       s.name_th  AS subdistrict_name
                FROM   users u
                LEFT JOIN provinces    p ON u.province_id    = p.id
                LEFT JOIN districts    d ON u.district_id    = d.id
                LEFT JOIN subdistricts s ON u.subdistrict_id = s.id
                $where
                ORDER BY u.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        $stmt->bindValue(':limit',  RECORDS_PER_PAGE, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,          PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    // นับจำนวนทั้งหมดสำหรับ pagination
    public function countAll(string $search = ''): int {
        $params = [];
        $where  = '';

        if (!empty($search)) {
            $where = "WHERE (first_name LIKE :search
                         OR last_name  LIKE :search
                         OR email      LIKE :search
                         OR phone      LIKE :search)";
            $params['search'] = '%' . $search . '%';
        }

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users $where");
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    // ดึงผู้ใช้รายเดียว
    public function findById(int $id): ?array {
        $stmt = $this->db->prepare(
            "SELECT u.*,
                    p.name_th  AS province_name,
                    d.name_th  AS district_name,
                    s.name_th  AS subdistrict_name
             FROM   users u
             LEFT JOIN provinces    p ON u.province_id    = p.id
             LEFT JOIN districts    d ON u.district_id    = d.id
             LEFT JOIN subdistricts s ON u.subdistrict_id = s.id
             WHERE u.id = :id"
        );
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    // ตรวจสอบอีเมลซ้ำ
    public function emailExists(string $email, int $excludeId = 0): bool {
        $sql = "SELECT COUNT(*) FROM users WHERE email = :email AND id != :excludeId";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email, 'excludeId' => $excludeId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    // สร้างผู้ใช้ใหม่
    public function create(array $data): int {
        $sql = "INSERT INTO users
                    (first_name, last_name, email, phone, address,
                     province_id, district_id, subdistrict_id, zipcode, created_at)
                VALUES
                    (:first_name, :last_name, :email, :phone, :address,
                     :province_id, :district_id, :subdistrict_id, :zipcode, NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($data);
        return (int)$this->db->lastInsertId();
    }

    // อัปเดตผู้ใช้
    public function update(int $id, array $data): bool {
        $sql = "UPDATE users SET
                    first_name     = :first_name,
                    last_name      = :last_name,
                    email          = :email,
                    phone          = :phone,
                    address        = :address,
                    province_id    = :province_id,
                    district_id    = :district_id,
                    subdistrict_id = :subdistrict_id,
                    zipcode        = :zipcode,
                    updated_at     = NOW()
                WHERE id = :id";
        $data['id'] = $id;
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    // ลบผู้ใช้
    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
