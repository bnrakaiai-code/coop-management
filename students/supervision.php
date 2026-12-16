<?php
session_start();
include('../includes/db_connect.php');

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    header("Location: ../login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$supervisions = [];
$student_info = [
    'student_id' => $student_id,
    'fullname' => $_SESSION['fullname'] ?? 'นิสิต'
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

function getStatusBadge($status) {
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
    $stmt_st = $conn->prepare("SELECT student_id, fullname FROM students WHERE student_id = :student_id LIMIT 1");
    $stmt_st->execute([':student_id' => $student_id]);
    $found_st = $stmt_st->fetch(PDO::FETCH_ASSOC);
    if ($found_st) {
        $student_info = $found_st;
    }

    $sql = "
        SELECT
            sp.*,
            r.student_id,
            r.position_title,
            c.company_name,
            st.fullname AS student_name
        FROM supervisions sp
        INNER JOIN internship_requests r ON sp.request_id = r.request_id
        LEFT JOIN companies c ON r.company_id = c.company_id
        LEFT JOIN students st ON r.student_id = st.student_id
        WHERE r.student_id = :student_id
        ORDER BY sp.supervision_date DESC, sp.supervision_id DESC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':student_id' => $student_id]);
    $supervisions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $supervisions = [];
}

$latest_eval = $supervisions[0] ?? null;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ผลการนิเทศสหกิจศึกษา | Student Dashboard | TLA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #f6f7f9; }
        .card-custom { border: none; border-radius: 18px; box-shadow: 0 6px 20px rgba(0,0,0,0.05); }
        .header-bar { background: #931e1e; color: #fff; border-radius: 18px 18px 0 0; }
        .info-strip { background: #fff; border-radius: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.04); }
        .info-label { font-size: 1rem; font-weight: 700; color: #212529; margin-bottom: 4px; }
        .plain-value { padding-top: 2px; font-size: 1.25rem; font-weight: 400; color: #212529; }
        .status-pill-lg { font-size: 1.05rem !important; font-weight: 400 !important; padding: 0.55rem 1.2rem !important; }
        .eval-box { background: #fff8f8; border: 1px solid #f1c8c8; border-radius: 14px; }
        .chart-card { background: #fff; border: 1px solid #eceff3; border-radius: 14px; }
    </style>
</head>
<body>
<div class="container py-4 py-md-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <a href="index.php" class="btn btn-outline-secondary rounded-pill px-4 py-2 fs-6">
            <i class="bi bi-arrow-left me-1"></i> กลับหน้า Dashboard
        </a>
        <span class="badge rounded-pill px-4 py-2 fs-6" style="background: #931e1e;">แบบรายงานผลการนิเทศสหกิจศึกษา</span>
    </div>

    <div class="info-strip p-4 mb-4">
        <div class="row g-3 align-items-start">
            <div class="col-md-6">
                <div class="info-label">นิสิตผู้รับการนิเทศ</div>
                <div class="plain-value">
                    <?= htmlspecialchars((string)($student_info['student_id'] ?? '-'), ENT_QUOTES, 'UTF-8') ?> —
                    <?= htmlspecialchars((string)($student_info['fullname'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-label">รูปแบบการประเมิน</div>
                <div class="plain-value">
                    <?= htmlspecialchars(formatSupervisionType($latest_eval['supervision_type'] ?? 'online'), ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-label ms-2">สถานะการนิเทศ</div>
                <div class="pt-1">
                    <?php if ($latest_eval): ?>
                        <?php [$latestStLabel, $latestStClass] = getStatusBadge($latest_eval['supervision_status'] ?? ''); ?>
                        <span class="badge rounded-pill status-pill-lg <?= $latestStClass ?>">
                            <?= htmlspecialchars($latestStLabel, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    <?php else: ?>
                        <span class="badge rounded-pill status-pill-lg bg-secondary-subtle text-secondary border">
                            รอผลการประเมิน
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-custom bg-white overflow-hidden">
        <div class="header-bar p-4">
            <h4 class="fw-bold mb-1"><i class="bi bi-journal-check me-2"></i> รายงานและผลการนิเทศสหกิจศึกษา</h4>
            <p class="mb-0 small opacity-75">สรุปผลการประเมินรายด้าน (เต็ม 100 คะแนน) กราฟคะแนนแต่ละด้าน ระดับผล และข้อเสนอแนะ</p>
        </div>

        <div class="card-body p-4 p-md-5">
            <?php if (!empty($supervisions)): ?>
                <?php foreach ($supervisions as $idx => $sp): ?>
                    <?php [$stLabel, $stClass] = getStatusBadge($sp['supervision_status'] ?? ''); ?>
                    <?php $lvl = $sp['evaluation_level'] ?? '-'; ?>
                    <?php $chartId = 'evalChart_' . $idx; ?>
                    <div class="border rounded-4 p-4 mb-4 bg-white shadow-sm">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 pb-3 mb-3 border-bottom">
                            <div>
                                <h5 class="fw-bold mb-1" style="color: #931e1e;">
                                    <?= htmlspecialchars((string)($sp['company_name'] ?? 'สถานประกอบการ'), ENT_QUOTES, 'UTF-8') ?>
                                </h5>
                                <div class="small text-muted">
                                    <?php if (!empty($sp['position_title'])): ?>
                                        ตำแหน่ง: <?= htmlspecialchars((string)$sp['position_title'], ENT_QUOTES, 'UTF-8') ?> •
                                    <?php endif; ?>
                                    วันที่ประเมิน: <?= !empty($sp['supervision_date']) ? date('d/m/Y', strtotime($sp['supervision_date'])) : '-' ?> •
                                    รูปแบบ: <?= htmlspecialchars(formatSupervisionType($sp['supervision_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div class="small text-muted mt-1">
                                    อาจารย์ผู้นิเทศ: <span class="text-dark"><?= htmlspecialchars((string)($sp['supervisor_name'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </div>
                            <span class="badge rounded-pill px-3 py-2 <?= $stClass ?>">
                                <?= htmlspecialchars($stLabel, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <div class="eval-box p-3 mb-4">
                            <div class="row g-3 align-items-center text-center text-md-start">
                                <div class="col-md-4">
                                    <div class="small text-muted">คะแนนรวมทั้งหมด</div>
                                    <div class="fs-4 fw-bold" style="color: #931e1e;">
                                        <?= htmlspecialchars((string)($sp['total_score'] ?? 0), ENT_QUOTES, 'UTF-8') ?>
                                        <span class="fs-6 fw-normal text-dark">/ 100 คะแนน</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="small text-muted">คะแนนเฉลี่ยต่อด้าน</div>
                                    <div class="fs-4 fw-bold text-dark">
                                        <?= htmlspecialchars((string)($sp['avg_score'] ?? number_format(((float)($sp['total_score'] ?? 0)) / 5, 2)), ENT_QUOTES, 'UTF-8') ?>
                                        <span class="fs-6 fw-normal">/ 20.00</span>
                                    </div>
                                </div>
                                <div class="col-md-4 text-md-end">
                                    <div class="small text-muted mb-1">ระดับผลการประเมิน</div>
                                    <span class="badge rounded-pill px-4 py-2 fs-6 <?= getLevelBadgeClass($lvl) ?>">
                                        <?= htmlspecialchars($lvl, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="chart-card p-3 p-md-4 mb-4">
                            <div class="fw-bold text-dark mb-3">
                                <i class="bi bi-bar-chart-fill me-1" style="color: #931e1e;"></i> กราฟผลประเมินแต่ละด้าน (เต็มด้านละ 20 คะแนน)
                            </div>
                            <div style="height: 350px;">
                                <canvas id="<?= htmlspecialchars($chartId, ENT_QUOTES, 'UTF-8') ?>"></canvas>
                            </div>
                        </div>

                        <div class="table-responsive border rounded-3 mb-3">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">ด้านการประเมิน (ด้านละเต็ม 20 คะแนน)</th>
                                        <th class="text-end pe-3" style="width: 150px;">คะแนนที่ได้</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="ps-3">1. ด้านความรู้และทักษะทางวิชาการ/วิชาชีพ</td>
                                        <td class="text-end pe-3 fw-semibold"><?= htmlspecialchars((string)($sp['score_knowledge'] ?? 0), ENT_QUOTES, 'UTF-8') ?> / 20</td>
                                    </tr>
                                    <tr>
                                        <td class="ps-3">2. ด้านการปฏิบัติงานและการแก้ปัญหา</td>
                                        <td class="text-end pe-3 fw-semibold"><?= htmlspecialchars((string)($sp['score_work'] ?? 0), ENT_QUOTES, 'UTF-8') ?> / 20</td>
                                    </tr>
                                    <tr>
                                        <td class="ps-3">3. ด้านความรับผิดชอบและวินัยในการทำงาน</td>
                                        <td class="text-end pe-3 fw-semibold"><?= htmlspecialchars((string)($sp['score_discipline'] ?? 0), ENT_QUOTES, 'UTF-8') ?> / 20</td>
                                    </tr>
                                    <tr>
                                        <td class="ps-3">4. ด้านการสื่อสารและมนุษยสัมพันธ์</td>
                                        <td class="text-end pe-3 fw-semibold"><?= htmlspecialchars((string)($sp['score_communication'] ?? 0), ENT_QUOTES, 'UTF-8') ?> / 20</td>
                                    </tr>
                                    <tr>
                                        <td class="ps-3">5. ด้านบุคลิกภาพและการปรับตัวเข้ากับองค์กร</td>
                                        <td class="text-end pe-3 fw-semibold"><?= htmlspecialchars((string)($sp['score_adaptation'] ?? 0), ENT_QUOTES, 'UTF-8') ?> / 20</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="p-3 rounded-3 bg-light small">
                            <div class="fw-bold text-dark mb-1"><i class="bi bi-chat-left-text me-1"></i> ข้อเสนอแนะเพิ่มเติมจากผู้นิเทศ</div>
                            <div class="text-secondary" style="white-space: pre-line;">
                                <?= htmlspecialchars((string)($sp['supervision_note'] ?: '- ไม่มีข้อเสนอแนะเพิ่มเติม -'), ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="bi bi-journal-x fs-1 text-muted d-block mb-3"></i>
                    <h5 class="fw-bold text-secondary">ยังไม่มีข้อมูลผลการนิเทศสหกิจศึกษา</h5>
                    <p class="text-muted small mb-4">เมื่ออาจารย์ผู้นิเทศบันทึกผลการประเมินแล้ว รายละเอียดคะแนน กราฟ และข้อเสนอแนะจะแสดงในหน้านี้ครับ</p>
                    <a href="view_status.php" class="btn btn-outline-danger rounded-pill px-4">
                        ตรวจสอบสถานะคำร้องสหกิจศึกษา
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($supervisions)): ?>
<script>
const supervisionChartsData = <?= json_encode(array_map(function ($sp, $idx) {
    return [
        'canvasId' => 'evalChart_' . $idx,
        'scores' => [
            (float)($sp['score_knowledge'] ?? 0),
            (float)($sp['score_work'] ?? 0),
            (float)($sp['score_discipline'] ?? 0),
            (float)($sp['score_communication'] ?? 0),
            (float)($sp['score_adaptation'] ?? 0)
        ]
    ];
}, $supervisions, array_keys($supervisions)), JSON_UNESCAPED_UNICODE) ?>;

supervisionChartsData.forEach(item => {
    const ctx = document.getElementById(item.canvasId);
    if (!ctx) return;

    new Chart(ctx, {
        type: 'radar',
        data: {
            labels: [
                ['1. ความรู้และทักษะ', 'ทางวิชาการ/วิชาชีพ'],
                ['2. การปฏิบัติงาน', 'และการแก้ปัญหา'],
                ['3. ความรับผิดชอบ', 'และวินัยในการทำงาน'],
                ['4. การสื่อสาร', 'และมนุษยสัมพันธ์'],
                ['5. บุคลิกภาพ', 'และการปรับตัว']
            ],
            datasets: [{
                label: 'คะแนนที่ได้',
                data: item.scores,
                fill: true,
                backgroundColor: 'rgba(147, 30, 30, 0.20)',
                borderColor: '#931e1e',
                borderWidth: 2.5,
                pointBackgroundColor: '#931e1e',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 4.5,
                pointHoverRadius: 6.5,
                pointHoverBackgroundColor: '#931e1e',
                pointHoverBorderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            layout: {
                padding: {
                    top: 12,
                    bottom: 12,
                    left: 24,
                    right: 24
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: '#212529',
                    titleFont: { family: 'Prompt', size: 12, weight: '600' },
                    bodyFont: { family: 'Prompt', size: 12 },
                    padding: 10,
                    cornerRadius: 8,
                    callbacks: {
                        title: function(items) {
                            if (!items.length) return '';
                            const rawLabel = items[0].label || '';
                            return rawLabel.replace(/,/g, ' ');
                        },
                        label: function(context) {
                            const val = context.parsed.r ?? 0;
                            return ` คะแนน: ${val} / 20 คะแนน`;
                        }
                    }
                }
            },
            scales: {
                r: {
                    min: 0,
                    max: 20,
                    startAngle: 0,
                    ticks: {
                        stepSize: 5,
                        showLabelBackdrop: true,
                        backdropColor: 'rgba(255, 255, 255, 0.85)',
                        backdropPadding: { x: 4, y: 2 },
                        color: '#6c757d',
                        font: { family: 'Prompt', size: 11 }
                    },
                    pointLabels: {
                        padding: 14,
                        color: '#212529',
                        font: {
                            family: 'Prompt',
                            size: 12,
                            weight: '600'
                        }
                    },
                    grid: {
                        color: 'rgba(147, 30, 30, 0.12)',
                        lineWidth: 1
                    },
                    angleLines: {
                        color: 'rgba(0, 0, 0, 0.10)',
                        lineWidth: 1
                    }
                }
            }
        }
    });
});
</script>
<?php endif; ?>
</body>
</html>