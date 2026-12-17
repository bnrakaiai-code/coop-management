<?php
session_start();
include('../../includes/db_connect.php');

// 1. ตรวจสอบสิทธิ์ Staff/Admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'staff' && $_SESSION['role'] !== 'admin')) {
    header("Location: ../../login.php");
    exit();
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$flash_message = $_SESSION['message'] ?? '';
$flash_type = $_SESSION['msg_type'] ?? 'info';
unset($_SESSION['message'], $_SESSION['msg_type']);

$requests = [];
$supervised_requests = [];

try {
    // ดึงรายการ request_id ที่สถานะ 3 หรือ 4 และมีการนิเทศเสร็จสมบูรณ์ (supervision_status = 'completed')
    $stmt_sp = $conn->query("
        SELECT DISTINCT sp.request_id
        FROM supervisions sp
        INNER JOIN internship_requests r ON sp.request_id = r.request_id
        WHERE r.status_id IN (3, 4)
          AND sp.supervision_status = 'completed'
    ");
    foreach ($stmt_sp->fetchAll(PDO::FETCH_COLUMN) as $rid) {
        $supervised_requests[(int)$rid] = true;
    }

    // 2. ดึงข้อมูล SQL พร้อมเงื่อนไขการค้นหา
    $sql = "SELECT r.*, s.status_name, c.company_name, st.fullname 
            FROM internship_requests r
            LEFT JOIN status_list s ON r.status_id = s.status_id
            LEFT JOIN companies c ON r.company_id = c.company_id
            LEFT JOIN students st ON r.student_id = st.student_id
            WHERE r.status_id != 1";
            
    // ค้นหาคำร้องของนิสิต 
    if ($search !== '') {
        $sql .= " AND (st.fullname LIKE :search OR st.student_id LIKE :search OR c.company_name LIKE :search)";
    }

    $sql .= " ORDER BY r.request_id ASC";
    
    $stmt = $conn->prepare($sql);

    if ($search !== '') {
        $searchTerm = "%$search%";
        $stmt->bindParam(':search', $searchTerm);
    }

    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $requests = [];
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการคำร้องทั้งหมด | TLA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { 
            font-family: 'Prompt', sans-serif; 
            background-color: #f8f9fa; 
        }
        .card { 
            border: none; 
            border-radius: 15px; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.05); 
        }
        .table thead { 
            background-color: #931e1e; 
            color: white; 
        }

        /* ตกแต่งช่องค้นหาตามรูปภาพตัวอย่าง */
        .search-container {
            background: white;
            padding: 8px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid #e0e0e0;
        }
        .search-input-group {
            display: flex;
            align-items: center;
        }
        .search-input-group i {
            padding: 0 15px;
            color: #6c757d;
            font-size: 1.1rem;
        }
        .search-input-group input {
            border: none;
            outline: none;
            flex-grow: 1;
            padding: 10px 0;
            font-size: 1rem;
        }
        .search-input-group select {
            border: none;
            border-left: 1px solid #eee;
            padding: 0 15px;
            outline: none;
            background: transparent;
            color: #333;
            cursor: pointer;
        }
        .btn-search {
            background: #f8f9fa;
            border: 1px solid #eee;
            padding: 8px 25px;
            border-radius: 8px;
            font-weight: 600;
            transition: 0.2s;
            margin-left: 10px;
        }
        .btn-search:hover {
            background: #e9ecef;
        }
    </style>
</head>
<body>
    
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4" style="border-bottom: 3px solid #931e1e; padding: 15px 0;">
    <div class="container-fluid px-md-5">
        <div class="navbar-brand d-flex align-items-center">
            <img src="/TLA_internships/img/swulogo_en.png" 
                 alt="SWU Logo" 
                 width="60" 
                 height="60" 
                 class="d-inline-block align-top me-3 bg-white rounded-circle p-1 border">
            <div>
                <h5 class="mb-0 fw-bold" style="color: #931e1e; font-size: 22px; line-height: 1;">จัดการคำร้องทั้งหมด (Admin)</h5>
                <small class="text-muted" style="font-size: 0.75rem; letter-spacing: 1px;">MANAGE INTERNSHIP REQUESTS</small>
            </div>
        </div>

        <div class="ms-auto">
            <a href="index.php" 
            class="btn fw-bold rounded-pill d-inline-flex align-items-center" 
            style="background-color: white; color: black; padding: 10px 30px; transition: 0.3s; border: 2px solid #931e1e; font-size: 16px;"
            onmouseover="this.style.backgroundColor='#931e1e'; this.style.color='white';" 
            onmouseout="this.style.backgroundColor='white'; this.style.color='black';">
            <i class="bi bi-reply me-2"></i>กลับหน้า Dashboard
            </a>
        </div>
    </div>
</nav>

<div class="container-fluid px-md-5">
    <?php if ($flash_message !== ''): ?>
        <div class="alert alert-<?= htmlspecialchars($flash_type, ENT_QUOTES, 'UTF-8') ?> rounded-3 shadow-sm mb-4">
            <?= htmlspecialchars($flash_message, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="search-container mb-4">
        <form method="GET" action="view_all.php">
            <div class="search-input-group">
                <i class="bi bi-people-fill"></i>
                <input type="text" name="search" placeholder="ค้นหาคำร้องของ นิสิต" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                <select name="type" style="margin-left: 20px; margin-right: 15px; border: 1px solid #ddd; border-radius: 8px; padding: 5px 15px;">
                    <option value="student">นิสิต</option>
                </select>
                <button type="submit" class="btn-search fw-bold" 
                        style="transition: 0.3s; color: #000;" 
                        onmouseover="this.style.backgroundColor='#931e1e'; this.style.color='#ffffff'; this.style.borderColor='#a9a8a8';" 
                        onmouseout="this.style.backgroundColor=''; this.style.color='#000'; this.style.borderColor='';">ค้นหา</button>
            </div>
        </form>
    </div>

    <div class="card p-4 shadow-sm" style="border-radius: 8px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0 fw-bold"><i class="bi bi-list-task me-2"></i> รายการคำร้อง</h5>
            <?php if($search !== ''): ?>
                <a href="view_all.php" class="text-decoration-none text-muted small">ล้างการค้นหา</a>
            <?php endif; ?>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle text-center">
                <thead class="table-light">
                    <tr>
                        <th width="5%">#</th>
                        <th width="11%">รหัสนิสิต</th>
                        <th width="17%">ชื่อ-นามสกุล</th>
                        <th width="13%">รายละเอียดข้อมูล</th> 
                        <th width="11%">วันที่ยื่น</th>
                        <th width="13%">สถานะ</th>
                        <th width="11%">การนิเทศ</th>
                        <th width="19%">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($requests)): ?>
                    <?php foreach ($requests as $req): ?>
                    <?php
                        $row_status_id = (int)($req['status_id'] ?? 0);
                        $isCompletedReq = ($row_status_id === 4);
                        $hasSupervision = isset($supervised_requests[(int)$req['request_id']]);
                        $isApprovedReq = in_array($row_status_id, [3, 4], true);
                        $isSupervisedDone = ($isApprovedReq && $hasSupervision);
                    ?>
                    <tr>
                        <td><?= (int)$req['request_id'] ?></td>
                        <td><?= htmlspecialchars((string)($req['student_id'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-start"><?= htmlspecialchars((string)($req['fullname'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <a href="view_detail.php?id=<?= (int)$req['request_id'] ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3"> ดูรายละเอียด </a>
                        </td>
                        <td><?= !empty($req['request_date']) ? date('d/m/Y', strtotime($req['request_date'])) : '-' ?></td>
                        <td>
                            <?php 
                                $badge_class = "bg-secondary";
                                if($row_status_id == 2) $badge_class = "bg-info text-dark";
                                if($row_status_id == 3) $badge_class = "bg-success";
                                if($row_status_id == 4) $badge_class = "bg-primary";
                                if($row_status_id == 9) $badge_class = "bg-danger";
                            ?>
                            <span class="badge rounded-pill <?= $badge_class ?> px-3 py-2">
                                <?= htmlspecialchars((string)($req['status_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!$isApprovedReq): ?>
                                <span class="badge rounded-pill bg-secondary px-3 py-2">
                                    รออนุมัติ
                                </span>
                            <?php elseif ($isSupervisedDone): ?>
                                <span class="badge rounded-pill bg-success px-3 py-2">
                                    ดำเนินการนิเทศแล้ว
                                </span>
                            <?php else: ?>
                                <span class="badge rounded-pill bg-danger px-3 py-2">
                                    รอผลการนิเทศ
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($isCompletedReq): ?>
                                <span class="badge bg-primary rounded-pill px-3 py-2">
                                    <i class="bi bi-lock-fill me-1"></i> เสร็จสิ้นการฝึกงานแล้ว
                                </span>
                            <?php else: ?>
                                <form action="update_status.php" method="POST" class="d-flex gap-1 justify-content-center">
                                    <input type="hidden" name="request_id" value="<?= (int)$req['request_id'] ?>">
                                    <select name="status_id" class="form-select form-select-sm" style="width: auto;" required>
                                        <option value="">-- แก้ไข --</option>
                                        <option value="3" <?php if($row_status_id==3) echo 'selected'; ?>>ออกหนังสือส่งตัวแล้ว</option>
                                        <option value="4" <?php if($row_status_id==4) echo 'selected'; ?>>เสร็จสิ้นการฝึกงาน</option>
                                        <option value="9" <?php if($row_status_id==9) echo 'selected'; ?>>ยกเลิก</option>
                                    </select>
                                    <button type="submit" class="btn btn-primary btn-sm">บันทึก</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">ไม่พบข้อมูลที่ค้นหา</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>