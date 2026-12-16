<?php
session_start();
include('../../includes/db_connect.php');

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'teacher' && $_SESSION['role'] !== 'staff')) {
    header("Location: ../../login.php");
    exit();
}

$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$records = [];
$error_db = "";

$stats = [
    'total_approved' => 0,
    'completed_internship' => 0,
    'waiting_supervision' => 0,
    'supervised' => 0
];

try {
    $sql = "
        SELECT 
            r.request_id,
            r.student_id,
            r.company_id,
            r.position_title,
            r.start_date,
            r.end_date,
            r.request_document,
            r.status_id,
            s.fullname AS student_name,
            c.company_name,
            c.company_address,
            c.contact_person,
            sp.supervision_id,
            sp.supervision_date,
            sp.supervision_type,
            sp.supervisor_name,
            sp.supervision_status,
            sp.supervision_note
        FROM internship_requests r
        LEFT JOIN students s ON r.student_id = s.student_id
        LEFT JOIN companies c ON r.company_id = c.company_id
        LEFT JOIN supervisions sp ON sp.supervision_id = (
            SELECT sp2.supervision_id
            FROM supervisions sp2
            WHERE sp2.request_id = r.request_id
            ORDER BY sp2.supervision_date DESC, sp2.supervision_id DESC
            LIMIT 1
        )
        WHERE r.status_id IN (3, 4)
    ";

    $params = [];
    if ($search !== '') {
        $sql .= " AND (r.student_id LIKE :search OR s.fullname LIKE :search OR c.company_name LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }

    $sql .= " ORDER BY r.request_id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $allRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $today = date('Y-m-d');
    foreach ($allRows as $row) {
        $isInternshipFinished = (!empty($row['end_date']) && $row['end_date'] <= $today);
        $isSupervised = (!empty($row['supervision_id']) && $row['supervision_status'] === 'completed');

        $stats['total_approved']++;
        if ($isInternshipFinished) {
            $stats['completed_internship']++;
        }
        if ($isSupervised) {
            $stats['supervised']++;
        } else {
            $stats['waiting_supervision']++;
        }

        $row['is_internship_finished'] = $isInternshipFinished;
        $row['is_supervised'] = $isSupervised;

        if (
            $filter === 'all' ||
            ($filter === 'completed_internship' && $isInternshipFinished) ||
            ($filter === 'waiting_supervision' && !$isSupervised) ||
            ($filter === 'supervised' && $isSupervised)
        ) {
            $records[] = $row;
        }
    }
} catch (PDOException $e) {
    $error_db = "เกิดข้อผิดพลาดในการดึงข้อมูล: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>การนิเทศและสถานะการฝึกงาน | Teacher Dashboard | TLA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #f8f9fa; }
        .sidebar { background: #931e1e; min-height: 100vh; color: white; position: sticky; top: 0; }
        .nav-link { color: rgba(255,255,255,0.8); margin-bottom: 10px; border-radius: 10px; transition: 0.3s; }
        .nav-link:hover, .nav-link.active { color: white; background: rgba(255,255,255,0.15); }
        .card-custom { border: none; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .welcome-section { background: white; padding: 24px; border-radius: 15px; border-left: 5px solid #931e1e; }
        .stat-card { border-radius: 15px; padding: 18px 20px; color: #fff; text-decoration: none; display: block; transition: 0.2s; }
        .stat-card:hover { transform: translateY(-2px); color: #fff; }
        @media (max-width: 767.98px) { .sidebar { display: none; } }
    </style>
</head>
<body>

<nav class="navbar navbar-dark d-md-none p-3 shadow-sm" style="background: #931e1e;">
    <div class="container-fluid">
        <span class="navbar-brand fw-bold">Teacher Panel</span>
        <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
            <span class="navbar-toggler-icon"></span>
        </button>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <nav class="col-md-3 col-lg-2 d-none d-md-block sidebar p-4 shadow">
            <div class="text-center mb-4">
                <img src="/TLA_internships/img/teacher.png" width="70" class="bg-white rounded-circle p-0 mb-2">
                <h5 class="fw-bold mb-0">COOP MANAGEMENT</h5>
                <small class="text-white-50">Teacher Panel</small>
            </div>
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="bi bi-house-door me-2"></i> หน้าแรก</a></li>
                <li class="nav-item"><a class="nav-link" href="view_all.php"><i class="bi bi-card-list me-2"></i> ดูคำขอทั้งหมด</a></li>
                <li class="nav-item"><a class="nav-link active" href="supervision.php"><i class="bi bi-journal-check me-2"></i> การนิเทศ</a></li>
                <li class="nav-item mt-5"><a class="nav-link text-warning" href="../../logout.php"><i class="bi bi-box-arrow-left me-2"></i> ออกจากระบบ</a></li>
            </ul>
        </nav>

        <div class="offcanvas offcanvas-start text-white d-md-none" tabindex="-1" id="mobileSidebar" style="background: #931e1e; width: 280px;">
            <div class="offcanvas-header border-bottom border-white border-opacity-25">
                <h5 class="offcanvas-title fw-bold">เมนูจัดการ</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
            </div>
            <div class="offcanvas-body">
                <ul class="nav flex-column">
                    <li class="nav-item"><a class="nav-link" href="index.php"><i class="bi bi-house-door me-2"></i> หน้าแรก</a></li>
                    <li class="nav-item"><a class="nav-link" href="view_all.php"><i class="bi bi-card-list me-2"></i> ดูคำขอทั้งหมด</a></li>
                    <li class="nav-item"><a class="nav-link active" href="supervision.php"><i class="bi bi-journal-check me-2"></i> การนิเทศ</a></li>
                    <li class="nav-item mt-4"><a class="nav-link text-warning" href="../../logout.php"><i class="bi bi-box-arrow-left me-2"></i> ออกจากระบบ</a></li>
                </ul>
            </div>
        </div>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <div class="welcome-section shadow-sm mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h2 class="fw-bold h4 mb-1">ติดตามสถานะการฝึกงานและการนิเทศ</h2>
                    <p class="text-muted mb-0 small">เช็กผู้ที่เสร็จสิ้นสหกิจศึกษา รายชื่อที่รอผลการนิเทศ และดำเนินการนิเทศแล้ว</p>
                </div>
                <a href="save_supervision.php" class="btn btn-danger rounded-pill px-4 fw-semibold">
                    <i class="bi bi-plus-circle me-1"></i> ไปหน้าบันทึกผลการนิเทศ
                </a>
            </div>

            <?php if ($error_db !== ""): ?>
                <div class="alert alert-warning rounded-3"><?= htmlspecialchars($error_db) ?></div>
            <?php endif; ?>

            <div class="row g-3 mb-4">
                <div class="col-6 col-lg-3">
                    <a href="supervision.php?filter=all" class="stat-card bg-dark shadow-sm">
                        <div class="small opacity-75">นิสิตที่อนุมัติแล้ว</div>
                        <div class="fs-3 fw-bold"><?= $stats['total_approved'] ?> <span class="fs-6 fw-normal">ราย</span></div>
                    </a>
                </div>
                <div class="col-6 col-lg-3">
                    <a href="supervision.php?filter=completed_internship" class="stat-card bg-primary shadow-sm">
                        <div class="small opacity-75">เสร็จสิ้นสหกิจศึกษา</div>
                        <div class="fs-3 fw-bold"><?= $stats['completed_internship'] ?> <span class="fs-6 fw-normal">ราย</span></div>
                    </a>
                </div>
                <div class="col-6 col-lg-3">
                    <a href="supervision.php?filter=waiting_supervision" class="stat-card bg-warning text-dark shadow-sm">
                        <div class="small opacity-75">รอผลการนิเทศ</div>
                        <div class="fs-3 fw-bold"><?= $stats['waiting_supervision'] ?> <span class="fs-6 fw-normal">ราย</span></div>
                    </a>
                </div>
                <div class="col-6 col-lg-3">
                    <a href="supervision.php?filter=supervised" class="stat-card bg-success shadow-sm">
                        <div class="small opacity-75">ดำเนินการนิเทศแล้ว</div>
                        <div class="fs-3 fw-bold"><?= $stats['supervised'] ?> <span class="fs-6 fw-normal">ราย</span></div>
                    </a>
                </div>
            </div>

            <div class="card card-custom bg-white p-3 mb-4">
                <form method="GET" class="row g-2 align-items-center">
                    <div class="col-md-5">
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="ค้นหารหัสนิสิต, ชื่อ หรือสถานประกอบการ...">
                    </div>
                    <div class="col-md-4">
                        <select name="filter" class="form-select">
                            <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>แสดงทั้งหมด</option>
                            <option value="completed_internship" <?= $filter === 'completed_internship' ? 'selected' : '' ?>>เสร็จสิ้นสหกิจศึกษา</option>
                            <option value="waiting_supervision" <?= $filter === 'waiting_supervision' ? 'selected' : '' ?>>รอผลการนิเทศ</option>
                            <option value="supervised" <?= $filter === 'supervised' ? 'selected' : '' ?>>ดำเนินการนิเทศแล้ว</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-dark w-100 rounded-3"><i class="bi bi-search me-1"></i> ค้นหา</button>
                        <a href="supervision.php" class="btn btn-outline-secondary rounded-3">ล้าง</a>
                    </div>
                </form>
            </div>

            <div class="card card-custom bg-white overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="min-width: 880px;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">รหัสนิสิต</th>
                                <th>ชื่อ-นามสกุล</th>
                                <th>สถานประกอบการ</th>
                                <th>สถานะการฝึกงาน</th>
                                <th>สถานะการนิเทศ</th>
                                <th class="text-end pe-4">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($records) > 0): ?>
                                <?php foreach ($records as $r): ?>
                                    <?php $payload = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                                    <tr>
                                        <td class="ps-4 fw-bold"><?= htmlspecialchars($r['student_id']) ?></td>
                                        <td><?= htmlspecialchars($r['student_name'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($r['company_name'] ?? '-') ?></td>
                                        <td>
                                            <?php if ($r['is_internship_finished']): ?>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2">
                                                    <i class="bi bi-check2-circle me-1"></i> ฝึกงานเสร็จแล้ว
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary-subtle text-secondary border rounded-pill px-3 py-2">
                                                    กำลังฝึกงาน
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($r['is_supervised']): ?>
                                                <span class="badge bg-success rounded-pill px-3 py-2">
                                                    <i class="bi bi-patch-check me-1"></i> ดำเนินการนิเทศแล้ว
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark rounded-pill px-3 py-2">
                                                    <i class="bi bi-hourglass-split me-1"></i> รอผลการนิเทศ
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick='showDetail(<?= $payload ?>)'>
                                                <i class="bi bi-eye me-1"></i> ดูรายละเอียด
                                            </button>
                                            <?php if (in_array((int)($r['status_id'] ?? 0), [3, 4], true)): ?>
                                                <a href="save_supervision.php?request_id=<?= urlencode($r['request_id']) ?>" class="btn btn-sm btn-danger rounded-pill px-3">
                                                    <i class="bi bi-pencil-square me-1"></i> <?= $r['is_supervised'] ? 'แก้ไขผล' : 'บันทึกผล' ?>
                                                </a>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" disabled title="ต้องอนุมัติคำร้องก่อนจึงจะบันทึกผลได้">
                                                    <i class="bi bi-lock-fill me-1"></i> รออนุมัติ
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">ไม่พบข้อมูลตามเงื่อนไขที่เลือก</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 overflow-hidden">
            <div class="modal-header text-white" style="background: #931e1e;">
                <h5 class="modal-title fw-bold"><i class="bi bi-file-text me-2"></i> รายละเอียดการฝึกงานและการนิเทศ</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="detailModalContent"></div>
            <div class="modal-footer">
                <a id="goSaveSupervisionBtn" href="save_supervision.php" class="btn btn-danger rounded-pill px-4">
                    <i class="bi bi-pencil-square me-1"></i> ไปหน้าบันทึกผลการนิเทศ
                </a>
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">ปิด</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showDetail(item) {
    document.getElementById('goSaveSupervisionBtn').href = 'save_supervision.php?request_id=' + encodeURIComponent(item.request_id);

    const docHtml = item.request_document
        ? `<a href="../../uploads/${encodeURIComponent(item.request_document)}" target="_blank" class="btn btn-sm btn-outline-primary mt-1">
               <i class="bi bi-file-earmark-pdf me-1"></i> เปิดดูไฟล์ (${item.request_document})
           </a>`
        : `<span class="text-muted small">ไม่มีไฟล์แนบ</span>`;

    document.getElementById('detailModalContent').innerHTML = `
        <div class="row g-3">
            <div class="col-md-6">
                <div class="p-3 bg-light rounded-3 h-100">
                    <div class="small text-muted fw-bold mb-1">ข้อมูลนิสิต</div>
                    <div class="fw-bold">${item.student_id || '-'} — ${item.student_name || '-'}</div>
                    <div class="small mt-2"><strong>ตำแหน่งงาน:</strong> ${item.position_title || '-'}</div>
                    <div class="small mt-1"><strong>ช่วงเวลาฝึกงาน:</strong> ${item.start_date || '-'} ถึง ${item.end_date || '-'}</div>
                    <div class="mt-2">${docHtml}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 bg-light rounded-3 h-100">
                    <div class="small text-muted fw-bold mb-1">ข้อมูลสถานประกอบการ</div>
                    <div class="fw-bold">${item.company_name || '-'}</div>
                    <div class="small mt-2"><strong>ที่อยู่:</strong> ${item.company_address || '-'}</div>
                    <div class="small mt-1"><strong>ผู้ประสานงาน:</strong> ${item.contact_person || '-'}</div>
                </div>
            </div>
            <div class="col-12">
                <div class="p-3 border rounded-3">
                    <div class="fw-bold text-danger mb-2">ผลการนิเทศล่าสุด</div>
                    <div class="row small g-2">
                        <div class="col-md-4"><strong>วันที่นิเทศ:</strong> ${item.supervision_date || 'ยังไม่บันทึก'}</div>
                        <div class="col-md-4"><strong>รูปแบบ:</strong> ${item.supervision_type || '-'}</div>
                        <div class="col-md-4"><strong>ผู้นิเทศ:</strong> ${item.supervisor_name || '-'}</div>
                        <div class="col-12 mt-2"><strong>บันทึก/ข้อเสนอแนะ:</strong><br>${item.supervision_note || 'ยังไม่มีบันทึกผลการนิเทศ'}</div>
                    </div>
                </div>
            </div>
        </div>
    `;

    new bootstrap.Modal(document.getElementById('detailModal')).show();
}
</script>
</body>
</html>