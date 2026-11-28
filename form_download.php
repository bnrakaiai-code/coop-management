<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ดาวน์โหลดแบบฟอร์ม | ระบบบริหารจัดการการฝึกงานแบบสหกิจศึกษา</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="./index.css">
    <style>
        body {
            font-family: 'Prompt', sans-serif;
            background-color: #f8f9fa;
        }
        .page-header {
            background: linear-gradient(135deg, #931e1e 0%, #681212 100%);
            color: white;
            padding: 55px 0;
        }
        .form-card {
            border: none;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }
        .table thead th {
            background-color: #fdf2f2;
            color: #931e1e;
            font-weight: 600;
            border-bottom: 2px solid #f0d4d4;
            padding: 15px 20px;
        }
        .table tbody td {
            padding: 16px 20px;
            vertical-align: middle;
        }
        .btn-swu {
            background-color: #931e1e;
            color: white;
            border: none;
            transition: 0.3s;
        }
        .btn-swu:hover {
            background-color: #701616;
            color: white;
        }
        .btn-download {
            background-color: #931e1e;
            color: #fff;
            border: none;
            font-size: 0.85rem;
            transition: 0.3s;
        }
        .btn-download:hover {
            background-color: #701616;
            color: #fff;
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light navbar-swu sticky-top bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
                <img src="./img/swulogo_en.png" 
                     alt="SWU Logo" 
                     width="70" 
                     height="70" 
                     class="d-inline-block align-top me-2 bg-white rounded-circle p-1">
                <div>
                    <h5 class="mb-0 font-serif fw-bold" style="color: #931e1e; font-size: 24px; line-height: 0.7;">ระบบบริหารจัดการสหกิจศึกษา</h5>
                    <small class="text-muted" style="font-size: 0.8rem; letter-spacing: 1px;">COOPERATIVE EDUCATION MANAGEMENT SYSTEM</small>
                </div>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                 <li class="nav-item"><a class="nav-link active" href="index.php">หน้าแรก</a></li>
                 <li class="nav-item"><a class="nav-link" href="index.php#news">ประชาสัมพันธ์</a></li>
                 <li class="nav-item"><a class="nav-link" active fw-bold" style="color: #931e1e;" href="form_download.php">ดาวน์โหลดแบบฟอร์ม</a></li>
                 <li class="nav-item"><a class="nav-link" href="faq.php">FAQ</a></li>
                 <li class="nav-item"><a class="nav-link" href="contact.php">ติดต่อเรา</a></li>
                 <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
                    <a class="btn btn-swu rounded-pill" href="login.php" style="padding: 8px 25px;">เข้าสู่ระบบ</a>
                 </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Header Section -->
    <header class="page-header text-center">
        <div class="container" style="max-width: 850px;">
            <h1 class="fw-bold mb-2" style="font-size: calc(1.5rem + 0.8vw);">
                <i class="bi bi-file-earmark-arrow-down me-2"></i>ดาวน์โหลดแบบฟอร์มและเอกสาร
            </h1>
            <p class="mb-0 opacity-75">
                รวมเอกสารและแบบฟอร์มสำหรับยื่นคำขอฝึกงานแบบสหกิจศึกษา นิสิตสามารถดาวน์โหลดเพื่อนำไปกรอกข้อมูลและแนบส่งในระบบได้
            </p>
        </div>
    </header>

    <!-- Main Content -->
    <section class="py-5">
        <div class="container" style="max-width: 960px;">

            <!-- ช่องค้นหาเอกสาร -->
            <div class="input-group mb-4 shadow-sm rounded-pill overflow-hidden bg-white p-1">
                <span class="input-group-text bg-white border-0 ps-3 text-muted">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text" id="searchForm" class="form-control border-0 shadow-none" placeholder="ค้นหาชื่อแบบฟอร์มหรือเอกสาร...">
            </div>

            <!-- ตารางรายการเอกสาร -->
            <div class="card form-card bg-white">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="formTable">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 70px;">ลำดับ</th>
                                <th>ชื่อแบบฟอร์ม / เอกสาร</th>
                                <th class="text-center" style="width: 160px;">ดาวน์โหลด</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- รายการที่ 1 -->
                            <tr>
                                <td class="text-center fw-bold text-muted">1</td>
                                <td class="fw-medium text-dark">แบบพิจารณาคุณสมบัตินิสิต</td>
                                <td class="text-center">
                                    <a href="./form/สก.01แบบพิจารณาคุณสมบัตินิสิต.doc" download class="btn btn-download rounded-pill px-3">
                                        <i class="bi bi-download me-1"></i>Download
                                    </a>
                                </td>
                            </tr>

                            <!-- รายการที่ 2 -->
                            <tr>
                                <td class="text-center fw-bold text-muted">2</td>
                                <td class="fw-medium text-dark">แบบเสนองานสหกิจศึกษา</td>
                                <td class="text-center">
                                    <a href="./form/สก.02แบบเสนองานสหกิจศึกษา.doc" download class="btn btn-download rounded-pill px-3">
                                        <i class="bi bi-download me-1"></i>Download
                                    </a>
                                </td>
                            </tr>

                            <!-- รายการที่ 3 -->
                            <tr>
                                <td class="text-center fw-bold text-muted">3</td>
                                <td class="fw-medium text-dark">ใบสมัคร</td>
                                <td class="text-center">
                                    <a href="./form/สก.03ใบสมัคร.doc" download class="btn btn-download rounded-pill px-3">
                                        <i class="bi bi-download me-1"></i>Download
                                    </a>
                                </td>
                            </tr>

                            <!-- รายการที่ 4 -->
                            <tr>
                                <td class="text-center fw-bold text-muted">4</td>
                                <td class="fw-medium text-dark">คำร้อง</td>
                                <td class="text-center">
                                    <a href="./form/สก.04คำร้อง.doc" download class="btn btn-download rounded-pill px-3">
                                        <i class="bi bi-download me-1"></i>Download
                                    </a>
                                </td>
                            </tr>

                            <!-- รายการที่ 5 -->
                            <tr>
                                <td class="text-center fw-bold text-muted">5</td>
                                <td class="fw-medium text-dark">แบบยืนยันการตอบรับนิสิต</td>
                                <td class="text-center">
                                    <a href="./form/สก.05แบบยืนยันการตอบรับนิสิต.doc" download class="btn btn-download rounded-pill px-3">
                                        <i class="bi bi-download me-1"></i>Download
                                    </a>
                                </td>
                            </tr>

                            <!-- รายการที่ 6 -->
                            <tr>
                                <td class="text-center fw-bold text-muted">6</td>
                                <td class="fw-medium text-dark">แบบแจ้งรายละเอียดการปฏิบัติงาน</td>
                                <td class="text-center">
                                    <a href="./form/สก.06แบบแจ้งรายละเอียดการปฏิบัติงาน.doc" download class="btn btn-download rounded-pill px-3">
                                        <i class="bi bi-download me-1"></i>Download
                                    </a>
                                </td>
                            </tr>

                            <!-- รายการที่ 7 -->
                            <tr>
                                <td class="text-center fw-bold text-muted">7</td>
                                <td class="fw-medium text-dark">แบบแจ้งโครงร่างรายงานการปฏิบัติงานและแผนปฏิบัติงานสหกิจศึกษา</td>
                                <td class="text-center">
                                    <a href="./form/สก.07แบบแจ้งโครงร่างรายงานการปฏิบัติงานและแผนปฏิบัติงานสหกิจศึกษา.doc" download class="btn btn-download rounded-pill px-3">
                                        <i class="bi bi-download me-1"></i>Download
                                    </a>
                                </td>
                            </tr>

                            <!-- รายการที่ 8 -->
                            <tr>
                                <td class="text-center fw-bold text-muted">8</td>
                                <td class="fw-medium text-dark">แบบขออนุญาตการออกนิเทศนิสิตสหกิจศึกษา</td>
                                <td class="text-center">
                                    <a href="./form/สก.08แบบขออนุญาตการออกนิเทศนิสิตสหกิจศึกษา.doc" download class="btn btn-download rounded-pill px-3">
                                        <i class="bi bi-download me-1"></i>Download
                                    </a>
                                </td>
                            </tr>

                            <!-- รายการที่ 8-1 -->
                            <tr>
                                <td class="text-center fw-bold text-muted">8-1</td>
                                <td class="fw-medium text-dark">แบบรายงานการนิเทศงานสหกิจศึกษา สาขาวิชา</td>
                                <td class="text-center">
                                    <a href="./form/สก.08-1แบบรายงานการนิเทศงานสหกิจศึกษา สาขาวิชา.doc" download class="btn btn-download rounded-pill px-3">
                                        <i class="bi bi-download me-1"></i>Download
                                    </a>
                                </td>
                            </tr>

                            <!-- รายการที่ 9 -->
                            <tr>
                                <td class="text-center fw-bold text-muted">9</td>
                                <td class="fw-medium text-dark">แบบประเมินผลนิสิตสหกิจศึกษา โดยพนักงานที่ปรึกษา</td>
                                <td class="text-center">
                                    <a href="./form/สก.09แบบประเมินผลนิสิตสหกิจศึกษา โดยพนักงานที่ปรึกษา.doc" download class="btn btn-download rounded-pill px-3">
                                        <i class="bi bi-download me-1"></i>Download
                                    </a>
                                </td>
                            </tr>

                            <!-- รายการที่ 10 -->
                            <tr>
                                <td class="text-center fw-bold text-muted">10</td>
                                <td class="fw-medium text-dark">แบบประเมินรายงานนิสิตสหกิจศึกษา โดยอาจารย์นิเทศ</td>
                                <td class="text-center">
                                    <a href="./form/สก.10แบบประเมินรายงานนิสิตสหกิจศึกษา โดยอาจารย์นิเทศ.doc" download class="btn btn-download rounded-pill px-3">
                                        <i class="bi bi-download me-1"></i>Download
                                    </a>
                                </td>
                            </tr>

                            <!-- รายการที่ 11 -->
                            <tr>
                                <td class="text-center fw-bold text-muted">11</td>
                                <td class="fw-medium text-dark">แบบประเมินรายงานนิสิตสหกิจศึกษา สำหรับสถานประกอบการ</td>
                                <td class="text-center">
                                    <a href="./form/สก.11แบบประเมินรายงานนิสิตสหกิจศึกษา สำหรับสถานประกอบการ.doc" download class="btn btn-download rounded-pill px-3">
                                        <i class="bi bi-download me-1"></i>Download
                                    </a>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- หมายเหตุ -->
            <div class="alert alert-light border mt-4 rounded-4 small text-muted d-flex align-items-center">
                <i class="bi bi-info-circle-fill text-danger fs-5 me-3"></i>
                <div>
                    <strong>หมายเหตุ:</strong> หลังจากกรอกแบบฟอร์มเรียบร้อยแล้ว กรุณาบันทึกไฟล์เป็นรูปแบบ <strong>PDF</strong> เพื่อนำมาอัปโหลดแนบในหน้ายื่นคำขอสหกิจศึกษา
                </div>
            </div>

        </div>
    </section>

    <!-- Footer Section -->
    <footer class="py-5 text-white" style="background-color: #931e1e;">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                <h5 class="fw-bold">Cooperative Education & Internship Management System</h5>
                <p class="mb-2 small opacity-75">© 2026 ระบบบริหารจัดการสหกิจศึกษาและการฝึกประสบการณ์วิชาชีพ</p>
            </div>
            
            <div class="col-md-6 text-center text-md-end">
                <p class="mb-2 small fw-bold text-uppercase">ช่องทางติดต่อเรา</p>
                <div class="d-flex justify-content-center justify-content-md-end gap-3">
                    <a href="https://www.facebook.com/isswuofficial/" target="_blank" class="text-white fs-4 transition-hover">
                        <i class="bi bi-facebook"></i>
                    </a>
                    <a href="https://www.instagram.com/is.hmswu/" target="_blank" class="text-white fs-4 transition-hover">
                        <i class="bi bi-instagram"></i>
                    </a>
                    <a href="https://x.com/IS_SWU" target="_blank" class="text-white fs-4 transition-hover">
                        <i class="bi bi-twitter-x"></i> 
                    </a>
                    <a href="mailto:is@g.swu.ac.th" class="text-white fs-4 transition-hover">
                        <i class="bi bi-envelope-fill"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- สคริปต์สำหรับช่องค้นหาเอกสาร -->
    <script>
        document.getElementById('searchForm').addEventListener('keyup', function() {
            const filter = this.value.toLowerCase();
            const rows = document.querySelectorAll('#formTable tbody tr');
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });
    </script>
</body>
</html>