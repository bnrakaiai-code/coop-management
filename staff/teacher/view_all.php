<?php
session_start();
include('../../includes/db_connect.php');

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'teacher' && $_SESSION['role'] !== 'staff')) {
    header("Location: ../../login.php");
    exit();
}

// --- รับค่าการค้นหา ---
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// เตรียม Query ดึงคำร้อง + ข้อมูลผลการนิเทศล่าสุดของแต่ละคำร้อง
$query_str = "
    SELECT
        r.*,
        s.status_name,
        st.fullname,
        c.company_name,
        sp.supervision_id,
        sp.supervision_status,
        sp.supervision_date,
        sp.supervision_type,
        sp.supervisor_name,
        sp.score_knowledge,
        sp.score_work,
        sp.score_discipline,
        sp.score_communication,
        sp.score_adaptation,
        sp.total_score,
        sp.evaluation_level,
        sp.supervision_note
    FROM internship_requests r
    LEFT JOIN status_list s ON r.status_id = s.status_id
    LEFT JOIN students st ON r.student_id = st.student_id
    LEFT JOIN companies c ON r.company_id = c.company_id
    LEFT JOIN supervisions sp ON sp.supervision_id = (
        SELECT sp2.supervision_id
        FROM supervisions sp2
        WHERE sp2.request_id = r.request_id
        ORDER BY sp2.supervision_id DESC
        LIMIT 1
    )
";

if ($search !== '') {
    $query_str .= " WHERE st.fullname LIKE :search OR st.student_id LIKE :search ";
}

$query_str .= " ORDER BY r.request_date ASC";

$stmt = $conn->prepare($query_str);

if ($search !== '') {
    $searchTerm = "%$search%";
    $stmt->bindParam(':search', $searchTerm);
}

$stmt->execute();
$all_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

function getTeacherLevelBadge($level) {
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

function formatTeacherSupType($type) {
    if ($type === 'online' || $type === 'ออนไลน์' || $type === 'ออนไลน์ (Online)') {
        return 'ออนไลน์ (Online)';
    }
    return $type ?: 'ออนไลน์ (Online)';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ดูคำขอทั้งหมด | IS SWU</title>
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
        }
        .nav-link:hover, .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.1);
        }
        .card-custom {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .search-container {
            background: white;
            padding: 10px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid #eee;
        }
        .search-input-group {
            display: flex;
            align-items: center;
            background: #fff;
        }
        .search-input-group i {
            padding: 0 15px;
            color: #6c757d;
        }
        .search-input-group input {
            border: none;
            outline: none;
            flex-grow: 1;
            padding: 10px 5px;
            font-size: 1rem;
        }
        .search-input-group select {
            border: none;
            border-left: 1px solid #eee;
            padding: 0 15px;
            outline: none;
            background: transparent;
            color: #333;
        }
        .btn-search {
            background: #f8f9fa;
            border: 1px solid #eee;
            border-left: 1px solid #eee;
            padding: 10px 25px;
            border-radius: 0 8px 8px 0;
            transition: 0.2s;
        }
        .btn-search:hover {
            background: #e9ecef;
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <nav class="col-md-3 col-lg-2 d-md-block sidebar p-4 shadow">
            <div class="text-center mb-4">
                <img src="/TLA_internships/img/teacher.png" width="70" class="bg-white rounded-circle p-0 mb-2">
                <h5 class="fw-bold">COOP MANAGEMENT</h5>
                <p>Teacher Panel</p>
            </div>
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="bi bi-house-door me-2"></i> หน้าแรก</a></li>
                <li class="nav-item"><a class="nav-link active" href="view_all.php"><i class="bi bi-card-list me-2"></i> ดูคำขอทั้งหมด</a></li>
                <li class="nav-item"><a class="nav-link" href="supervision.php"><i class="bi bi-journal-check me-2"></i> การนิเทศ</a></li>
                <li class="nav-item mt-5"><a class="nav-link text-warning" href="../../logout.php"><i class="bi bi-box-arrow-left me-2"></i> ออกจากระบบ</a></li>
            </ul>
        </nav>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pt-5 pb-4">
            <h3 class="fw-bold mb-4">ประวัติคำร้องของนักศึกษา/นิสิตทั้งหมด</h3>

            <div class="search-container mb-3">
                <form method="GET" action="view_all.php">
                    <div class="search-input-group">
                        <i class="bi bi-people-fill"></i>
                        <input type="text" name="search" placeholder="ค้นหาคำร้องของ นิสิต" value="<?= htmlspecialchars($search) ?>">

                        <select name="type" style="margin-left: 30px; margin-right: 15px; border: 1px solid #ddd; border-radius: 8px; padding: 5px 15px; background-color: white; cursor: pointer;">
                            <option value="student">นักศึกษา/นิสิต</option>
                        </select>

                        <button type="submit"
                        class="btn-search fw-bold"
                        style="transition: 0.3s; color: #000; border-radius: 8px;"
                        onmouseover="this.style.backgroundColor='#cf3737'; this.style.color='#fff'; this.style.borderColor='#cf3737';"
                        onmouseout="this.style.backgroundColor=''; this.style.color='#000'; this.style.borderColor='';">ค้นหา
                        </button>
                    </div>
                </form>
            </div>

            <div class="card card-custom p-4 bg-white shadow-sm">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 text-secondary">รายการคำร้อง</h5>
                    <?php if($search): ?>
                        <a href="view_all.php" class="btn btn-sm btn-outline-secondary">ล้างการค้นหา</a>
                    <?php endif; ?>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle text-center">
                        <thead class="table-light">
                            <tr>
                                <th>รหัสคำร้อง</th>
                                <th>รหัสนักศึกษา/นิสิต</th>
                                <th>ชื่อนักศึกษา/นิสิต</th>
                                <th>วันที่ยื่นเรื่อง</th>
                                <th>รายละเอียดข้อมูล</th>
                                <th>สถานะปัจจุบัน</th>
                                <th>การนิเทศ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($all_requests) > 0): ?>
                                <?php foreach ($all_requests as $row): ?>
                                <tr>
                                    <td><?= sprintf("%03d", $row['request_id']) ?></td>
                                    <td><?= htmlspecialchars($row['student_id']) ?></td>
                                    <td><?= htmlspecialchars($row['fullname'] ?? 'ไม่พบข้อมูลชื่อ') ?></td>
                                    <td><?= date('d/m/Y', strtotime($row['request_date'])) ?></td>
                                    <td>
                                        <a href="view_detail.php?id=<?= $row['request_id'] ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3"> ดูรายละเอียด </a>
                                    </td>
                                    <td>
                                        <?php
                                            $badge_class = "bg-secondary";
                                            if ($row['status_id'] == 1) $badge_class = "bg-warning text-dark";
                                            elseif ($row['status_id'] == 2) $badge_class = "bg-info text-dark";
                                            elseif ($row['status_id'] == 3) $badge_class = "bg-success";
                                            elseif ($row['status_id'] == 4) $badge_class = "bg-danger";

                                            $status_text = isset($row['status_name']) ? $row['status_name'] : "สถานะ " . $row['status_id'];
                                        ?>
                                        <span class="badge rounded-pill <?= $badge_class ?> fs-6 fw-normal px-3 py-2">
                                            <?= htmlspecialchars($status_text) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                            $isApproved = in_array((int)($row['status_id'] ?? 0), [3, 4], true);
                                            $isCompleted = (!empty($row['supervision_id']) && ($row['supervision_status'] ?? '') === 'completed');

                                            if (!$isApproved) {
                                                $supLabel = 'รออนุมัติ';
                                                $supBtnClass = 'btn-outline-secondary disabled';
                                            } elseif ($isCompleted) {
                                                $supLabel = 'ดำเนินการนิเทศแล้ว';
                                                $supBtnClass = 'btn-outline-success';
                                            } else {
                                                $supLabel = 'รอผลการนิเทศ';
                                                $supBtnClass = 'btn-outline-danger';
                                            }
                                        ?>
                                        <?php if ($isApproved && $isCompleted): ?>
                                            <button
                                                type="button"
                                                class="btn <?= $supBtnClass ?> btn-sm rounded-pill px-3"
                                                data-bs-toggle="modal"
                                                data-bs-target="#supResultModal_<?= (int)$row['request_id'] ?>"
                                            >
                                                <?= htmlspecialchars($supLabel) ?>
                                            </button>
                                        <?php elseif ($isApproved): ?>
                                            <a href="save_supervision.php?request_id=<?= (int)$row['request_id'] ?>" class="btn <?= $supBtnClass ?> btn-sm rounded-pill px-3">
                                                <?= htmlspecialchars($supLabel) ?>
                                            </a>
                                        <?php else: ?>
                                            <button
                                                type="button"
                                                class="btn <?= $supBtnClass ?> btn-sm rounded-pill px-3"
                                                disabled
                                                aria-disabled="true"
                                                title="ต้องอนุมัติคำร้องก่อนจึงจะบันทึกผลการนิเทศได้"
                                            >
                                                <?= htmlspecialchars($supLabel) ?>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="7" class="text-center text-muted py-4">ไม่พบข้อมูลที่ค้นหา</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<?php foreach ($all_requests as $row): ?>
    <?php
        $isApproved = in_array((int)($row['status_id'] ?? 0), [3, 4], true);
        $isCompleted = (!empty($row['supervision_id']) && ($row['supervision_status'] ?? '') === 'completed');
        if (!$isApproved || !$isCompleted) continue;
        $lv = $row['evaluation_level'] ?? '-';
    ?>
    <div class="modal fade" id="supResultModal_<?= (int)$row['request_id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 overflow-hidden">
                <div class="modal-header text-white" style="background: #931e1e;">
                    <h5 class="modal-title fw-bold">รายละเอียดผลการนิเทศ</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 text-start">
                    <div class="row g-2 mb-3 small">
                        <div class="col-md-6">
                            <strong>นิสิต:</strong> <?= htmlspecialchars(($row['student_id'] ?? '-') . ' - ' . ($row['fullname'] ?? '-')) ?>
                        </div>
                        <div class="col-md-6">
                            <strong>สถานประกอบการ:</strong> <?= htmlspecialchars($row['company_name'] ?? '-') ?>
                        </div>
                        <div class="col-md-4">
                            <strong>วันที่นิเทศ:</strong> <?= !empty($row['supervision_date']) ? date('d/m/Y', strtotime($row['supervision_date'])) : '-' ?>
                        </div>
                        <div class="col-md-4">
                            <strong>รูปแบบ:</strong> <?= htmlspecialchars(formatTeacherSupType($row['supervision_type'] ?? '')) ?>
                        </div>
                        <div class="col-md-4">
                            <strong>ผู้นิเทศ:</strong> <?= htmlspecialchars($row['supervisor_name'] ?: '-') ?>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 mb-3 d-flex justify-content-between align-items-center" style="background: #fff8f8; border: 1px solid #f1c8c8;">
                        <div>
                            <span class="text-muted small">คะแนนรวม:</span>
                            <span class="fs-5 fw-bold ms-1" style="color: #931e1e;"><?= htmlspecialchars((string)($row['total_score'] ?? 0)) ?></span>
                            <span class="small text-muted">/ 100</span>
                        </div>
                        <div>
                            <span class="text-muted small me-1">ระดับผล:</span>
                            <span class="badge rounded-pill <?= getTeacherLevelBadge($lv) ?> px-3 py-2"><?= htmlspecialchars($lv) ?></span>
                        </div>
                    </div>

                    <div class="table-responsive border rounded-3 mb-3">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>ด้านการประเมิน (เต็ม 20 คะแนน/ด้าน)</th>
                                    <th class="text-end" style="width: 130px;">คะแนนที่ได้</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>1. ด้านความรู้และทักษะทางวิชาการ/วิชาชีพ</td>
                                    <td class="text-end fw-semibold"><?= htmlspecialchars((string)($row['score_knowledge'] ?? 0)) ?></td>
                                </tr>
                                <tr>
                                    <td>2. ด้านการปฏิบัติงานและการแก้ปัญหา</td>
                                    <td class="text-end fw-semibold"><?= htmlspecialchars((string)($row['score_work'] ?? 0)) ?></td>
                                </tr>
                                <tr>
                                    <td>3. ด้านความรับผิดชอบและวินัยในการทำงาน</td>
                                    <td class="text-end fw-semibold"><?= htmlspecialchars((string)($row['score_discipline'] ?? 0)) ?></td>
                                </tr>
                                <tr>
                                    <td>4. ด้านการสื่อสารและมนุษยสัมพันธ์</td>
                                    <td class="text-end fw-semibold"><?= htmlspecialchars((string)($row['score_communication'] ?? 0)) ?></td>
                                </tr>
                                <tr>
                                    <td>5. ด้านบุคลิกภาพและการปรับตัวเข้ากับองค์กร</td>
                                    <td class="text-end fw-semibold"><?= htmlspecialchars((string)($row['score_adaptation'] ?? 0)) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="p-3 rounded-3 bg-light small">
                        <div class="fw-bold mb-1">ข้อเสนอแนะเพิ่มเติมจากผู้นิเทศ:</div>
                        <div class="text-secondary" style="white-space: pre-line;"><?= htmlspecialchars($row['supervision_note'] ?: '-') ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>