<?php
// api/users.php
// REST API สำหรับจัดการข้อมูลผู้ใช้

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../repository/UserRepository.php';
require_once __DIR__ . '/../validation/UserValidator.php';

$repo      = new UserRepository();
$validator = new UserValidator();
$method    = $_SERVER['REQUEST_METHOD'];
$id        = isset($_GET['id']) ? (int)$_GET['id'] : null;

try {
    switch ($method) {

        // ─── GET ─────────────────────────────────────────────────────────────
        case 'GET':
            if ($id) {
                // ดึงผู้ใช้รายเดียว
                $user = $repo->findById($id);
                if (!$user) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'ไม่พบข้อมูลผู้ใช้']);
                    break;
                }
                echo json_encode(['success' => true, 'data' => $user]);
            } else {
                // ดึงรายการทั้งหมด + pagination
                $page   = max(1, (int)($_GET['page'] ?? 1));
                $search = trim($_GET['search'] ?? '');

                $users  = $repo->findAll($page, $search);
                $total  = $repo->countAll($search);
                $pages  = (int)ceil($total / RECORDS_PER_PAGE);

                echo json_encode([
                    'success' => true,
                    'data'    => $users,
                    'meta'    => [
                        'total'    => $total,
                        'page'     => $page,
                        'pages'    => $pages,
                        'per_page' => RECORDS_PER_PAGE,
                    ],
                ]);
            }
            break;

        // ─── POST (Create) ────────────────────────────────────────────────────
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

            if (!$validator->validate($input)) {
                http_response_code(422);
                echo json_encode([
                    'success' => false,
                    'message' => 'ข้อมูลไม่ถูกต้อง',
                    'errors'  => $validator->getErrors(),
                ]);
                break;
            }

            $data = $validator->sanitize($input);

            if ($repo->emailExists($data['email'])) {
                http_response_code(409);
                echo json_encode([
                    'success' => false,
                    'message' => 'อีเมลนี้ถูกใช้งานแล้ว',
                    'errors'  => ['email' => 'อีเมลนี้มีในระบบแล้ว'],
                ]);
                break;
            }

            $newId = $repo->create($data);
            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'ลงทะเบียนสำเร็จ',
                'data'    => ['id' => $newId],
            ]);
            break;

        // ─── PUT (Update) ─────────────────────────────────────────────────────
        case 'PUT':
            if (!$id) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'กรุณาระบุ ID ผู้ใช้']);
                break;
            }

            $existing = $repo->findById($id);
            if (!$existing) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'ไม่พบข้อมูลผู้ใช้']);
                break;
            }

            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

            if (!$validator->validate($input, true)) {
                http_response_code(422);
                echo json_encode([
                    'success' => false,
                    'message' => 'ข้อมูลไม่ถูกต้อง',
                    'errors'  => $validator->getErrors(),
                ]);
                break;
            }

            $data = $validator->sanitize($input);

            if ($repo->emailExists($data['email'], $id)) {
                http_response_code(409);
                echo json_encode([
                    'success' => false,
                    'message' => 'อีเมลนี้ถูกใช้งานแล้ว',
                    'errors'  => ['email' => 'อีเมลนี้มีในระบบแล้ว'],
                ]);
                break;
            }

            $repo->update($id, $data);
            echo json_encode(['success' => true, 'message' => 'อัปเดตข้อมูลสำเร็จ']);
            break;

        // ─── DELETE ───────────────────────────────────────────────────────────
        case 'DELETE':
            if (!$id) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'กรุณาระบุ ID ผู้ใช้']);
                break;
            }

            if (!$repo->findById($id)) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'ไม่พบข้อมูลผู้ใช้']);
                break;
            }

            $repo->delete($id);
            echo json_encode(['success' => true, 'message' => 'ลบข้อมูลสำเร็จ']);
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดภายในระบบ',
        'error'   => $e->getMessage(), // ปิดใน Production
    ]);
}
