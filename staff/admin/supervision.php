<?php
session_start();
include('../../includes/db_connect.php');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'staff', 'teacher'])) {
    header("Location: ../../login.php");
    exit();
}

$filter_level = $_GET['level'] ?? '';
$filter_status = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');

$supervisions = [];
$stats = [
    'total_records' => 0,
    'pending_count' => 0,
    'completed_count' => 0
];

function getLevelBadgeClass($level) {
    switch ($level) {
        case 'ดีมาก':
            return 'bg-primary';
        case 'ดี':
            return 'bg-success';
        case 'ปานกลาง':
            return 'bg-warning text-dark';
        case 'พอใช้':
            return 'bg-info text-dark';
        case 'ควรปรับปรุง':
            return 'bg-danger';
        default:
            return 'bg-secondary';
    }
}

function getStatusLabel($status) {
    switch ($status) {
        case 'completed':
        case 'ดำเนินการนิเทศแล้ว':
            return ['ดำเนินการนิเทศแล้ว', 'bg-success-subtle text-success border border-success-subtle'];
        case 'pending':
        case 'รอผลการนิเทศ':
        default:
            return ['รอผลการนิเทศ', 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'];
    }
}

function formatSupervisionType($type) {
    if ($type === 'online' || $type === 'ออนไลน์' || $type === 'ออนไลน์ (Online)') {
        return 'ออนไลน์ (Online)';
    }
    return $type ?: 'ออนไลน์ (Online)';
}

try {
    $sql = "
        SELECT
            sp.*,
            r.student_id,
            r.position_title,
            s.fullname AS student_name,
            c.company_name
        FROM supervisions sp
        LEFT JOIN internship_requests r ON sp.request_id = r.request_id
        LEFT JOIN students s ON r.student_id = s.student_id
        LEFT JOIN companies c ON r.company_id = c.company_id
        WHERE 1=1
    ";
    $params = [];

    if ($filter_level !== '') {
        $sql .= " AND sp.evaluation_level = :level";
        $params[':level'] = $filter_level;
    }

    if ($filter_status !== '') {
        $sql .= " AND sp.supervision_status = :status";
        $params[':status'] = $filter_status;
    }

    if ($search !== '') {
        $sql .= " AND (
            r.student_id LIKE :q
            OR s.fullname LIKE :q
            OR c.company_name LIKE :q
            OR sp.supervisor_name LIKE :q
        )";
        $params[':q'] = '%' . $search . '%';
    }

    $sql .= " ORDER BY sp.supervision_date DESC, sp.supervision_id DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $supervisions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt_all = $conn->query("SELECT supervision_status FROM supervisions");
    $all_rows = $stmt_all->fetchAll(PDO::FETCH_ASSOC);
    $stats['total_records'] = count($all_rows);

    foreach ($all_rows as $row) {
        $st = $row['supervision_status'] ?? '';
        if ($st === 'completed' || $st === 'ดำเนินการนิเทศแล้ว') {
            $stats['completed_count']++;
        } else {
            $stats['pending_count']++;
        }
    }
} catch (PDOException $e) {
    $supervisions = [];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ติดตามและสรุปผลการนิเทศ | Admin Dashboard | TLA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #f6f7f9; }
        .card-custom { border: none; border-radius: 18px; box-shadow: 0 6px 20px rgba(0,0,0,0.05); }
        .header-bar { background: #931e1e; color: #fff; border-radius: 18px 18px 0 0; }
        .stat-card { border: none; border-radius: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.04); }
    </style>
</head>
<body>
<div class="container py-4 py-md-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <a href="index.php" class="btn btn-outline-secondary rounded-pill px-4">
            <i class="bi bi-arrow-left me-1"></i> กลับหน้า Dashboard
        </a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card stat-card bg-white p-3 h-100">
                <div class="small text-muted">รายการนิเทศทั้งหมด</div>
                <div class="fs-3 fw-bold" style="color: #931e1e;"><?= (int)$stats['total_records'] ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card bg-white p-3 h-100">
                <div class="small text-muted">รอผลการนิเทศ</div>
                <div class="fs-3 fw-bold text-warning"><?= (int)$stats['pending_count'] ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card bg-white p-3 h-100">
                <div class="small text-muted">ดำเนินการนิเทศแล้ว</div>
                <div class="fs-3 fw-bold text-success"><?= (int)$stats['completed_count'] ?></div>
            </div>
        </div>
    </div>

    <div class="card card-custom bg-white overflow-hidden">
        <div class="header-bar p-4">
            <h4 class="fw-bold mb-1"><i class="bi bi-clipboard-data me-2"></i> รายการติดตามและสรุปผลการนิเทศสหกิจศึกษา</h4>
            <p class="mb-0 small opacity-75">ตรวจสอบสถานะการนิเทศ คะแนนรวม 100 คะแนน ระดับผล และข้อเสนอแนะรายบุคคล</p>
        </div>

        <div class="card-body p-4">
            <form method="GET" action="supervision.php" class="row g-2 mb-4">
                <div class="col-md-4">
                    <input type="text" name="q" class="form-control" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="ค้นหารหัสนิสิต / ชื่อ / สถานประกอบการ / อาจารย์...">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">-- สถานะทั้งหมด --</option>
                        <option value="pending" <?= $filter_status === 'pending' ? 'selected' : '' ?>>รอผลการนิเทศ</option>
                        <option value="completed" <?= $filter_status === 'completed' ? 'selected' : '' ?>>ดำเนินการนิเทศแล้ว</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="level" class="form-select">
                        <option value="">-- ระดับผลทั้งหมด --</option>
                        <option value="ดีมาก" <?= $filter_level === 'ดีมาก' ? 'selected' : '' ?>>ดีมาก</option>
                        <option value="ดี" <?= $filter_level === 'ดี' ? 'selected' : '' ?>>ดี</option>
                        <option value="ปานกลาง" <?= $filter_level === 'ปานกลาง' ? 'selected' : '' ?>>ปานกลาง</option>
                        <option value="พอใช้" <?= $filter_level === 'พอใช้' ? 'selected' : '' ?>>พอใช้</option>
                        <option value="ควรปรับปรุง" <?= $filter_level === 'ควรปรับปรุง' ? 'selected' : '' ?>>ควรปรับปรุง</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-dark w-100 rounded-3">กรอง</button>
                    <a href="supervision.php" class="btn btn-outline-secondary rounded-3">ล้าง</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="min-width: 900px;">
                    <thead class="table-light">
                        <tr>
                            <th>วันที่นิเทศ</th>
                            <th>นิสิต</th>
                            <th>สถานประกอบการ</th>
                            <th>อาจารย์ผู้นิเทศ</th>
                            <th>สถานะ</th>
                            <th class="text-center">คะแนนรวม</th>
                            <th class="text-center">ระดับผล</th>
                            <th class="text-end">รายละเอียด</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($supervisions) > 0): ?>
                            <?php foreach ($supervisions as $sp): ?>
                                <?php [$stLabel, $stClass] = getStatusLabel($sp['supervision_status'] ?? ''); ?>
                                <?php $lvl = $sp['evaluation_level'] ?? '-'; ?>
                                <tr>
                                    <td><?= !empty($sp['supervision_date']) ? date('d/m/Y', strtotime($sp['supervision_date'])) : '-' ?></td>
                                    <td>
                                        <div class="fw-bold"><?= htmlspecialchars($sp['student_name'] ?? '-', ENT_QUOTES, 'UTF-8') ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars($sp['student_id'] ?? '-', ENT_QUOTES, 'UTF-8') ?></div>
                                    </td>
                                    <td>
                                        <div><?= htmlspecialchars($sp['company_name'] ?? '-', ENT_QUOTES, 'UTF-8') ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars($sp['position_title'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                                    </td>
                                    <td><?= htmlspecialchars($sp['supervisor_name'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><span class="badge rounded-pill px-3 py-2 <?= $stClass ?>"><?= htmlspecialchars($stLabel, ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td class="text-center fw-bold" style="color: #931e1e;"><?= htmlspecialchars((string)($sp['total_score'] ?? 0), ENT_QUOTES, 'UTF-8') ?> / 100</td>
                                    <td class="text-center"><span class="badge rounded-pill px-3 py-1 <?= getLevelBadgeClass($lvl) ?>"><?= htmlspecialchars($lvl, ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td class="text-end">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger rounded-pill px-3 view-detail-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#detailModal"
                                            data-student="<?= htmlspecialchars(($sp['student_id'] ?? '') . ' - ' . ($sp['student_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>"
                                            data-company="<?= htmlspecialchars($sp['company_name'] ?? '-', ENT_QUOTES, 'UTF-8') ?>"
                                            data-date="<?= htmlspecialchars(!empty($sp['supervision_date']) ? date('d/m/Y', strtotime($sp['supervision_date'])) : '-', ENT_QUOTES, 'UTF-8') ?>"
                                            data-type="<?= htmlspecialchars(formatSupervisionType($sp['supervision_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                            data-supervisor="<?= htmlspecialchars($sp['supervisor_name'] ?: '-', ENT_QUOTES, 'UTF-8') ?>"
                                            data-total="<?= htmlspecialchars((string)($sp['total_score'] ?? 0), ENT_QUOTES, 'UTF-8') ?>"
                                            data-level="<?= htmlspecialchars($lvl, ENT_QUOTES, 'UTF-8') ?>"
                                            data-k="<?= htmlspecialchars((string)($sp['score_knowledge'] ?? 0), ENT_QUOTES, 'UTF-8') ?>"
                                            data-w="<?= htmlspecialchars((string)($sp['score_work'] ?? 0), ENT_QUOTES, 'UTF-8') ?>"
                                            data-d="<?= htmlspecialchars((string)($sp['score_discipline'] ?? 0), ENT_QUOTES, 'UTF-8') ?>"
                                            data-c="<?= htmlspecialchars((string)($sp['score_communication'] ?? 0), ENT_QUOTES, 'UTF-8') ?>"
                                            data-a="<?= htmlspecialchars((string)($sp['score_adaptation'] ?? 0), ENT_QUOTES, 'UTF-8') ?>"
                                            data-note="<?= htmlspecialchars($sp['supervision_note'] ?: '-', ENT_QUOTES, 'UTF-8') ?>"
                                        >
                                            ดูผล
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">ไม่พบข้อมูลผลการนิเทศตามเงื่อนไขที่เลือก</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4">
            <div class="modal-header" style="background: #931e1e; color: #fff;">
                <h5 class="modal-title fw-bold">รายละเอียดผลการนิเทศ</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-2 small mb-3">
                    <div class="col-md-6"><strong>นิสิต:</strong> <span id="mStudent"></span></div>
                    <div class="col-md-6"><strong>สถานประกอบการ:</strong> <span id="mCompany"></span></div>
                    <div class="col-md-4"><strong>วันที่นิเทศ:</strong> <span id="mDate"></span></div>
                    <div class="col-md-4"><strong>รูปแบบ:</strong> <span id="mType"></span></div>
                    <div class="col-md-4"><strong>ผู้นิเทศ:</strong> <span id="mSupervisor"></span></div>
                </div>

                <div class="p-3 rounded-3 mb-3 bg-light d-flex justify-content-between align-items-center">
                    <div><strong>คะแนนรวม:</strong> <span class="fs-5 fw-bold text-danger" id="mTotal"></span> / 100</div>
                    <div><strong>ระดับผล:</strong> <span class="badge bg-success fs-6 px-3 py-1 rounded-pill" id="mLevel"></span></div>
                </div>

                <div class="table-responsive border rounded-3 mb-3">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ด้านการประเมิน (เต็ม 20 คะแนน/ด้าน)</th>
                                <th class="text-end">คะแนนที่ได้</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>1. ด้านความรู้และทักษะทางวิชาการ/วิชาชีพ</td><td class="text-end fw-bold" id="mK"></td></tr>
                            <tr><td>2. ด้านการปฏิบัติงานและการแก้ปัญหา</td><td class="text-end fw-bold" id="mW"></td></tr>
                            <tr><td>3. ด้านความรับผิดชอบและวินัยในการทำงาน</td><td class="text-end fw-bold" id="mD"></td></tr>
                            <tr><td>4. ด้านการสื่อสารและมนุษยสัมพันธ์</td><td class="text-end fw-bold" id="mC"></td></tr>
                            <tr><td>5. ด้านบุคลิกภาพและการปรับตัวเข้ากับองค์กร</td><td class="text-end fw-bold" id="mA"></td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="p-3 rounded-3 bg-light small">
                    <strong>ข้อเสนอแนะเพิ่มเติมจากผู้นิเทศ:</strong>
                    <div class="mt-1" id="mNote" style="white-space: pre-line;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function getLevelBadgeClassJs(level) {
    switch (level) {
        case 'ดีมาก': return 'bg-primary';
        case 'ดี': return 'bg-success';
        case 'ปานกลาง': return 'bg-warning text-dark';
        case 'พอใช้': return 'bg-info text-dark';
        case 'ควรปรับปรุง': return 'bg-danger';
        default: return 'bg-secondary';
    }
}

document.querySelectorAll('.view-detail-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('mStudent').textContent = btn.dataset.student;
        document.getElementById('mCompany').textContent = btn.dataset.company;
        document.getElementById('mDate').textContent = btn.dataset.date;
        document.getElementById('mType').textContent = btn.dataset.type;
        document.getElementById('mSupervisor').textContent = btn.dataset.supervisor;
        document.getElementById('mTotal').textContent = btn.dataset.total;

        const levelBadge = document.getElementById('mLevel');
        levelBadge.textContent = btn.dataset.level;
        levelBadge.className = `badge ${getLevelBadgeClassJs(btn.dataset.level)} fs-6 px-3 py-1 rounded-pill`;

        document.getElementById('mK').textContent = btn.dataset.k;
        document.getElementById('mW').textContent = btn.dataset.w;
        document.getElementById('mD').textContent = btn.dataset.d;
        document.getElementById('mC').textContent = btn.dataset.c;
        document.getElementById('mA').textContent = btn.dataset.a;
        document.getElementById('mNote').textContent = btn.dataset.note;
    });
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>