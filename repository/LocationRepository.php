<?php
// repository/LocationRepository.php
// จัดการข้อมูล จังหวัด / อำเภอ / ตำบล

require_once __DIR__ . '/../config/database.php';

class LocationRepository {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    // ดึงจังหวัดทั้งหมด
    public function getAllProvinces(): array {
        $stmt = $this->db->query(
            "SELECT id, name_th, name_en FROM provinces ORDER BY name_th"
        );
        return $stmt->fetchAll();
    }

    // ดึงอำเภอตามจังหวัด
    public function getDistrictsByProvince(int $provinceId): array {
        $stmt = $this->db->prepare(
            "SELECT id, name_th, name_en
             FROM   districts
             WHERE  province_id = :province_id
             ORDER BY name_th"
        );
        $stmt->execute(['province_id' => $provinceId]);
        return $stmt->fetchAll();
    }

    // ดึงตำบลตามอำเภอ พร้อม zipcode
    public function getSubdistrictsByDistrict(int $districtId): array {
        $stmt = $this->db->prepare(
            "SELECT id, name_th, name_en, zipcode
             FROM   subdistricts
             WHERE  district_id = :district_id
             ORDER BY name_th"
        );
        $stmt->execute(['district_id' => $districtId]);
        return $stmt->fetchAll();
    }

    // ดึง zipcode จาก subdistrict_id
    public function getZipcodeBySubdistrict(int $subdistrictId): ?string {
        $stmt = $this->db->prepare(
            "SELECT zipcode FROM subdistricts WHERE id = :id"
        );
        $stmt->execute(['id' => $subdistrictId]);
        $result = $stmt->fetchColumn();
        return $result ?: null;
    }
}
