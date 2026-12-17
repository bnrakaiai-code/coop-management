<?php
session_start();
include('../includes/db_connect.php');

// ตรวจสอบสิทธิ์การเข้าถึง (Students)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$student_id = $_SESSION['user_id']; // ดึง ID ของนิสิตที่ Login อยู่
$request_id = $_GET['id'] ?? null;

if (!$request_id || !ctype_digit((string)$request_id)) {
    header("Location: index.php");
    exit();
}

$request_id = (int)$request_id;
$alert_message = $_SESSION['detail_alert_message'] ?? '';
$alert_type = $_SESSION['detail_alert_type'] ?? 'info';
unset($_SESSION['detail_alert_message'], $_SESSION['detail_alert_type']);

// ยกเลิกได้เฉพาะคำร้องที่ยัง "รอดำเนินการ" (status_id = 1) เท่านั้น
$cancellable_status_ids = [1];

// จัดการเมื่อนิสิตกดยกเลิกคำร้องนี้ (เปลี่ยนเป็น status_id = 9 โดยคงประวัติไว้)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_request') {
    try {
        $stmt_cur = $conn->prepare("
            SELECT request_id, status_id
            FROM internship_requests
            WHERE request_id = :id AND student_id = :student_id
            LIMIT 1
        ");
        $stmt_cur->execute([
            ':id'         => $request_id,
            ':student_id' => $student_id,
        ]);
        $current_req = $stmt_cur->fetch(PDO::FETCH_ASSOC);

        if (!$current_req) {
            $_SESSION['detail_alert_message'] = 'ไม่พบข้อมูลคำร้องของคุณ';
            $_SESSION['detail_alert_type'] = 'danger';
        } elseif ((int)$current_req['status_id'] === 9) {
            $_SESSION['detail_alert_message'] = 'คำร้องนี้ถูกยกเลิกไปแล้ว';
            $_SESSION['detail_alert_type'] = 'secondary';
        } elseif (!in_array((int)$current_req['status_id'], $cancellable_status_ids, true)) {
            $_SESSION['detail_alert_message'] = 'คำร้องนี้อยู่ระหว่างดำเนินการ/ส่งหนังสือส่งตัวแล้ว หรือเสร็จสิ้นการฝึกงาน จึงไม่สามารถยกเลิกได้';
            $_SESSION['detail_alert_type'] = 'warning';
        } else {
            $stmt_upd = $conn->prepare("
                UPDATE internship_requests
                SET status_id = 9
                WHERE request_id = :id
                  AND student_id = :student_id
                  AND status_id = 1
            ");
            $stmt_upd->execute([
                ':id'         => $request_id,
                ':student_id' => $student_id,
            ]);

            if ($stmt_upd->rowCount() > 0) {
                $_SESSION['detail_alert_message'] = 'ยกเลิกคำร้องเรียบร้อยแล้ว ระบบยังคงเก็บประวัติไว้และคุณสามารถยื่นคำร้องใหม่ได้';
                $_SESSION['detail_alert_type'] = 'success';
            } else {
                $_SESSION['detail_alert_message'] = 'ไม่สามารถยกเลิกคำร้องนี้ได้ในสถานะปัจจุบัน';
                $_SESSION['detail_alert_type'] = 'warning';
            }
        }
    } catch (PDOException $e) {
        $_SESSION['detail_alert_message'] = 'เกิดข้อผิดพลาดในการยกเลิกคำร้อง';
        $_SESSION['detail_alert_type'] = 'danger';
    }

    header("Location: view_detail.php?id=" . $request_id);
    exit();
}

try {
    // เพิ่มเงื่อนไข AND r.student_id = :student_id เพื่อความปลอดภัย
    $query = "
        SELECT r.*, 
               s.fullname as student_name, 
               c.company_name, c.company_address, c.contact_person,
               st.status_name
        FROM internship_requests r
        LEFT JOIN students s ON r.student_id = s.student_id
        LEFT JOIN companies c ON r.company_id = c.company_id
        LEFT JOIN status_list st ON r.status_id = st.status_id
        WHERE r.request_id = :id AND r.student_id = :student_id
    ";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $request_id, PDO::PARAM_INT);
    $stmt->bindParam(':student_id', $student_id); // Bind ค่า student_id จาก session
    $stmt->execute();
    $req = $stmt->fetch(PDO::FETCH_ASSOC);

    // หากไม่พบข้อมูล (อาจเพราะ ID ไม่ใช่ของตัวเอง หรือไม่มี ID นี้) ให้เด้งกลับ
    if (!$req) {
        echo "<script>alert('ไม่พบข้อมูลคำร้องของคุณ หรือคุณไม่มีสิทธิ์เข้าถึงข้อมูลนี้'); window.location='index.php';</script>";
        exit();
    }
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

$current_status_id = (int)($req['status_id'] ?? 0);
$can_cancel = in_array($current_status_id, $cancellable_status_ids, true);

$status_badge_class = 'bg-secondary text-white';
if ($current_status_id === 9) {
    $status_badge_class = 'bg-danger text-white';
} elseif (in_array($current_status_id, [1, 2], true)) {
    $status_badge_class = 'bg-warning text-dark';
} elseif (in_array($current_status_id, [3, 4], true)) {
    $status_badge_class = 'bg-success text-white';
}

$status_label = (string)($req['status_name'] ?: ($current_status_id === 9 ? 'ไม่ผ่านการอนุมัติ/ยกเลิก' : 'ไม่ระบุสถานะ'));
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดคำร้อง #<?= sprintf("%03d", $req['request_id']) ?> | TLA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { 
            font-family: 'Prompt', sans-serif; 
            background-color: #f4f7f6; 
        }
        .detail-card { 
            border: none; 
            border-radius: 20px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); 
            overflow: hidden; 
        }
        .card-header-swu { 
            background: #931e1e; 
            color: white; 
            padding: 2rem; 
            border: none; 
        }
        .section-title { 
            color: #931e1e; 
            border-left: 5px solid #931e1e; 
            padding-left: 15px; 
            margin-bottom: 20px; 
            font-weight: 600; 
            margin-top: 30px; 
        }
        .info-label { 
            color: #888; 
            font-size: 0.85rem; 
            font-weight: 600; 
            text-transform: uppercase; }
        .info-value { 
            color: #333; 
            font-size: 1.1rem; 
            margin-bottom: 1.2rem; 
            border-bottom: 1px solid #f0f0f0; 
            padding-bottom: 5px; 
        }
        .meta-strip {
            background-color: #fafafa;
            border: 1px solid #ececec;
            border-radius: 14px;
            padding: 1rem 1.25rem;
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <a href="index.php" class="btn btn-outline-secondary rounded-pill px-4 mb-3">
                <i class="bi bi-reply me-1"></i> กลับหน้า Dashboard
            </a>

            <?php if ($alert_message !== ''): ?>
                <div class="alert alert-<?= htmlspecialchars($alert_type, ENT_QUOTES, 'UTF-8') ?> rounded-3 shadow-sm mb-4" role="alert">
                    <i class="bi bi-info-circle-fill me-2"></i>
                    <?= htmlspecialchars($alert_message, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <div class="card detail-card">
                <div class="card-header-swu">
                    <h3 class="fw-bold mb-1">ข้อมูลการยื่นขอการสหกิจศึกษา</h3>
                    <p class="mb-0 opacity-75">เลขที่คำร้อง: <?= sprintf("%03d", $req['request_id']) ?></p>
                </div>

                <div class="card-body p-4 p-md-5 bg-white">

                    <div class="meta-strip d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-calendar3 text-secondary"></i>
                            <span class="text-muted normal">วันที่ยื่นคำร้อง:</span>
                            <span class="fw-semibold text-dark"><?= date('d/m/Y', strtotime($req['request_date'])) ?></span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-muted normal">สถานะคำร้อง:</span>
                            <span class="badge rounded-pill px-4 py-2 fs-6 <?= $status_badge_class ?>">
                                <?= htmlspecialchars($status_label, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                    </div>
                    
                    <h5 class="section-title" style="margin-top: 0;">ข้อมูลนักศึกษา/นิสิต</h5>
                    <div class="row">
                        <div class="col-md-4">
                            <label class="info-label">รหัสนักศึกษา/นิสิต</label>
                            <div class="info-value"><?= htmlspecialchars($req['student_id']) ?></div>
                        </div>
                        <div class="col-md-8">
                            <label class="info-label">ชื่อ-นามสกุล</label>
                            <div class="info-value"><?= htmlspecialchars($req['student_name'] ?? 'ไม่พบข้อมูลชื่อในระบบ') ?></div>
                        </div>
                    </div>

                    <h5 class="section-title">ข้อมูลสถานประกอบการ</h5>
                    <div class="row">
                        <div class="col-md-4">
                            <label class="info-label">รหัสบริษัท</label>
                            <div class="info-value"><?= htmlspecialchars($req['company_id']) ?></div>
                        </div>
                        <div class="col-md-8">
                            <label class="info-label">ชื่อบริษัท/หน่วยงาน</label>
                            <div class="info-value fw-bold"><?= htmlspecialchars($req['company_name']) ?></div>
                        </div>
                        <div class="col-12">
                            <label class="info-label">ที่อยู่บริษัท</label>
                            <div class="info-value"><?= nl2br(htmlspecialchars($req['company_address'])) ?></div>
                        </div>
                        <div class="col-md-12">
                            <label class="info-label">ผู้ประสานงาน / ช่องทางติดต่อ</label>
                            <div class="info-value"><i class="bi bi-telephone me-2"></i><?= htmlspecialchars($req['contact_person']) ?></div>
                        </div>
                    </div>

                    <h5 class="section-title">รายละเอียดการฝึกงาน</h5>
                    <div class="row">
                        <div class="col-12">
                            <label class="info-label">ตำแหน่งงาน</label>
                            <div class="info-value fw-bold"><?= htmlspecialchars($req['position_title']) ?></div>
                        </div>
                        <div class="col-md-6">
                            <label class="info-label">วันที่เริ่มฝึกงาน</label>
                            <div class="info-value"><i class="bi bi-calendar-check me-2"></i><?= date('d/m/Y', strtotime($req['start_date'])) ?></div>
                        </div>
                        <div class="col-md-6">
                            <label class="info-label">วันที่สิ้นสุดการฝึกงาน</label>
                            <div class="info-value"><i class="bi bi-calendar-x me-2"></i><?= date('d/m/Y', strtotime($req['end_date'])) ?></div>
                        </div>
                        <div class="col-md-12">
                            <label class="info-label">เอกสารแบบฟอร์มขอฝึกงาน</label>
                            <div class="info-value">
                                <?php if (!empty($req['request_document'])): ?>
                                    <?php 
                                        $file_path = "../uploads/" . $req['request_document']; 
                                    ?>
            
                                    <div class="d-flex align-items-center p-3 border rounded bg-light">
                                        <i class="bi bi-file-earmark-pdf-fill text-danger fs-2 me-3"></i>
                                        <div>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($req['request_document']) ?></div>
                                            <a href="<?= $file_path ?>" class="btn btn-sm btn-primary mt-2" target="_blank">
                                                เปิดดูไฟล์เอกสาร
                                            </a>
                                            <a href="<?= $file_path ?>" class="btn btn-sm btn-outline-secondary mt-2" download>
                                                <i class="bi bi-download me-1"></i> ดาวน์โหลด
                                            </a>
                                        </div>
                                    </div>
            
                                <?php else: ?>
                                    <div class="text-muted italic">
                                        <i class="bi bi-exclamation-circle me-1"></i> นักศึกษา/นิสิตไม่ได้แนบไฟล์เอกสารมา
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if ($can_cancel || $current_status_id === 9): ?>
                        <div class="mt-4 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <?php if ($can_cancel): ?>
                                <div class="small text-muted">
                                    <i class="bi bi-info-circle me-1"></i>
                                    หากยกเลิกคำร้อง ระบบจะเก็บคำร้องนี้ไว้เป็นประวัติและอนุญาตให้ยื่นคำร้องใหม่ได้
                                </div>
                                <form method="POST" onsubmit="return confirm('ยืนยันยกเลิกคำร้องใบนี้หรือไม่? ระบบจะเก็บข้อมูลนี้ไว้เป็นประวัติและไม่ลบออก');">
                                    <input type="hidden" name="action" value="cancel_request">
                                    <button type="submit" class="btn btn-outline-danger rounded-pill px-4">
                                        <i class="bi bi-x-circle me-1"></i> ยกเลิกคำร้องนี้
                                    </button>
                                </form>
                            <?php else: ?>
                                <div class="small text-danger">
                                    <i class="bi bi-x-octagon me-1"></i>
                                    คำร้องใบนี้ถูกยกเลิกแล้ว (เก็บไว้ในประวัติ) คุณสามารถยื่นคำร้องใหม่ได้ทันที
                                </div>
                                <a href="internship_apply.php" class="btn btn-danger rounded-pill px-4">
                                    <i class="bi bi-plus-circle me-1"></i> ยื่นคำร้องใหม่
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>