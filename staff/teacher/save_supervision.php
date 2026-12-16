<?php
session_start();
include('../../includes/db_connect.php');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || !in_array($_SESSION['role'], ['teacher', 'admin', 'staff'])) {
    header("Location: ../../login.php");
    exit();
}

$has_get_request_id = isset($_GET['request_id']);
$selected_request_id = $has_get_request_id
    ? (int)$_GET['request_id']
    : (isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0);

$message = "";
$error = "";

// อนุญาตเฉพาะคำร้องที่ status_id เป็น 3 หรือ 4
function isRequestApprovedId($statusId): bool {
    return in_array((int)$statusId, [3, 4], true);
}

// คิดเกณฑ์ระดับจากคะแนนรวมเต็ม 100
function getEvaluationLevel100(float $total): string {
    if ($total >= 90) return 'ดีมาก';
    if ($total >= 75) return 'ดี';
    if ($total >= 60) return 'ปานกลาง';
    if ($total >= 50) return 'พอใช้';
    return 'ควรปรับปรุง';
}

// ดึงชื่ออาจารย์ผู้ประเมินจาก session หรือตาราง staff
$default_supervisor_name = trim((string)($_SESSION['fullname'] ?? ''));
if ($default_supervisor_name === '' && !empty($_SESSION['user_id'])) {
    try {
        $stmt_staff = $conn->prepare("SELECT fullname FROM staff WHERE staff_id = :staff_id OR username = :staff_id LIMIT 1");
        $stmt_staff->execute([':staff_id' => $_SESSION['user_id']]);
        $default_supervisor_name = trim((string)($stmt_staff->fetchColumn() ?: ''));
    } catch (PDOException $e) {
        $default_supervisor_name = '';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_supervision'])) {
    $request_id = (int)($_POST['request_id'] ?? 0);
    $supervision_date = $_POST['supervision_date'] ?? '';
    $supervision_type = 'online';
    $supervisor_name = trim($_POST['supervisor_name'] ?? $default_supervisor_name);
    // กำหนดสถานะเป็น completed อัตโนมัติเมื่อบันทึกผลประเมิน
    $supervision_status = 'completed';

    $score_knowledge = max(0, min(20, (float)($_POST['score_knowledge'] ?? 0)));
    $score_work = max(0, min(20, (float)($_POST['score_work'] ?? 0)));
    $score_discipline = max(0, min(20, (float)($_POST['score_discipline'] ?? 0)));
    $score_communication = max(0, min(20, (float)($_POST['score_communication'] ?? 0)));
    $score_adaptation = max(0, min(20, (float)($_POST['score_adaptation'] ?? 0)));

    $total_score = round($score_knowledge + $score_work + $score_discipline + $score_communication + $score_adaptation, 1);
    $avg_score = round($total_score / 5, 2);
    $evaluation_level = getEvaluationLevel100($total_score);

    $supervision_note = trim($_POST['supervision_note'] ?? '');

    if ($request_id <= 0) {
        $error = "กรุณาเลือกรายการคำขอของนิสิตก่อนจึงจะบันทึกผลการนิเทศได้";
    } elseif ($supervision_date === '') {
        $error = "กรุณาเลือกวันที่ประเมินผลให้ครบถ้วน";
    } elseif (
        !isset(
            $_POST['score_knowledge'],
            $_POST['score_work'],
            $_POST['score_discipline'],
            $_POST['score_communication'],
            $_POST['score_adaptation']
        )
    ) {
        $error = "กรุณาให้คะแนนการประเมินให้ครบทั้ง 5 ด้าน";
    } else {
        try {
            // 1. ตรวจสถานะคำร้องก่อนว่าอยู่ใน status_id 3 หรือ 4 หรือยัง
            $stmt_chk_req = $conn->prepare("SELECT request_id, status_id FROM internship_requests WHERE request_id = :request_id LIMIT 1");
            $stmt_chk_req->execute([':request_id' => $request_id]);
            $req_row = $stmt_chk_req->fetch(PDO::FETCH_ASSOC);

            if (!$req_row) {
                $error = "ไม่พบข้อมูลคำร้องการฝึกงานที่เลือก";
            } elseif (!isRequestApprovedId($req_row['status_id'] ?? 0)) {
                $currentStatusText = 'status_id: ' . ($req_row['status_id'] ?? 'ไม่ระบุ');
                $error = "ไม่สามารถบันทึกผลการนิเทศได้ เนื่องจากคำร้องนี้ยังไม่ได้รับการอนุมัติ (สถานะปัจจุบัน: " . $currentStatusText . ")";
            } else {
                // 2. เช็กว่ามีข้อมูลผลการนิเทศของ request_id นี้แล้วหรือยัง
                $stmt_chk_sp = $conn->prepare("SELECT supervision_id FROM supervisions WHERE request_id = :request_id ORDER BY supervision_id DESC LIMIT 1");
                $stmt_chk_sp->execute([':request_id' => $request_id]);
                $existing_sp = $stmt_chk_sp->fetch(PDO::FETCH_ASSOC);

                if ($existing_sp) {
                    $stmt = $conn->prepare("
                        UPDATE supervisions SET
                            supervision_date = :supervision_date,
                            supervision_type = :supervision_type,
                            supervisor_name = :supervisor_name,
                            supervision_status = :supervision_status,
                            score_knowledge = :score_knowledge,
                            score_work = :score_work,
                            score_discipline = :score_discipline,
                            score_communication = :score_communication,
                            score_adaptation = :score_adaptation,
                            total_score = :total_score,
                            avg_score = :avg_score,
                            evaluation_level = :evaluation_level,
                            supervision_note = :supervision_note
                        WHERE supervision_id = :supervision_id
                    ");
                    $stmt->execute([
                        ':supervision_date' => $supervision_date,
                        ':supervision_type' => $supervision_type,
                        ':supervisor_name' => $supervisor_name,
                        ':supervision_status' => $supervision_status,
                        ':score_knowledge' => $score_knowledge,
                        ':score_work' => $score_work,
                        ':score_discipline' => $score_discipline,
                        ':score_communication' => $score_communication,
                        ':score_adaptation' => $score_adaptation,
                        ':total_score' => $total_score,
                        ':avg_score' => $avg_score,
                        ':evaluation_level' => $evaluation_level,
                        ':supervision_note' => $supervision_note,
                        ':supervision_id' => (int)$existing_sp['supervision_id']
                    ]);
                    $message = "อัปเดตผลการนิเทศเรียบร้อยแล้ว (คะแนนรวม {$total_score}/100 | เฉลี่ย {$avg_score}/20 | ระดับ: {$evaluation_level})";
                } else {
                    $stmt = $conn->prepare("
                        INSERT INTO supervisions (
                            request_id, supervision_date, supervision_type, supervisor_name,
                            supervision_status,
                            score_knowledge, score_work, score_discipline, score_communication, score_adaptation,
                            total_score, avg_score, evaluation_level,
                            supervision_note
                        ) VALUES (
                            :request_id, :supervision_date, :supervision_type, :supervisor_name,
                            :supervision_status,
                            :score_knowledge, :score_work, :score_discipline, :score_communication, :score_adaptation,
                            :total_score, :avg_score, :evaluation_level,
                            :supervision_note
                        )
                    ");
                    $stmt->execute([
                        ':request_id' => $request_id,
                        ':supervision_date' => $supervision_date,
                        ':supervision_type' => $supervision_type,
                        ':supervisor_name' => $supervisor_name,
                        ':supervision_status' => $supervision_status,
                        ':score_knowledge' => $score_knowledge,
                        ':score_work' => $score_work,
                        ':score_discipline' => $score_discipline,
                        ':score_communication' => $score_communication,
                        ':score_adaptation' => $score_adaptation,
                        ':total_score' => $total_score,
                        ':avg_score' => $avg_score,
                        ':evaluation_level' => $evaluation_level,
                        ':supervision_note' => $supervision_note
                    ]);
                    $message = "บันทึกผลการนิเทศเรียบร้อยแล้ว (คะแนนรวม {$total_score}/100 | เฉลี่ย {$avg_score}/20 | ระดับ: {$evaluation_level})";
                }

                $selected_request_id = $request_id;
                $has_get_request_id = true;
            }
        } catch (PDOException $e) {
            $error = "บันทึกไม่สำเร็จ: " . $e->getMessage();
        }
    }
}

$approved_requests = [];
$locked_request = null;
$existing_supervision = null;

try {
    $all_req_stmt = $conn->query("
        SELECT r.request_id, r.student_id, r.status_id, s.fullname, c.company_name
        FROM internship_requests r
        LEFT JOIN students s ON r.student_id = s.student_id
        LEFT JOIN companies c ON r.company_id = c.company_id
        ORDER BY r.request_id DESC
    ");
    $all_requests = $all_req_stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($all_requests as $row) {
        if (isRequestApprovedId($row['status_id'] ?? 0)) {
            $approved_requests[] = $row;
        }
    }

    if ($selected_request_id > 0) {
        $stmt_single = $conn->prepare("
            SELECT r.request_id, r.student_id, r.status_id, s.fullname, c.company_name
            FROM internship_requests r
            LEFT JOIN students s ON r.student_id = s.student_id
            LEFT JOIN companies c ON r.company_id = c.company_id
            WHERE r.request_id = :request_id
            LIMIT 1
        ");
        $stmt_single->execute([':request_id' => $selected_request_id]);
        $found_single = $stmt_single->fetch(PDO::FETCH_ASSOC) ?: null;

        if ($found_single) {
            if (!isRequestApprovedId($found_single['status_id'] ?? 0) && $error === "") {
                $currentStatusText = 'status_id: ' . ($found_single['status_id'] ?? 'ไม่ระบุ');
                $error = "คำร้องนี้ยังไม่ได้รับการอนุมัติ (สถานะปัจจุบัน: " . $currentStatusText . ") จึงยังไม่สามารถบันทึกผลการนิเทศได้";
            }
            $locked_request = $found_single;
        }
    }

    // โหลดรายการแรกที่อนุมัติแล้วเฉพาะตอนเปิดหน้าครั้งแรกแบบยังไม่ระบุพารามิเตอร์ request_id ใน URL
    $effective_request_id = $selected_request_id;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !$has_get_request_id && $effective_request_id <= 0 && !empty($approved_requests)) {
        $effective_request_id = (int)$approved_requests[0]['request_id'];
        $selected_request_id = $effective_request_id;
    }

    if ($effective_request_id > 0) {
        $stmt_sp = $conn->prepare("
            SELECT *
            FROM supervisions
            WHERE request_id = :request_id
            ORDER BY supervision_id DESC
            LIMIT 1
        ");
        $stmt_sp->execute([':request_id' => $effective_request_id]);
        $existing_supervision = $stmt_sp->fetch(PDO::FETCH_ASSOC) ?: null;
    }
} catch (PDOException $e) {
    $approved_requests = [];
    $locked_request = null;
    $existing_supervision = null;
}

$isEditMode = !empty($existing_supervision);
$hasSelectedRequest = ($selected_request_id > 0);
$canSubmitEvaluation = $hasSelectedRequest && (
    $locked_request
        ? isRequestApprovedId($locked_request['status_id'] ?? 0)
        : !empty($approved_requests)
);

$isPostSubmit = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_supervision']));

$formDate = ($isPostSubmit && isset($_POST['supervision_date']))
    ? $_POST['supervision_date']
    : ($existing_supervision['supervision_date'] ?? date('Y-m-d'));

$formSupervisor = ($isPostSubmit && isset($_POST['supervisor_name']))
    ? $_POST['supervisor_name']
    : ($existing_supervision['supervisor_name'] ?? $default_supervisor_name);

$formNote = ($isPostSubmit && isset($_POST['supervision_note']))
    ? $_POST['supervision_note']
    : ($existing_supervision['supervision_note'] ?? '');

$aspects = [
    [
        'name' => 'score_knowledge',
        'title' => '1. ด้านความรู้และทักษะทางวิชาการ/วิชาชีพ',
        'desc' => 'การนำความรู้ที่เรียนมาประยุกต์ใช้ ความเข้าใจเนื้องาน และการใช้เครื่องมือ/เทคโนโลยีที่เกี่ยวข้อง'
    ],
    [
        'name' => 'score_work',
        'title' => '2. ด้านการปฏิบัติงานและการแก้ปัญหา',
        'desc' => 'คุณภาพและความรอบคอบของงานที่ได้รับมอบหมาย รวมถึงการวิเคราะห์และแก้ปัญหาเมื่อพบอุปสรรค'
    ],
    [
        'name' => 'score_discipline',
        'title' => '3. ด้านความรับผิดชอบและวินัยในการทำงาน',
        'desc' => 'การตรงต่อเวลา การส่งงานตามกำหนด ความสม่ำเสมอ และความตั้งใจใฝ่รู้'
    ],
    [
        'name' => 'score_communication',
        'title' => '4. ด้านการสื่อสารและมนุษยสัมพันธ์',
        'desc' => 'การสื่อสารกับพี่เลี้ยงและเพื่อนร่วมงาน การรับฟังคำแนะนำ และการทำงานเป็นทีม'
    ],
    [
        'name' => 'score_adaptation',
        'title' => '5. ด้านบุคลิกภาพและการปรับตัวเข้ากับองค์กร',
        'desc' => 'การแต่งกาย กิริยามารยาท และการปรับตัวให้เข้ากับวัฒนธรรมและกฎระเบียบของสถานประกอบการ'
    ]
];

$scaleOptions = [
    20 => 'ดีมาก',
    16 => 'ดี',
    12 => 'ปานกลาง',
    8  => 'พอใช้',
    4  => 'ปรับปรุง'
];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEditMode ? 'แก้ไขผลการนิเทศ' : 'บันทึกผลการนิเทศ' ?> | Teacher Dashboard | TLA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #f6f7f9; }
        .card-custom { border: none; border-radius: 18px; box-shadow: 0 6px 20px rgba(0,0,0,0.05); }
        .header-bar { background: #931e1e; color: #fff; border-radius: 18px 18px 0 0; }
        .rating-cell { text-align: center; vertical-align: middle; }
        .rating-radio { width: 1.2rem; height: 1.2rem; cursor: pointer; }
        .summary-box { background: #fff8f8; border: 1px solid #f1c8c8; border-radius: 16px; }
        .plain-value { padding-top: 6px; font-size: 1rem; font-weight: 400; color: #212529; }
        #evalTypeBlock { padding-left: 16px; }
    </style>
</head>
<body>
<div class="container py-4 py-md-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <a href="view_all.php" class="btn btn-outline-secondary rounded-pill px-4">
            <i class="bi bi-arrow-left me-1"></i> กลับหน้าคำขอทั้งหมด
        </a>
        <span class="badge rounded-pill px-3 py-2" style="background: #931e1e;">
            <?= $isEditMode ? 'โหมดแก้ไขผลการนิเทศสหกิจศึกษา' : 'แบบบันทึกผลการนิเทศสหกิจศึกษา' ?>
        </span>
    </div>

    <?php if ($message !== ""): ?>
        <div class="alert alert-success rounded-3 shadow-sm">
            <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="alert alert-warning rounded-3 shadow-sm">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if (!$hasSelectedRequest): ?>
        <div class="alert alert-warning rounded-3 shadow-sm">
            <i class="bi bi-exclamation-circle-fill me-2"></i><strong>กรุณาเลือกรายการคำขอของนิสิตก่อน</strong> จึงจะสามารถบันทึกผลการนิเทศได้
        </div>
    <?php elseif ($isEditMode && $message === ""): ?>
        <div class="alert alert-info rounded-3 shadow-sm">
            <i class="bi bi-info-circle-fill me-2"></i>รายการคำขอนี้มีการบันทึกผลการนิเทศไว้แล้ว การบันทึกจะเป็นการ<strong>แก้ไขข้อมูลเดิม</strong>เพื่อไม่ให้เกิดรายการซ้ำ
        </div>
    <?php endif; ?>

    <div class="card card-custom bg-white overflow-hidden">
        <div class="header-bar p-4">
            <h4 class="fw-bold mb-1">
                <i class="bi bi-journal-check me-2"></i> <?= $isEditMode ? 'แก้ไขผลการนิเทศสหกิจศึกษา' : 'บันทึกผลการนิเทศสหกิจศึกษา' ?>
            </h4>
            <p class="mb-0 small opacity-75">ประเมินผลการนิเทศ 5 ด้าน (รวมเต็ม 100 คะแนน) พร้อมสรุประดับผลและข้อเสนอแนะสำหรับนิสิต</p>
        </div>

        <div class="card-body p-4 p-md-5">
            <?php if (!$canSubmitEvaluation && $hasSelectedRequest): ?>
                <div class="text-center py-4">
                    <i class="bi bi-lock-fill fs-1 text-muted d-block mb-2"></i>
                    <h5 class="fw-bold text-secondary">ยังไม่สามารถประเมินผลนิเทศได้</h5>
                    <p class="text-muted small mb-0">กรุณาตรวจสอบว่าคำร้องของนิสิตได้รับการอนุมัติแล้วก่อนเข้าทำรายการนิเทศ</p>
                </div>
            <?php else: ?>
                <form method="POST" action="save_supervision.php" id="supervisionForm">
                    <input type="hidden" name="supervision_type" value="online">

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">นิสิต / สถานประกอบการ <span class="text-danger">*</span></label>
                            <select name="request_id" id="requestSelect" class="form-select" required>
                                <option value="">-- เลือกรายการคำขอของนิสิต (เฉพาะที่อนุมัติแล้ว) --</option>
                                <?php foreach ($approved_requests as $item): ?>
                                    <option value="<?= (int)$item['request_id'] ?>" <?= $selected_request_id === (int)$item['request_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars(($item['student_id'] ?? '') . ' - ' . ($item['fullname'] ?? '-') . ' (' . ($item['company_name'] ?? '-') . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-bold small">วันที่ประเมินผล <span class="text-danger">*</span></label>
                            <input type="date" name="supervision_date" class="form-control" value="<?= htmlspecialchars($formDate) ?>" <?= !$hasSelectedRequest ? 'disabled' : 'required' ?>>
                        </div>

                        <div class="col-md-3 ps-md-4" id="evalTypeBlock">
                            <label class="form-label fw-bold small">รูปแบบการประเมิน</label>
                            <div class="plain-value">ออนไลน์ (Online)</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">อาจารย์ผู้ประเมิน</label>
                            <input type="text" name="supervisor_name" class="form-control" value="<?= htmlspecialchars($formSupervisor) ?>" placeholder="ระบุชื่ออาจารย์ผู้ประเมิน" <?= !$hasSelectedRequest ? 'disabled' : '' ?>>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">สถานะการนิเทศ</label>
                            <?php if (!$hasSelectedRequest): ?>
                                <div class="plain-value">
                                    <span class="badge rounded-pill bg-secondary px-3 py-2">รอเลือกรายการคำขอ</span>
                                </div>
                            <?php elseif ($isEditMode && (($existing_supervision['supervision_status'] ?? '') === 'completed')): ?>
                                <div class="plain-value">
                                    <span class="badge rounded-pill bg-success px-3 py-2">ดำเนินการนิเทศแล้ว</span>
                                </div>
                            <?php else: ?>
                                <div class="plain-value">
                                    <span class="badge rounded-pill bg-warning text-dark px-3 py-2">รอผลการนิเทศ</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <h5 class="fw-bold mb-2" style="color: #931e1e;"><i class="bi bi-ui-checks me-2"></i> แบบประเมินผลการนิเทศรายด้าน (ด้านละเต็ม 20 คะแนน)</h5>
                    <div class="text-muted small mb-3 lh-base">
                        <div><strong>ดีมาก</strong> = ปฏิบัติงานครบถ้วนสมบูรณ์สม่ำเสมอ</div>
                        <div><strong>ดี</strong> = ปฏิบัติงานได้ตามเกณฑ์เป็นส่วนใหญ่</div>
                        <div><strong>ปานกลาง</strong> = ปฏิบัติงานได้ตามเกณฑ์พื้นฐานและควรพัฒนาบางจุด</div>
                        <div><strong>พอใช้</strong> = ปฏิบัติงานได้เพียงบางส่วนและต้องปรับปรุงเพิ่มเติม</div>
                        <div><strong>ควรปรับปรุง</strong> = ควรแก้ไขและพัฒนาเพิ่มเติม</div>
                    </div>

                    <div class="table-responsive border rounded-4 mb-4">
                        <table class="table table-hover align-middle mb-0" style="min-width: 820px;">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4" style="width: 45%;">รายการประเมิน</th>
                                    <?php foreach ($scaleOptions as $val => $label): ?>
                                        <th class="text-center small"><?= htmlspecialchars($label) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($aspects as $asp): ?>
                                    <?php
                                        $defaultVal = $existing_supervision[$asp['name']] ?? '16';
                                        $currentVal = ($isPostSubmit && isset($_POST[$asp['name']]))
                                            ? $_POST[$asp['name']]
                                            : $defaultVal;
                                    ?>
                                    <tr>
                                        <td class="ps-4 py-3">
                                            <div class="fw-bold"><?= htmlspecialchars($asp['title']) ?></div>
                                            <div class="small text-muted"><?= htmlspecialchars($asp['desc']) ?></div>
                                        </td>
                                        <?php foreach ($scaleOptions as $v => $label): ?>
                                            <td class="rating-cell">
                                                <input
                                                    type="radio"
                                                    class="form-check-input rating-radio aspect-radio"
                                                    name="<?= htmlspecialchars($asp['name']) ?>"
                                                    value="<?= $v ?>"
                                                    <?= (string)(float)$currentVal === (string)(float)$v ? 'checked' : '' ?>
                                                    <?= !$hasSelectedRequest ? 'disabled' : 'required' ?>
                                                >
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="summary-box p-4 mb-4">
                        <div class="row g-3 align-items-center text-center text-md-start">
                            <div class="col-md-4">
                                <div class="small text-muted">คะแนนรวมทั้งหมด</div>
                                <div class="fs-3 fw-bold" style="color: #931e1e;">
                                    <span id="totalScoreText">80</span> <span class="fs-6 fw-normal text-dark">/ 100 คะแนน</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="small text-muted">คะแนนเฉลี่ยต่อด้าน</div>
                                <div class="fs-3 fw-bold text-dark">
                                    <span id="avgScoreText">16.00</span> <span class="fs-6 fw-normal">/ 20.00</span>
                                </div>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <div class="small text-muted mb-1">ระดับผลการประเมิน</div>
                                <span id="levelBadge" class="badge bg-success fs-6 px-4 py-2 rounded-pill">ดี</span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h5 class="fw-bold mb-2" style="color: #931e1e;"><i class="bi bi-chat-left-text me-2"></i> ข้อเสนอแนะเพิ่มเติมจากผู้นิเทศ</h5>
                        <textarea name="supervision_note" rows="4" class="form-control" placeholder="ระบุจุดเด่น สิ่งที่ควรพัฒนา ข้อเสนอแนะต่อการปฏิบัติงานสหกิจศึกษา หรือหมายเหตุเพิ่มเติม..." <?= !$hasSelectedRequest ? 'disabled' : '' ?>><?= htmlspecialchars($formNote) ?></textarea>
                    </div>

                    <div class="text-end">
                        <button type="submit" name="save_supervision" id="submitEvalBtn" class="btn btn-danger rounded-pill px-5 py-2 fw-semibold" <?= !$hasSelectedRequest ? 'disabled' : '' ?>>
                            <i class="bi bi-save me-1"></i> <?= $isEditMode ? 'บันทึกการแก้ไขผลการนิเทศ' : 'บันทึกผลการนิเทศ' ?>
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const hasSelectedRequest = <?= $hasSelectedRequest ? 'true' : 'false' ?>;

function calculateEvaluation() {
    const names = [
        'score_knowledge',
        'score_work',
        'score_discipline',
        'score_communication',
        'score_adaptation'
    ];
    let total = 0;

    names.forEach(name => {
        const checked = document.querySelector(`input[name="${name}"]:checked`);
        if (checked) {
            total += parseFloat(checked.value);
        }
    });

    const avg = total / names.length;
    let level = 'ควรปรับปรุง';
    let badgeClass = 'bg-danger';

    if (total >= 90) {
        level = 'ดีมาก';
        badgeClass = 'bg-primary';
    } else if (total >= 75) {
        level = 'ดี';
        badgeClass = 'bg-success';
    } else if (total >= 60) {
        level = 'ปานกลาง';
        badgeClass = 'bg-warning text-dark';
    } else if (total >= 50) {
        level = 'พอใช้';
        badgeClass = 'bg-info text-dark';
    }

    const totalEl = document.getElementById('totalScoreText');
    const avgEl = document.getElementById('avgScoreText');
    const badge = document.getElementById('levelBadge');
    if (!totalEl || !avgEl || !badge) return;

    totalEl.textContent = Number.isInteger(total) ? total : total.toFixed(1);
    avgEl.textContent = avg.toFixed(2);
    badge.textContent = level;
    badge.className = `badge ${badgeClass} fs-6 px-4 py-2 rounded-pill`;
}

document.querySelectorAll('.aspect-radio').forEach(radio => {
    radio.addEventListener('change', calculateEvaluation);
});

const requestSelect = document.getElementById('requestSelect');
if (requestSelect) {
    requestSelect.addEventListener('change', function () {
        const val = this.value;
        const url = new URL(window.location.href);
        if (val) {
            url.searchParams.set('request_id', val);
        } else {
            url.searchParams.set('request_id', '0');
        }
        window.location.href = url.toString();
    });
}

const supervisionForm = document.getElementById('supervisionForm');
if (supervisionForm) {
    supervisionForm.addEventListener('submit', function (e) {
        const selVal = requestSelect ? requestSelect.value : '<?= (int)$selected_request_id ?>';
        if (!hasSelectedRequest || !selVal || parseInt(selVal, 10) <= 0) {
            e.preventDefault();
            alert('กรุณาเลือกรายการคำขอของนิสิตก่อนจึงจะบันทึกผลการนิเทศได้');
        }
    });
}

calculateEvaluation();
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>