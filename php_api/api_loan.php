<?php
// =====================================================
//  api_loan.php  -  ระบบยืม / คืน / ขอขยายเวลา / อนุมัติ
//  วางไฟล์นี้ไว้ที่ library_book/php_api/api_loan.php (ทับของเดิมได้เลย)
// =====================================================
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json; charset=utf-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

// ---------- 1) เชื่อมต่อฐานข้อมูล (แก้ตรงนี้ถ้ารหัสผ่าน/ชื่อ DB ไม่ตรง) ----------
$DB_HOST = "localhost";
$DB_NAME = "db_libary";   // ชื่อตาม phpMyAdmin ของคุณ (สะกด libary)
$DB_USER = "root";
$DB_PASS = "";            // XAMPP ปกติเป็นค่าว่าง

function out($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function fail($msg, $code = 400) {
    out(["success" => false, "message" => $msg], $code);
}

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER, $DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    fail("เชื่อมต่อฐานข้อมูลไม่ได้: " . $e->getMessage(), 500);
}

// ---------- 2) อ่าน action และข้อมูลที่ส่งมา ----------
$in = json_decode(file_get_contents("php://input"), true) ?: [];
$action = $_GET['action'] ?? ($in['action'] ?? '');
$ALLOWED_DAYS = [3, 7, 14];

try {
    switch ($action) {

        // ===== หนังสือที่ถูกยืมอยู่ + วันที่คาดว่าจะคืน (ใช้ที่หน้า Home) =====
        case 'active':
            $rows = $pdo->query(
                "SELECT book_id, due_date FROM loan WHERE status = 'borrowed'"
            )->fetchAll();
            out(["success" => true, "data" => $rows]);

        // ===== รายการยืมของลูกค้าคนนั้น =====
        case 'my':
            $cid = $_GET['customer_id'] ?? '';
            if ($cid === '') fail("ไม่พบรหัสลูกค้า");
            $st = $pdo->prepare(
                "SELECT l.loan_id, l.book_id, l.borrow_date, l.due_date, l.return_date, l.status,
                        b.title, b.author, b.image,
                        r.request_id, r.status AS req_status,
                        r.requested_days AS req_days, r.new_due_date AS req_new_due
                 FROM loan l
                 JOIN book b ON b.book_id = l.book_id
                 LEFT JOIN request r
                        ON r.request_id = (SELECT MAX(request_id) FROM request WHERE loan_id = l.loan_id)
                 WHERE l.customer_id = ?
                 ORDER BY l.loan_id DESC"
            );
            $st->execute([$cid]);
            out(["success" => true, "data" => $st->fetchAll()]);

        // ===== (พนักงาน) รายการยืมทั้งหมด =====
        case 'all':
            $rows = $pdo->query(
                "SELECT l.loan_id, l.customer_id, l.book_id, l.borrow_date, l.due_date, l.return_date, l.status,
                        b.title,
                        CONCAT(c.firstName, ' ', c.lastName) AS customer_name
                 FROM loan l
                 JOIN book b ON b.book_id = l.book_id
                 LEFT JOIN customers c ON c.customer_id = l.customer_id
                 ORDER BY (l.status = 'borrowed') DESC, l.loan_id DESC"
            )->fetchAll();
            out(["success" => true, "data" => $rows]);

        // ===== (พนักงาน) คำขอขยายเวลาที่รออนุมัติ =====
        case 'requests':
            $rows = $pdo->query(
                "SELECT r.request_id, r.loan_id, r.requested_days, r.new_due_date, r.request_date,
                        l.due_date AS old_due_date, b.title,
                        CONCAT(c.firstName, ' ', c.lastName) AS customer_name
                 FROM request r
                 JOIN loan l ON l.loan_id = r.loan_id
                 JOIN book b ON b.book_id = l.book_id
                 LEFT JOIN customers c ON c.customer_id = l.customer_id
                 WHERE r.status = 'pending'
                 ORDER BY r.request_id ASC"
            )->fetchAll();
            out(["success" => true, "data" => $rows]);

        // ===== ลูกค้ากด "ยืม" =====
        case 'borrow':
            $cid  = $in['customer_id'] ?? '';
            $bid  = (int)($in['book_id'] ?? 0);
            $days = (int)($in['days'] ?? 0);
            if ($cid === '' || !$bid)          fail("ข้อมูลไม่ครบ");
            if (!in_array($days, $ALLOWED_DAYS)) fail("ระยะเวลาต้องเป็น 3, 7 หรือ 14 วัน");

            $pdo->beginTransaction();

            // ลูกค้าต้องมีอยู่จริง
            $st = $pdo->prepare("SELECT customer_id FROM customers WHERE customer_id = ?");
            $st->execute([$cid]);
            if (!$st->fetch()) { $pdo->rollBack(); fail("ไม่พบสมาชิก กรุณาเข้าสู่ระบบใหม่"); }

            // ล็อกแถวหนังสือกันสองคนกดยืมพร้อมกัน
            $st = $pdo->prepare("SELECT is_active, status FROM book WHERE book_id = ? FOR UPDATE");
            $st->execute([$bid]);
            $book = $st->fetch();
            if (!$book)                          { $pdo->rollBack(); fail("ไม่พบหนังสือเล่มนี้"); }
            if ((int)$book['is_active'] === 0)   { $pdo->rollBack(); fail("หนังสือเล่มนี้ปิดให้ยืม"); }
            if ($book['status'] === 'borrowed')  { $pdo->rollBack(); fail("หนังสือเล่มนี้ถูกยืมไปแล้ว"); }

            $st = $pdo->prepare(
                "INSERT INTO loan (customer_id, book_id, borrow_date, due_date, status)
                 VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL ? DAY), 'borrowed')"
            );
            $st->execute([$cid, $bid, $days]);

            $pdo->prepare("UPDATE book SET status = 'borrowed' WHERE book_id = ?")->execute([$bid]);
            $pdo->commit();
            out(["success" => true, "message" => "ยืมหนังสือสำเร็จ"]);

        // ===== (พนักงาน) บันทึกการคืน =====
        case 'return':
            $lid = (int)($in['loan_id'] ?? 0);
            if (!$lid) fail("ไม่พบรหัสการยืม");

            $pdo->beginTransaction();
            $st = $pdo->prepare("SELECT book_id, status FROM loan WHERE loan_id = ? FOR UPDATE");
            $st->execute([$lid]);
            $loan = $st->fetch();
            if (!$loan)                        { $pdo->rollBack(); fail("ไม่พบรายการยืม"); }
            if ($loan['status'] !== 'borrowed') { $pdo->rollBack(); fail("รายการนี้คืนไปแล้ว"); }

            $pdo->prepare("UPDATE loan SET status = 'returned', return_date = CURDATE() WHERE loan_id = ?")
                ->execute([$lid]);
            $pdo->prepare("UPDATE book SET status = 'available' WHERE book_id = ?")
                ->execute([$loan['book_id']]);
            // คำขอขยายเวลาที่ค้างอยู่ของเล่มนี้ ถือว่าปิดไป
            $pdo->prepare(
                "UPDATE request SET status = 'rejected', response_date = NOW()
                 WHERE loan_id = ? AND status = 'pending'"
            )->execute([$lid]);
            $pdo->commit();
            out(["success" => true, "message" => "บันทึกการคืนเรียบร้อย"]);

        // ===== ลูกค้าส่งคำขอขยายเวลา =====
        case 'request':
            $lid  = (int)($in['loan_id'] ?? 0);
            $cid  = $in['customer_id'] ?? '';
            $days = (int)($in['days'] ?? 0);
            if (!$lid || $cid === '')            fail("ข้อมูลไม่ครบ");
            if (!in_array($days, $ALLOWED_DAYS)) fail("ระยะเวลาต้องเป็น 3, 7 หรือ 14 วัน");

            $st = $pdo->prepare("SELECT status FROM loan WHERE loan_id = ? AND customer_id = ?");
            $st->execute([$lid, $cid]);
            $loan = $st->fetch();
            if (!$loan)                         fail("ไม่พบรายการยืมของคุณ");
            if ($loan['status'] !== 'borrowed') fail("คืนหนังสือแล้ว ขอขยายเวลาไม่ได้");

            $st = $pdo->prepare("SELECT 1 FROM request WHERE loan_id = ? AND status = 'pending'");
            $st->execute([$lid]);
            if ($st->fetch()) fail("มีคำขอที่รออนุมัติอยู่แล้ว");

            $pdo->prepare(
                "INSERT INTO request (loan_id, requested_days, new_due_date, status, request_date)
                 SELECT loan_id, ?, DATE_ADD(due_date, INTERVAL ? DAY), 'pending', NOW()
                 FROM loan WHERE loan_id = ?"
            )->execute([$days, $days, $lid]);
            out(["success" => true, "message" => "ส่งคำขอแล้ว รอพนักงานอนุมัติ"]);

        // ===== (พนักงาน) อนุมัติ / ไม่อนุมัติ =====
        case 'respond':
            $rid     = (int)($in['request_id'] ?? 0);
            $approve = !empty($in['approve']);
            $empId   = $in['emp_id'] ?? null;
            if (!$rid) fail("ไม่พบรหัสคำขอ");
            if ($empId === '') $empId = null;

            $pdo->beginTransaction();
            $st = $pdo->prepare("SELECT loan_id, new_due_date, status FROM request WHERE request_id = ? FOR UPDATE");
            $st->execute([$rid]);
            $req = $st->fetch();
            if (!$req)                        { $pdo->rollBack(); fail("ไม่พบคำขอ"); }
            if ($req['status'] !== 'pending') { $pdo->rollBack(); fail("คำขอนี้ถูกดำเนินการไปแล้ว"); }

            if ($approve) {
                $pdo->prepare("UPDATE loan SET due_date = ? WHERE loan_id = ?")
                    ->execute([$req['new_due_date'], $req['loan_id']]);
            }
            $pdo->prepare(
                "UPDATE request SET status = ?, emp_id = ?, response_date = NOW() WHERE request_id = ?"
            )->execute([$approve ? 'approved' : 'rejected', $empId, $rid]);
            $pdo->commit();
            out(["success" => true, "message" => $approve ? "อนุมัติแล้ว" : "ไม่อนุมัติคำขอแล้ว"]);

        default:
            fail("ไม่รู้จัก action: " . $action);
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fail("ผิดพลาดที่ฐานข้อมูล: " . $e->getMessage(), 500);
}