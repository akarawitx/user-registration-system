<?php
// api/locations.php
// API สำหรับ Dependent Dropdown (จังหวัด → อำเภอ → ตำบล → zipcode)

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../repository/LocationRepository.php';

$repo   = new LocationRepository();
$action = $_GET['action'] ?? '';

try {
    switch ($action) {

        case 'provinces':
            $data = $repo->getAllProvinces();
            echo json_encode(['success' => true, 'data' => $data]);
            break;

        case 'districts':
            $provinceId = (int)($_GET['province_id'] ?? 0);
            if (!$provinceId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'กรุณาระบุ province_id']);
                break;
            }
            $data = $repo->getDistrictsByProvince($provinceId);
            echo json_encode(['success' => true, 'data' => $data]);
            break;

        case 'subdistricts':
            $districtId = (int)($_GET['district_id'] ?? 0);
            if (!$districtId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'กรุณาระบุ district_id']);
                break;
            }
            $data = $repo->getSubdistrictsByDistrict($districtId);
            echo json_encode(['success' => true, 'data' => $data]);
            break;

        case 'zipcode':
            $subdistrictId = (int)($_GET['subdistrict_id'] ?? 0);
            if (!$subdistrictId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'กรุณาระบุ subdistrict_id']);
                break;
            }
            $zipcode = $repo->getZipcodeBySubdistrict($subdistrictId);
            echo json_encode(['success' => true, 'zipcode' => $zipcode]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'action ไม่ถูกต้อง (provinces|districts|subdistricts|zipcode)']);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
