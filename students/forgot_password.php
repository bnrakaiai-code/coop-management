<?php
session_start();
include('../includes/db_connect.php'); // เรียกใช้ไฟล์เชื่อมต่อฐานข้อมูล

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id       = trim($_POST['student_id']);
    $email            = trim($_POST['email']);
    $new_password     = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    // 1. ตรวจสอบว่ารหัสผ่านใหม่และยืนยันรหัสผ่านตรงกันหรือไม่
    if ($new_password !== $confirm_password) {
        $error = "รหัสผ่านใหม่และการยืนยันรหัสผ่านไม่ตรงกัน!";
    } else {
        try {
            // 2. ตรวจสอบว่ารหัสนิสิตและอีเมลตรงกับข้อมูลในระบบหรือไม่
            $stmt_check = $conn->prepare("SELECT student_id FROM students WHERE student_id = :student_id AND email = :email LIMIT 1");
            $stmt_check->execute([
                ':student_id' => $student_id,
                ':email'      => $email
            ]);

            if ($stmt_check->fetch()) {
                // 3. หากข้อมูลถูกต้อง ให้ทำการอัปเดตรหัสผ่านใหม่
                $sql = "UPDATE students SET password = :password WHERE student_id = :student_id";
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    ':password'   => $new_password,
                    ':student_id' => $student_id
                ]);

                $success = "เปลี่ยนรหัสผ่านสำเร็จ! คุณสามารถเข้าสู่ระบบด้วยรหัสผ่านใหม่ได้เลย";
            } else {
                $error = "ไม่พบข้อมูล หรือรหัสนักศึกษา/นิสิตและอีเมลไม่ตรงกับในระบบ!";
            }
        } catch (Exception $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ลืมรหัสผ่าน</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { 
            font-family: 'Prompt', sans-serif; 
            background: #f4f4f4; 
            display: flex; 
            align-items: center; 
            min-height: 100vh;
            padding: 20px 0;
        }
        .reset-card { 
            max-width: 480px; 
            margin: auto; 
            background: white; 
            padding: 40px; 
            border-radius: 15px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); 
            border-top: 5px solid #931e1e; 
        }
        .btn-swu { 
            background: #931e1e; 
            color: white; 
            border-radius: 25px; 
            font-weight: 600; 
            transition: 0.3s; 
        }
        .btn-swu:hover { 
            background: #701616; 
            color: white; 
            transform: scale(1.02); 
        }
    </style>
</head>
<body>
    <div class="reset-card w-100">
        <div class="text-center mb-4">
            <h4 class="fw-bold" style="color: #931e1e;">ลืมรหัสผ่าน / ตั้งรหัสผ่านใหม่</h4>
        </div>

        <?php if($error) echo "<div class='alert alert-danger py-2 small'><i class='bi bi-exclamation-triangle me-1'></i> $error</div>"; ?>
        <?php if($success) echo "<div class='alert alert-success py-2 small'><i class='bi bi-check-circle me-1'></i> $success</div>"; ?>

        <form action="" method="POST">
            <div class="mb-3">
                <label class="form-label">รหัสนักศึกษา/นิสิต <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="student_id" maxlength="11" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">อีเมลที่ลงทะเบียนไว้ <span class="text-danger">*</span></label>
                <input type="email" class="form-control" name="email" required>
            </div>

            <div class="mb-3">
                <label class="form-label">รหัสผ่านใหม่ (PIN 4 หลัก) <span class="text-danger">*</span></label>
                <input type="password" class="form-control" name="new_password" maxlength="4" required>
            </div>

            <div class="mb-4">
                <label class="form-label">ยืนยันรหัสผ่านใหม่ <span class="text-danger">*</span></label>
                <input type="password" class="form-control" name="confirm_password" maxlength="4" required>
            </div>

            <button type="submit" class="btn btn-swu w-100 mb-3" <?= $success ? 'disabled' : '' ?>>
                <i class="bi bi-key me-2"></i> ยืนยันการเปลี่ยนรหัสผ่าน
            </button>
            
            <div class="text-center border-top pt-3 mt-2">
                <a href="../login.php" class="btn btn-link btn-sm text-muted text-decoration-none">
                    <i class="bi bi-arrow-left me-1"></i> กลับไปหน้าเข้าสู่ระบบ
                </a>
            </div>
        </form>
    </div>
</body>
</html>