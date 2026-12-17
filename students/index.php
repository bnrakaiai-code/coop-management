<?php
session_start();
include('../includes/db_connect.php');

// 1. ตรวจสอบสิทธิ์ (ต้องเป็นนิสิต)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$student_id = $_SESSION['user_id'];

// 2. ดึงข้อมูลนิสิต
$stmt = $conn->prepare("SELECT * FROM students WHERE student_id = :id");
$stmt->execute(['id' => $student_id]);
$user = $stmt->fetch();

// 3. ดึงสถานะคำร้องล่าสุด (เรียงตาม request_id ล่าสุดเพื่อให้ได้ใบใหม่ล่าสุดเสมอ)
$query = "SELECT r.*, s.status_name, c.company_name 
          FROM internship_requests r
          JOIN status_list s ON r.status_id = s.status_id
          JOIN companies c ON r.company_id = c.company_id
          WHERE r.student_id = :id
          ORDER BY r.request_id DESC LIMIT 1"; 

$stmt_req = $conn->prepare($query);
$stmt_req->execute(['id' => $student_id]);
$last_request = $stmt_req->fetch();

// 4. ดึงผลการนิเทศล่าสุดของนิสิต (เฉพาะคำร้องที่ไม่ได้ถูกยกเลิก status_id != 9)
$last_supervision = null;
try {
    $stmt_sp = $conn->prepare("
        SELECT sp.*, c.company_name
        FROM supervisions sp
        INNER JOIN internship_requests r ON sp.request_id = r.request_id
        LEFT JOIN companies c ON r.company_id = c.company_id
        WHERE r.student_id = :id
          AND r.status_id != 9
        ORDER BY sp.supervision_date DESC, sp.supervision_id DESC
        LIMIT 1
    ");
    $stmt_sp->execute(['id' => $student_id]);
    $last_supervision = $stmt_sp->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $last_supervision = null;
}

function getSupervisionLevelBadge($level) {
    switch ($level) {
        case 'ดีมาก': return 'bg-primary';
        case 'ดี': return 'bg-success';
        case 'ปานกลาง': return 'bg-warning text-dark';
        case 'พอใช้': return 'bg-info text-dark';
        case 'ควรปรับปรุง': return 'bg-danger';
        default: return 'bg-secondary';
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard นักศึกษา/นิสิต</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { 
            font-family: 'Prompt', sans-serif; 
            background-color: #f8f9fa; 
        }
        .sidebar { 
            background: #931e1e; 
            min-height: 100vh; 
            color: white; 
            position: sticky; 
            top: 0; 
        }
        .nav-link { 
            color: rgba(255,255,255,0.8); 
            margin-bottom: 10px; 
            border-radius: 10px; 
            transition: 0.3s; 
        }
        .nav-link:hover, .nav-link.active { 
            color: white; 
            background: rgba(255,255,255,0.1); 
        }
        .card-custom { 
            border: none; 
            border-radius: 15px; 
            box-shadow: 0 4px 12px rgba(0,0,0,0.05); 
            transition: 0.3s; 
            background: white; 
        }
        .welcome-section { 
            background: white; 
            padding: 25px; 
            border-radius: 15px; 
            border-left: 5px solid #931e1e; 
        }
        .btn-swu { 
            background: #931e1e; 
            color: white; 
            border-radius: 25px; 
            border: none; 
            transition: 0.3s; 
        }
        .btn-swu:hover { 
            background: #7a1818; 
            color: white; 
            transform: scale(1.02); 
        }

        /* ปรับแต่งสำหรับ Mobile */
        @media (max-width: 767.98px) {
            .sidebar { 
                display: none; 
            }
            .welcome-section { 
                text-align: center; 
            }
            .welcome-section .d-flex { 
                flex-direction: column; 
                gap: 15px; 
            }
            .btn-swu { 
                width: 100%; 
            }
        }
    </style>
</head>
<body>
 <!-- nav bar -->
<nav class="navbar navbar-dark bg-danger d-md-none p-3 shadow-sm" style="background: #931e1e !important;">
    <div class="container-fluid">
        <span class="navbar-brand fw-bold">Internship Portal</span>
        <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
            <span class="navbar-toggler-icon"></span>
        </button>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <nav class="col-md-3 col-lg-2 d-none d-md-block sidebar p-4 shadow">
            <div class="text-center mb-4">
                <img src="/TLA_internships/img/student.png" width="70" class="bg-white rounded-circle p-0 mb-3">
                <h5 class="fw-bold mb-1">COOP MANAGEMENT</h5>
                <p class="mb-0">Student Panel</p>
            </div>
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link active" href="index.php"><i class="bi bi-house-door me-2"></i> หน้าแรก</a></li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?= $last_request ? 'view_detail.php?id='.$last_request['request_id'] : '#' ?>">
                        <i class="bi bi-file-earmark-plus me-2"></i> คำร้องของฉัน
                    </a>
                </li>
                <li class="nav-item"><a class="nav-link" href="view_status.php"><i class="bi bi-search me-2"></i> ติดตามสถานะ</a></li>
                <li class="nav-item"><a class="nav-link" href="supervision.php"><i class="bi bi-journal-check me-2"></i> ผลการนิเทศ</a></li>
                <li class="nav-item mt-5"><a class="nav-link text-warning" href="../logout.php"><i class="bi bi-box-arrow-left me-2"></i> ออกจากระบบ</a></li>
            </ul>
        </nav>

        <div class="offcanvas offcanvas-start bg-danger text-white d-md-none" tabindex="-1" id="mobileSidebar" style="background: #931e1e !important; width: 280px;">
            <div class="offcanvas-header border-bottom border-white border-opacity-25">
                <h5 class="offcanvas-title fw-bold">เมนูหลัก</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
            </div>
            <div class="offcanvas-body">
                <ul class="nav flex-column">
                    <li class="nav-item"><a class="nav-link text-white" href="index.php"><i class="bi bi-house-door me-2"></i> หน้าแรก</a></li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $last_request ? 'view_detail.php?id='.$last_request['request_id'] : '#' ?>">
                            <i class="bi bi-file-earmark-plus me-2"></i> คำร้องของฉัน
                        </a>
                    </li>
                    <li class="nav-item"><a class="nav-link text-white" href="view_status.php"><i class="bi bi-search me-2"></i> ติดตามสถานะ</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="supervision.php"><i class="bi bi-journal-check me-2"></i> ผลการนิเทศ</a></li>
                    <li class="nav-item mt-4"><a class="nav-link text-warning" href="../logout.php"><i class="bi bi-box-arrow-left me-2"></i> ออกจากระบบ</a></li>
                </ul>
            </div>
        </div>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <div class="welcome-section shadow-sm mb-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="fw-bold h4">สวัสดีคุณ, <?php echo htmlspecialchars($user['fullname']); ?></h2>
                        <p class="text-muted mb-0 small">ระบบจัดการการสหกิจศึกษา</p>
                    </div>
                    <a href="internship_apply.php" class="btn btn-swu py-2 px-4 shadow-sm">
                        <i class="bi bi-plus-circle me-2"></i> ยื่นคำร้องขอฝึกงาน
                    </a>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-12 col-lg-4">
                    <div class="card card-custom p-4">
                        <h5 class="fw-bold mb-4 text-danger border-bottom pb-2"><i class="bi bi-person-badge me-2"></i> ข้อมูลส่วนตัว</h5>
                        <div class="mb-3">
                            <small class="text-muted d-block">รหัสนิสิต</small>
                            <span class="fw-bold fs-5 text-dark"><?php echo htmlspecialchars($user['student_id']); ?></span>
                        </div>
                        <div class="mb-3">
                            <small class="text-muted d-block">สาขาวิชา</small>
                            <span class="text-dark"><?php echo htmlspecialchars($user['major']); ?></span>
                        </div>
                        <div>
                            <small class="text-muted d-block">ชั้นปีที่</small>
                            <span class="badge bg-secondary">ปี <?php echo htmlspecialchars($user['year_level']); ?></span>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-8">
                    <div class="card card-custom p-4 mb-4">
                        <h5 class="fw-bold mb-4 text-danger border-bottom pb-2"><i class="bi bi-info-circle me-2"></i> สถานะคำร้องล่าสุด</h5>

                        <?php if($last_request): ?>
                            <div class="p-3 border rounded-4 bg-light shadow-sm">
                                <div class="row align-items-center g-3">
                                    <div class="col-12 col-md-7">
                                        <h5 class="fw-bold text-dark mb-1">
                                            <?php echo htmlspecialchars($last_request['company_name']); ?>
                                        </h5>
                                        <p class="text-muted mb-2">
                                            <i class="bi bi-briefcase me-1"></i> <?php echo htmlspecialchars($last_request['position_title']); ?>
                                        </p>
                                        <small class="text-muted">
                                            <i class="bi bi-calendar-event me-1"></i> ส่งเมื่อ: <?php echo date('d/m/Y', strtotime($last_request['request_date'])); ?>
                                        </small>
                                    </div>
                                    <div class="col-12 col-md-5">
                                        <?php 
                                            $st_id = (int)($last_request['status_id'] ?? 0);
                                            $st_name = (string)($last_request['status_name'] ?? '');

                                            $bg_color = '#6c757d'; 
                                            $text_color = '#ffffff';

                                            if ($st_id === 4 || strpos($st_name, 'เสร็จสิ้น') !== false) {
                                                $bg_color = '#198754';
                                                $text_color = '#ffffff';
                                            } elseif ($st_id === 3 || strpos($st_name, 'ออกหนังสือส่งตัว') !== false) {
                                                $bg_color = '#0dcaf0';
                                                $text_color = '#000000';
                                            } elseif (strpos($st_name, 'รอ') !== false) {
                                                $bg_color = '#ffc107'; $text_color = '#000';
                                            } elseif (strpos($st_name, 'อนุมัติ') !== false && strpos($st_name, 'ไม่') === false) {
                                                $bg_color = '#198754';
                                            } elseif (strpos($st_name, 'ไม่ผ่าน') !== false || strpos($st_name, 'ยกเลิก') !== false) {
                                                $bg_color = '#dc3545';
                                            }
                                        ?>
                                        <div class="badge rounded-pill p-3 fs-6 w-100 text-center shadow-sm" 
                                             style="background-color: <?php echo $bg_color; ?>; color: <?php echo $text_color; ?>; white-space: normal;">
                                            <?php echo htmlspecialchars($last_request['status_name']); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="bi bi-file-earmark-text text-muted" style="font-size: 3rem;"></i>
                                <p class="text-muted mt-3">คุณยังไม่ได้ยื่นคำร้องขอฝึกงาน</p>
                                <a href="internship_apply.php" class="btn btn-outline-danger rounded-pill px-4">เริ่มยื่นคำร้องทันที</a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="card card-custom p-4">
                        <h5 class="fw-bold mb-4 text-danger border-bottom pb-2"><i class="bi bi-journal-check me-2"></i> ผลการนิเทศ</h5>

                        <?php if ($last_supervision): ?>
                            <?php
                                $sp_status = $last_supervision['supervision_status'] ?? '';
                                $is_done = ($sp_status === 'completed' || $sp_status === 'ดำเนินการนิเทศแล้ว');
                                $sp_level = $last_supervision['evaluation_level'] ?? '-';
                            ?>
                            <div class="p-3 border rounded-4 bg-light shadow-sm">
                                <div class="row align-items-center g-3">
                                    <div class="col-12 col-md-7">
                                        <div class="mb-1">
                                            <span class="badge rounded-pill px-3 py-1 <?= $is_done ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' ?>">
                                                <?= htmlspecialchars($is_done ? 'ดำเนินการนิเทศแล้ว' : 'รอผลการนิเทศ', ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </div>
                                        <h6 class="fw-bold text-dark mb-1">
                                            <?= htmlspecialchars((string)($last_supervision['company_name'] ?? 'สถานประกอบการ'), ENT_QUOTES, 'UTF-8') ?>
                                        </h6>
                                        <small class="text-muted d-block">
                                            <i class="bi bi-person-check me-1"></i> ผู้นิเทศ: <?= htmlspecialchars((string)($last_supervision['supervisor_name'] ?: '-'), ENT_QUOTES, 'UTF-8') ?>
                                        </small>
                                        <small class="text-muted">
                                            <i class="bi bi-calendar-check me-1"></i> วันที่นิเทศ: <?= !empty($last_supervision['supervision_date']) ? date('d/m/Y', strtotime($last_supervision['supervision_date'])) : '-' ?>
                                        </small>
                                    </div>
                                    <div class="col-12 col-md-5 text-md-end">
                                        <div class="small text-muted">คะแนนรวมการนิเทศ</div>
                                        <div class="fs-4 fw-bold mb-1" style="color: #931e1e;">
                                            <?= htmlspecialchars((string)($last_supervision['total_score'] ?? 0), ENT_QUOTES, 'UTF-8') ?> <span class="fs-6 fw-normal text-dark">/ 100</span>
                                        </div>
                                        <div class="mb-2">
                                            <span class="badge rounded-pill px-3 py-1 <?= getSupervisionLevelBadge($sp_level) ?>">
                                                ระดับผล: <?= htmlspecialchars($sp_level, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </div>
                                        <a href="supervision.php" class="btn btn-outline-danger rounded-pill px-4 py-1 fs-6">ดูรายละเอียดเพิ่มเติม</a>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="p-3 border rounded-4 bg-light d-flex flex-wrap justify-content-between align-items-center gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <i class="bi bi-clipboard-check text-muted fs-2"></i>
                                    <div>
                                        <div class="fw-semibold text-dark">สถานะการนิเทศ: รอผลการประเมิน</div>
                                        <div class="small text-muted">เมื่ออาจารย์ผู้นิเทศบันทึกผลแล้ว คะแนนรวมและระดับผลจะแสดงที่นี่</div>
                                    </div>
                                </div>
                                <a href="supervision.php" class="btn btn-outline-danger rounded-pill px-4 py-1 fs-6">ดูรายละเอียดเพิ่มเติม</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>