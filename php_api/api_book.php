<?php

include 'condb.php';

$action = $_POST['action'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action) {
    // เพิ่ม / แก้ไข / ลบ
    switch($action) {

        case 'add':
            $title = $_POST['title'];
            $author = $_POST['author'];
            $type_id = $_POST['type_id'];
            $publisher_id = $_POST['publisher_id'];

            // อัพโหลดไฟล์รูป
            $filename = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
                $targetDir = "uploads/";
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }
                $filename = time() . '_' . basename($_FILES['image']['name']);
                $targetFile = $targetDir . $filename;
                move_uploaded_file($_FILES['image']['tmp_name'], $targetFile);
            }

            $sql = "INSERT INTO book (title, author, type_id, publisher_id, image, is_active, status)
                    VALUES (:title, :author, :type_id, :publisher_id, :image, 1, 'available')";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':author', $author);
            $stmt->bindParam(':type_id', $type_id);
            $stmt->bindParam(':publisher_id', $publisher_id);
            $stmt->bindParam(':image', $filename);

            if ($stmt->execute()) {
                echo json_encode(["message" => "เพิ่มหนังสือสำเร็จ"]);
            } else {
                echo json_encode(["error" => "เพิ่มหนังสือล้มเหลว"]);
            }
            break;

        case 'update':
            $book_id = $_POST['book_id'];
            $title = $_POST['title'];
            $author = $_POST['author'];
            $type_id = $_POST['type_id'];
            $publisher_id = $_POST['publisher_id'];
            $is_active = $_POST['is_active'];   // 1 = เปิดให้ยืม, 0 = ปิด

            // อัพโหลดไฟล์รูป
            if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
                $targetDir = "uploads/";
                $filename = time() . '_' . basename($_FILES['image']['name']);
                $targetFile = $targetDir . $filename;
                move_uploaded_file($_FILES['image']['tmp_name'], $targetFile);
                $imageSQL = ", image = :image";
            } else {
                $imageSQL = "";
            }

            $sql = "UPDATE book SET 
                        title = :title,
                        author = :author,
                        type_id = :type_id,
                        publisher_id = :publisher_id,
                        is_active = :is_active
                        $imageSQL
                    WHERE book_id = :book_id";
            $stmt = $conn->prepare($sql);

            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':author', $author);
            $stmt->bindParam(':type_id', $type_id);
            $stmt->bindParam(':publisher_id', $publisher_id);
            $stmt->bindParam(':is_active', $is_active);
            $stmt->bindParam(':book_id', $book_id);
            if (isset($filename)) $stmt->bindParam(':image', $filename);

            if ($stmt->execute()) {
                echo json_encode(["message" => "แก้ไขหนังสือสำเร็จ"]);
            } else {
                echo json_encode(["error" => "แก้ไขหนังสือล้มเหลว"]);
            }
            break;

        case 'delete':
            $book_id = $_POST['book_id'];

            // ถ้าเคยถูกยืมแล้ว (มีประวัติใน loan) ลบไม่ได้ ให้ปิดการให้ยืมแทน
            $check = $conn->prepare("SELECT COUNT(*) FROM loan WHERE book_id = :book_id");
            $check->bindParam(':book_id', $book_id);
            $check->execute();
            if ($check->fetchColumn() > 0) {
                echo json_encode(["error" => "หนังสือเล่มนี้มีประวัติการยืม ลบไม่ได้ (ให้ปิดการให้ยืมแทน)"]);
                break;
            }

            $stmt = $conn->prepare("DELETE FROM book WHERE book_id = :book_id");
            $stmt->bindParam(':book_id', $book_id);
            if ($stmt->execute()) {
                echo json_encode(["message" => "ลบหนังสือสำเร็จ"]);
            } else {
                echo json_encode(["error" => "ลบหนังสือล้มเหลว"]);
            }
            break;

        default:
            echo json_encode(["error" => "Action ไม่ถูกต้อง"]);
            break;
    }

} else {
    $list = $_GET['list'] ?? null;

    if ($list === 'type') {
        // GET ?list=type : ดึงประเภทหนังสือ (ใช้ทำ dropdown)
        $stmt = $conn->prepare("SELECT * FROM type ORDER BY type_id");
        $stmt->execute();
        echo json_encode(["success" => true, "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);

    } elseif ($list === 'publisher') {
        // GET ?list=publisher : ดึงสำนักพิมพ์ (ใช้ทำ dropdown)
        $stmt = $conn->prepare("SELECT * FROM publisher ORDER BY publisher_id");
        $stmt->execute();
        echo json_encode(["success" => true, "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);

    } else {
        // GET: ดึงข้อมูลหนังสือ (join เอาชื่อประเภท/สำนักพิมพ์ และวันที่ครบกำหนดคืน due_date ถ้าถูกยืมอยู่)
        $stmt = $conn->prepare("SELECT book.*, type.type_name, publisher.publisher_name,
                                (SELECT due_date FROM loan
                                 WHERE loan.book_id = book.book_id AND loan.status = 'borrowed'
                                 LIMIT 1) AS due_date
                                FROM book
                                JOIN type ON book.type_id = type.type_id
                                JOIN publisher ON book.publisher_id = publisher.publisher_id
                                ORDER BY book.book_id DESC");
        if ($stmt->execute()) {
            $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(["success" => true, "data" => $books]);
        } else {
            echo json_encode(["success" => false, "data" => []]);
        }
    }
}
?>