<?php
session_start();
include('../../includes/db_connect.php');

// 1. ตรวจสอบสิทธิ์ Staff/Admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'staff' && $_SESSION['role'] !== 'admin')) {
    header("Location: ../../login.php");
    exit();
}

$allowed_statuses = [2, 3, 4, 9];

// 2. ตรวจสอบว่ามีการส่งข้อมูลแบบ POST มาหรือไม่
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
    $status_id = isset($_POST['status_id']) && $_POST['status_id'] !== '' ? (int)$_POST['status_id'] : 0;

    if ($request_id > 0 && in_array($status_id, $allowed_statuses, true)) {
        try {
            $stmt_cur = $conn->prepare("
                SELECT request_id, status_id
                FROM internship_requests
                WHERE request_id = :request_id
                LIMIT 1
            ");
            $stmt_cur->bindValue(':request_id', $request_id, PDO::PARAM_INT);
            $stmt_cur->execute();
            $current_req = $stmt_cur->fetch(PDO::FETCH_ASSOC);

            if (!$current_req) {
                $_SESSION['message'] = "ไม่พบคำร้องที่ต้องการอัปเดต";
                $_SESSION['msg_type'] = "danger";
            } elseif ((int)$current_req['status_id'] === 4) {
                // ล็อกคำร้องที่ "เสร็จสิ้นการฝึกงานแล้ว" (status_id = 4) ไม่ให้แก้ไขสถานะย้อนหลังได้
                $_SESSION['message'] = "คำร้องนี้เสร็จสิ้นการฝึกงานแล้ว ไม่สามารถแก้ไขสถานะได้";
                $_SESSION['msg_type'] = "warning";
            } else {
                $stmt = $conn->prepare("
                    UPDATE internship_requests
                    SET status_id = :status_id
                    WHERE request_id = :request_id
                      AND status_id != 4
                ");
                $stmt->bindValue(':status_id', $status_id, PDO::PARAM_INT);
                $stmt->bindValue(':request_id', $request_id, PDO::PARAM_INT);

                if ($stmt->execute()) {
                    if ($stmt->rowCount() > 0) {
                        $_SESSION['message'] = "อัปเดตสถานะคำร้องเรียบร้อยแล้ว";
                        $_SESSION['msg_type'] = "success";
                    } else {
                        $_SESSION['message'] = "คำร้องนี้เสร็จสิ้นการฝึกงานแล้ว ไม่สามารถแก้ไขสถานะได้";
                        $_SESSION['msg_type'] = "warning";
                    }
                } else {
                    $_SESSION['message'] = "ไม่สามารถอัปเดตสถานะได้";
                    $_SESSION['msg_type'] = "danger";
                }
            }
        } catch (PDOException $e) {
            $_SESSION['message'] = "เกิดข้อผิดพลาดฐานข้อมูล: " . $e->getMessage();
            $_SESSION['msg_type'] = "danger";
        }
    } else {
        $_SESSION['message'] = "ข้อมูลไม่ครบถ้วนหรือสถานะไม่ถูกต้อง กรุณาเลือกสถานะใหม่";
        $_SESSION['msg_type'] = "warning";
    }

    // 4. Redirect กลับไปยังหน้าเดิมภายในระบบ
    $referer = $_SERVER['HTTP_REFERER'] ?? 'index.php';
    $parsedHost = parse_url($referer, PHP_URL_HOST);
    $currentHost = $_SERVER['HTTP_HOST'] ?? '';
    if ($parsedHost && $currentHost && strcasecmp($parsedHost, $currentHost) !== 0) {
        $referer = 'index.php';
    }
    header("Location: " . $referer);
    exit();
}

header("Location: index.php");
exit();