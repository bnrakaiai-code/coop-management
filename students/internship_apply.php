<?php
session_start();
include('../includes/db_connect.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$alert_message = $_SESSION['alert_message'] ?? '';
$alert_type = $_SESSION['alert_type'] ?? 'warning';
unset($_SESSION['alert_message'], $_SESSION['alert_type']);

// ตรวจว่านิสิตมีคำร้องที่ยังไม่ถูกยกเลิก (status_id != 9) อยู่หรือไม่
$active_request = null;
$active_notice_text = '';
$active_notice_class = 'alert-info';
$active_confirm_text = '';
$is_submit_blocked = false;
$block_reason_text = '';

try {
    $stmt_active = $conn->prepare("
        SELECT r.request_id, r.status_id, s.status_name, c.company_name
        FROM internship_requests r
        LEFT JOIN status_list s ON r.status_id = s.status_id
        LEFT JOIN companies c ON r.company_id = c.company_id
        WHERE r.student_id = :student_id
          AND r.status_id != 9
        ORDER BY r.request_id DESC
        LIMIT 1
    ");
    $stmt_active->execute([':student_id' => $student_id]);
    $active_request = $stmt_active->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($active_request) {
        $req_no = (int)$active_request['request_id'];
        $req_status_id = (int)$active_request['status_id'];
        $req_company = htmlspecialchars((string)($active_request['company_name'] ?: '-'), ENT_QUOTES, 'UTF-8');
        $raw_status_name = (string)($active_request['status_name'] ?: 'ไม่ระบุสถานะ');
        $req_status_name = htmlspecialchars($raw_status_name, ENT_QUOTES, 'UTF-8');

        if (in_array($req_status_id, [3, 4], true)) {
            // ส่งหนังสือส่งตัวแล้ว (3) หรือฝึกงานเสร็จสิ้นแล้ว (4): ปิดไม่ให้กดส่งฟอร์มใหม่ได้
            $is_submit_blocked = true;
            $active_notice_class = 'alert-danger';
            $active_notice_text = "ไม่สามารถส่งคำร้องใหม่ได้ เนื่องจากคำร้อง #{$req_no} - {$req_company} อยู่ในสถานะ \"{$req_status_name}\" แล้ว";
            $block_reason_text = "ไม่สามารถส่งฟอร์มได้ เนื่องจากคำร้อง #{$req_no} อยู่ในสถานะ \"{$raw_status_name}\" แล้ว";
        } elseif ($req_status_id === 1) {
            // รอดำเนินการ (1): เตือนให้ยกเลิกอันเก่าก่อน และให้ยืนยันหากจะส่งแยก
            $active_notice_class = 'alert-warning';
            $active_notice_text = "คุณมีคำร้องที่ยังรอดำเนินการอยู่ (คำร้อง #{$req_no} - {$req_company} | สถานะ: {$req_status_name}) หากต้องการส่งฟอร์มนี้ควรยกเลิกคำร้องเดิมก่อน หรือหากยืนยันส่งต่อจะเป็นการสร้างคำร้องใหม่แยกอีก 1 รายการ";
            $active_confirm_text = "คุณมีคำร้องที่ยังรอดำเนินการอยู่ (คำร้อง #{$req_no}) แนะนำให้ยกเลิกคำร้องเดิมก่อน หากยืนยันส่งต่อระบบจะสร้างคำร้องใหม่เพิ่มอีก 1 รายการ ยืนยันที่จะส่งหรือไม่?";
        } else {
            // สถานะอื่น ๆ ที่ยังไม่ถูกยกเลิก
            $active_notice_class = 'alert-info';
            $active_notice_text = "คุณมีคำร้องที่ยังไม่ถูกยกเลิกอยู่แล้ว (คำร้อง #{$req_no} - {$req_company} | สถานะ: {$req_status_name}) หากกดส่งฟอร์มนี้จะเป็นการสร้างคำร้องใหม่แยกอีก 1 รายการ";
            $active_confirm_text = "คุณมีคำร้องที่ยังไม่ถูกยกเลิกอยู่แล้ว (คำร้อง #{$req_no}) หากส่งซ้ำระบบจะสร้างคำร้องใหม่เพิ่มอีก 1 รายการ ยืนยันที่จะส่งคำร้องต่อหรือไม่?";
        }
    }
} catch (PDOException $e) {
    $active_request = null;
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ยื่นคำร้องขอการสหกิจศึกษา | TLA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { 
            font-family: 'Prompt', sans-serif; 
            background-color: #f8f9fa; 
        }
        .form-container { 
            max-width: 900px; 
            margin: 50px auto; 
        }
        .card-form { 
            border: none; 
            border-radius: 20px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); 
            overflow: hidden; 
        }
        .card-header-swu { 
            background: #931e1e; 
            color: white; 
            padding: 25px; 
            border: none; 
        }
        .btn-swu { 
            background: #931e1e; 
            color: white; 
            border-radius: 25px; 
            padding: 10px 40px; 
            font-weight: 600; 
        }
        .btn-swu:hover { 
            background: #7a1818; 
            color: white; 
            transform: translateY(-2px); 
            transition: 0.3s; 
        }
        .section-title { 
            color: #931e1e; 
            border-left: 5px solid #931e1e; 
            padding-left: 15px; 
            margin-bottom: 25px; 
            font-weight: 600; 
            margin-top: 30px;
        }
    </style>
</head>
<body>

<div class="container form-container">
    <div class="mb-3">
        <a href="index.php" class="btn btn-outline-secondary rounded-pill px-4">
            <i class="bi bi-house-door me-1"></i> กลับหน้า Dashboard
        </a>
    </div>

    <div id="formAlertBox" class="alert alert-<?= htmlspecialchars($alert_type, ENT_QUOTES, 'UTF-8') ?> rounded-3 shadow-sm mb-4 <?= $alert_message !== '' ? '' : 'd-none' ?>" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <span id="formAlertText"><?= htmlspecialchars($alert_message, ENT_QUOTES, 'UTF-8') ?></span>
    </div>

    <?php if ($active_request && $active_notice_text !== ''): ?>
        <div class="alert <?= htmlspecialchars($active_notice_class, ENT_QUOTES, 'UTF-8') ?> rounded-3 shadow-sm mb-4" role="alert">
            <i class="bi <?= $is_submit_blocked ? 'bi-exclamation-octagon-fill' : 'bi-info-circle-fill' ?> me-2"></i>
            <?= $active_notice_text ?>
        </div>
    <?php endif; ?>

    <div class="card card-form">
        <div class="card-header-swu text-center">
            <h3 class="mb-0 fw-bold"><i class="bi bi-file-earmark-text me-2"></i> แบบฟอร์มขอการสหกิจศึกษา</h3>
            <p class="mb-0 opacity-75 mt-2">กรุณากรอกข้อมูลให้ครบถ้วนเพื่อดำเนินการออกหนังสือขอความอนุเคราะห์</p>
        </div>
        <div class="card-body p-4 p-md-5">
            <form action="save_request.php" method="POST" enctype="multipart/form-data" id="applyForm" novalidate>
                
                <h5 class="section-title" style="margin-top: 0;">ข้อมูลผู้ยื่นคำร้อง</h5>
                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold text-muted">รหัสนักศึกษา/นิสิต</label>
                        <input type="text" class="form-control bg-light" value="<?php echo $_SESSION['user_id']; ?>" readonly>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold text-muted">ชื่อ-นามสกุล</label>
                        <input type="text" class="form-control bg-light" value="<?php echo $_SESSION['fullname']; ?>" readonly>
                    </div>
                </div>

                <h5 class="section-title">ข้อมูลสถานประกอบการ</h5>
                <div class="mb-3">
                    <label class="form-label fw-bold"> รหัสบริษัท <span class="text-danger">*</span></label>
                    <input type="text" name="company_id" class="form-control" placeholder="เช่น 12001" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">ชื่อบริษัท/หน่วยงาน <span class="text-danger">*</span></label>
                    <input type="text" name="company_name" class="form-control" placeholder="Company" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label fw-bold">ที่อยู่บริษัท <span class="text-danger">*</span></label>
                    <textarea name="company_address" class="form-control" rows="3" placeholder="Address" required></textarea>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">ช่องทางติดต่อผู้ประสานงาน <span class="text-danger">*</span></label>
                        <input type="text" name="contact_person" class="form-control" placeholder="ชื่อ(เบอร์โทร)" required>
                    </div>
                </div>

                <h5 class="section-title">รายละเอียดการสหกิจศึกษา</h5>
                <div class="mb-3">
                    <label class="form-label fw-bold">ตำแหน่งที่เข้าการสหกิจศึกษา <span class="text-danger">*</span></label>
                    <input type="text" name="position_title" class="form-control" placeholder="เช่น Software Developer, Assistant Librarian" required>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">วันที่เริ่มการสหกิจศึกษา <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">วันที่สิ้นสุดการสหกิจศึกษา <span class="text-danger">*</span></label>
                        <input type="date" name="end_date" class="form-control" required>
                    </div>
                </div>

                <h5 class="section-title">เอกสารแนบ</h5>
                <div class="mb-4">
                    <label class="form-label fw-bold">แนบไฟล์แบบฟอร์มขอฝึกงาน <span class="text-danger">*</span></label>
                    <p class="mb-0 opacity-75 mt-2">ตั้งชื่อไฟล์เป็นรหัสนักศึกษา/นิสิตเท่านั้น</p>
                    <input type="file" name="request_document" class="form-control" accept=".pdf,.doc,.docx" required>
                    <div class="form-text text-muted mt-2">
                        <i class="bi bi-info-circle me-1"></i> รองรับไฟล์นามสกุล .pdf, .doc, .docx เท่านั้น
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 justify-content-center mt-5">
                    <button type="submit" id="submitBtn" class="btn btn-swu shadow-sm" <?= $is_submit_blocked ? 'disabled aria-disabled="true"' : '' ?>>
                        <i class="bi bi-send-check me-2"></i> ส่งคำร้องขอฝึกงาน
                    </button>
                    <button type="reset" class="btn btn-outline-secondary rounded-pill px-4">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> ล้างฟอร์ม
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const applyForm = document.getElementById('applyForm');
const alertBox = document.getElementById('formAlertBox');
const alertText = document.getElementById('formAlertText');
const hasActiveRequest = <?= $active_request ? 'true' : 'false' ?>;
const isSubmitBlocked = <?= $is_submit_blocked ? 'true' : 'false' ?>;
const blockReasonText = <?= json_encode($block_reason_text, JSON_UNESCAPED_UNICODE) ?>;
const activeConfirmText = <?= json_encode($active_confirm_text, JSON_UNESCAPED_UNICODE) ?>;

if (applyForm && alertBox && alertText) {
    applyForm.addEventListener('submit', function (e) {
        if (isSubmitBlocked) {
            e.preventDefault();
            alertText.textContent = blockReasonText || 'ไม่สามารถส่งคำร้องใหม่เพิ่มได้ในสถานะปัจจุบัน';
            alertBox.className = 'alert alert-danger rounded-3 shadow-sm mb-4';
            alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        const requiredFields = applyForm.querySelectorAll('[required]');
        let isValid = true;

        requiredFields.forEach(field => {
            field.classList.remove('is-invalid');
            if (field.type === 'file') {
                if (!field.files || field.files.length === 0) {
                    isValid = false;
                    field.classList.add('is-invalid');
                }
            } else if (String(field.value || '').trim() === '') {
                isValid = false;
                field.classList.add('is-invalid');
            }
        });

        if (!isValid) {
            e.preventDefault();
            alertText.textContent = 'กรุณากรอกข้อมูลและแนบไฟล์ที่จำเป็น (*) ให้ครบถ้วนก่อนส่งคำร้อง';
            alertBox.className = 'alert alert-warning rounded-3 shadow-sm mb-4';
            alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        if (hasActiveRequest && activeConfirmText) {
            const ok = confirm(activeConfirmText);
            if (!ok) {
                e.preventDefault();
            }
        }
    });

    applyForm.addEventListener('reset', function () {
        applyForm.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        alertBox.classList.add('d-none');
    });
}
</script>

</body>
</html>