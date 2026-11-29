<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>คำถามที่พบบ่อย (FAQ) | ระบบบริหารจัดการการฝึกงานแบบสหกิจศึกษา</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="./index.css">
    <style>
        body {
            font-family: 'Prompt', sans-serif;
            background-color: #f8f9fa;
        }
        .faq-header {
            background: linear-gradient(135deg, #931e1e 0%, #681212 100%);
            color: white;
            padding: 60px 0;
        }
        .category-title {
            color: #931e1e;
            font-weight: 600;
            border-left: 4px solid #931e1e;
            padding-left: 12px;
            margin-top: 35px;
            margin-bottom: 18px;
        }
        .accordion-item {
            border: none;
            margin-bottom: 12px;
            border-radius: 12px !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }
        .accordion-button {
            font-weight: 600;
            color: #333;
            background-color: #ffffff;
            padding: 16px 20px;
        }
        .accordion-button:not(.collapsed) {
            color: #931e1e;
            background-color: #fdf2f2;
            box-shadow: none;
        }
        .accordion-button:focus {
            box-shadow: none;
            border-color: rgba(147, 30, 30, 0.2);
        }
        .accordion-body {
            color: #555;
            line-height: 1.7;
            padding: 18px 22px;
            background-color: #ffffff;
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
                     <li class="nav-item"><a class="nav-link" href="form_download.php">ดาวน์โหลดแบบฟอร์ม</a></li>
                     <li class="nav-item"><a class="nav-link" active fw-bold" style="color: #931e1e;" href="faq.php">FAQ</a></li>
                     <li class="nav-item"><a class="nav-link"  href="contact.php">ติดต่อเรา</a></li>
                     <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
                         <a class="btn btn-swu rounded-pill" href="login.php" style="padding: 8px 25px;">เข้าสู่ระบบ</a>
                     </li>
                    </ul>
               </div>
        </div>
    </nav>

    <!-- Header Section -->
    <header class="faq-header text-center">
        <div class="container" style="max-width: 850px;">
            <h1 class="fw-bold mb-3" style="font-size: calc(1.5rem + 0.8vw);">
                <i class="bi bi-question-circle me-2"></i>คำถามที่พบบ่อย (FAQ)
            </h1>
            <p class="mb-0 opacity-75">
                รวบรวมคำถามและคำตอบเกี่ยวกับการฝึกงานแบบสหกิจศึกษา ตั้งแต่การสมัคร การยื่นคำขอ การเตรียมเอกสาร ไปจนถึงการติดตามสถานะ เพื่อช่วยให้นิสิตสามารถใช้งานระบบได้อย่างสะดวกและเข้าใจขั้นตอนมากยิ่งขึ้น
            </p>
        </div>
    </header>

    <!-- FAQ Content -->
    <section class="py-5">
        <div class="container" style="max-width: 880px;">

            <!-- หมวดที่ 1 -->
            <h5 class="category-title mt-0">หมวดที่ 1: ข้อมูลทั่วไปเกี่ยวกับสหกิจศึกษา</h5>
            <div class="accordion" id="faqCat1">
                <div class="accordion-item">
                    <h2 class="accordion-header" id="q1">
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#a1" aria-expanded="true" aria-controls="a1">
                            Q1: สหกิจศึกษาคืออะไร?
                        </button>
                    </h2>
                    <div id="a1" class="accordion-collapse collapse show" aria-labelledby="q1" data-bs-parent="#faqCat1">
                        <div class="accordion-body">
                            สหกิจศึกษาเป็นรูปแบบการเรียนรู้ที่เปิดโอกาสให้นิสิตนำความรู้และทักษะจากการเรียนไปประยุกต์ใช้ในการปฏิบัติงานจริง ณ สถานประกอบการ เพื่อเรียนรู้ประสบการณ์การทำงานและเตรียมความพร้อมก่อนเข้าสู่ตลาดแรงงาน
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header" id="q2">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#a2" aria-expanded="false" aria-controls="a2">
                            Q2: เว็บไซต์นี้มีวัตถุประสงค์เพื่ออะไร?
                        </button>
                    </h2>
                    <div id="a2" class="accordion-collapse collapse" aria-labelledby="q2" data-bs-parent="#faqCat1">
                        <div class="accordion-body">
                            เว็บไซต์นี้พัฒนาขึ้นเพื่อช่วยบริหารจัดการข้อมูลและขั้นตอนการดำเนินงานด้านสหกิจศึกษา ตั้งแต่การยื่นคำขอ การตรวจสอบและอนุมัติคำขอ ไปจนถึงการติดตามสถานะการดำเนินงานผ่านระบบออนไลน์
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header" id="q3">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#a3" aria-expanded="false" aria-controls="a3">
                            Q3: ใครบ้างที่สามารถใช้งานระบบได้?
                        </button>
                    </h2>
                    <div id="a3" class="accordion-collapse collapse" aria-labelledby="q3" data-bs-parent="#faqCat1">
                        <div class="accordion-body">
                            ระบบรองรับผู้ใช้งาน 3 กลุ่ม ได้แก่
                            <ul class="mt-2 mb-0">
                                <li><strong>นิสิต:</strong> ยื่นคำขอและติดตามสถานะของตนเอง</li>
                                <li><strong>อาจารย์:</strong> ตรวจสอบและพิจารณาอนุมัติคำขอ</li>
                                <li><strong>เจ้าหน้าที่:</strong> จัดการข้อมูลคำขอและอัปเดตสถานะการดำเนินงาน</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- หมวดที่ 2 -->
            <h5 class="category-title">หมวดที่ 2: การสมัครและยื่นคำขอสหกิจศึกษา</h5>
            <div class="accordion" id="faqCat2">
                <div class="accordion-item">
                    <h2 class="accordion-header" id="q4">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#a4" aria-expanded="false" aria-controls="a4">
                            Q4: นิสิตต้องทำอย่างไรจึงจะเข้าใช้งานระบบได้?
                        </button>
                    </h2>
                    <div id="a4" class="accordion-collapse collapse" aria-labelledby="q4" data-bs-parent="#faqCat2">
                        <div class="accordion-body">
                            นิสิตสามารถลงทะเบียนสร้างบัญชีผู้ใช้งาน โดยกรอกข้อมูลส่วนตัวตามที่ระบบกำหนด จากนั้นเข้าสู่ระบบด้วยรหัสนิสิตและรหัสผ่าน
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header" id="q5">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#a5" aria-expanded="false" aria-controls="a5">
                            Q5: ต้องกรอกข้อมูลอะไรบ้างในการยื่นคำขอสหกิจศึกษา?
                        </button>
                    </h2>
                    <div id="a5" class="accordion-collapse collapse" aria-labelledby="q5" data-bs-parent="#faqCat2">
                        <div class="accordion-body">
                            นิสิตต้องกรอกข้อมูลที่เกี่ยวข้องกับการยื่นคำขอ ได้แก่
                            <ul class="mt-2 mb-0">
                                <li>ข้อมูลส่วนตัวของนิสิต</li>
                                <li>รหัสและชื่อสถานประกอบการ</li>
                                <li>ที่อยู่สถานประกอบการ</li>
                                <li>ข้อมูลผู้ติดต่อประสานงาน</li>
                                <li>ตำแหน่งงานที่ต้องการปฏิบัติงาน</li>
                                <li>วันที่เริ่มต้นและสิ้นสุดการปฏิบัติงาน</li>
                                <li>เอกสารประกอบคำขอ</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header" id="q6">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#a6" aria-expanded="false" aria-controls="a6">
                            Q6: สามารถแนบเอกสารประกอบการยื่นคำขอผ่านเว็บไซต์ได้หรือไม่?
                        </button>
                    </h2>
                    <div id="a6" class="accordion-collapse collapse" aria-labelledby="q6" data-bs-parent="#faqCat2">
                        <div class="accordion-body">
                            ได้ นิสิตสามารถอัปโหลดเอกสารประกอบคำขอผ่านแบบฟอร์มออนไลน์ โดยระบบรองรับการแนบไฟล์เอกสาร <strong>PDF</strong>
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header" id="q7">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#a7" aria-expanded="false" aria-controls="a7">
                            Q7: หลังจากกรอกข้อมูลครบถ้วนแล้ว ต้องทำอย่างไรต่อ?
                        </button>
                    </h2>
                    <div id="a7" class="accordion-collapse collapse" aria-labelledby="q7" data-bs-parent="#faqCat2">
                        <div class="accordion-body">
                            ตรวจสอบความถูกต้องของข้อมูลและเอกสารที่แนบ จากนั้นกดส่งคำขอ ระบบจะบันทึกข้อมูลลงฐานข้อมูลเพื่อรอการตรวจสอบและพิจารณาจากอาจารย์ที่ปรึกษา
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header" id="q8">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#a8" aria-expanded="false" aria-controls="a8">
                            Q8: หากกรอกข้อมูลผิดพลาดหรือมีการเปลี่ยนแปลงข้อมูล สามารถยกเลิกคำขอได้หรือไม่?
                        </button>
                    </h2>
                    <div id="a8" class="accordion-collapse collapse" aria-labelledby="q8" data-bs-parent="#faqCat2">
                        <div class="accordion-body">
                            สามารถยกเลิกคำขอได้ตามสิทธิ์การใช้งานของระบบ หากมีการเปลี่ยนแปลงข้อมูล นิสิตควรตรวจสอบและประสานงานกับอาจารย์ที่ปรึกษาหรือเจ้าหน้าที่ที่เกี่ยวข้อง
                        </div>
                    </div>
                </div>
            </div>

            <!-- หมวดที่ 3 -->
            <h5 class="category-title">หมวดที่ 3: การติดตามสถานะคำขอ</h5>
            <div class="accordion" id="faqCat3">
                <div class="accordion-item">
                    <h2 class="accordion-header" id="q9">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#a9" aria-expanded="false" aria-controls="a9">
                            Q9: สามารถตรวจสอบสถานะคำขอสหกิจศึกษาได้ที่ไหน?
                        </button>
                    </h2>
                    <div id="a9" class="accordion-collapse collapse" aria-labelledby="q9" data-bs-parent="#faqCat3">
                        <div class="accordion-body">
                            นิสิตสามารถเข้าสู่ระบบและเลือกเมนู<strong>รายงานสถานะ</strong> เพื่อดูความคืบหน้าของคำขอ โดยระบบจะแสดงเฉพาะรายการคำขอของนิสิตที่เข้าสู่ระบบเท่านั้น
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header" id="q10">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#a10" aria-expanded="false" aria-controls="a10">
                            Q10: สถานะของคำขอมีอะไรบ้าง และแต่ละสถานะหมายถึงอะไร?
                        </button>
                    </h2>
                    <div id="a10" class="accordion-collapse collapse" aria-labelledby="q10" data-bs-parent="#faqCat3">
                        <div class="accordion-body">
                            ระบบแบ่งสถานะการดำเนินงานออกเป็น 5 สถานะ ดังนี้
                            <div class="table-responsive mt-3">
                                <table class="table table-bordered align-middle mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width: 80px;">รหัส</th>
                                            <th style="width: 220px;">สถานะ</th>
                                            <th>ความหมาย</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="text-center fw-bold">01</td>
                                            <td><span class="badge bg-warning text-dark">รอตรวจสอบ</span></td>
                                            <td>ระบบได้รับคำขอแล้ว และอยู่ระหว่างรอการตรวจสอบ</td>
                                        </tr>
                                        <tr>
                                            <td class="text-center fw-bold">02</td>
                                            <td><span class="badge bg-info text-dark">อาจารย์ที่ปรึกษาอนุมัติ</span></td>
                                            <td>อาจารย์ที่ปรึกษาพิจารณาและอนุมัติคำขอแล้ว</td>
                                        </tr>
                                        <tr>
                                            <td class="text-center fw-bold">03</td>
                                            <td><span class="badge bg-primary">ส่งหนังสือส่งตัวแล้ว</span></td>
                                            <td>เจ้าหน้าที่ดำเนินการออกและส่งหนังสือส่งตัวแล้ว</td>
                                        </tr>
                                        <tr>
                                            <td class="text-center fw-bold">04</td>
                                            <td><span class="badge bg-success">เสร็จสิ้นการฝึกงาน</span></td>
                                            <td>การดำเนินงานฝึกงานเสร็จสิ้นแล้ว</td>
                                        </tr>
                                        <tr>
                                            <td class="text-center fw-bold">09</td>
                                            <td><span class="badge bg-danger">ไม่ผ่านการอนุมัติ/ยกเลิก</span></td>
                                            <td>คำขอไม่ได้รับการอนุมัติหรือถูกยกเลิก</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header" id="q11">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#a11" aria-expanded="false" aria-controls="a11">
                            Q11: หลังจากอาจารย์อนุมัติคำขอแล้ว จะเกิดอะไรขึ้น?
                        </button>
                    </h2>
                    <div id="a11" class="accordion-collapse collapse" aria-labelledby="q11" data-bs-parent="#faqCat3">
                        <div class="accordion-body">
                            เมื่ออาจารย์อนุมัติคำขอแล้ว สถานะจะเปลี่ยนเป็น <strong>อาจารย์ที่ปรึกษาอนุมัติ</strong> จากนั้นเจ้าหน้าที่จะดำเนินการด้านเอกสารและอัปเดตสถานะเมื่อออกหนังสือส่งตัวเรียบร้อยแล้ว
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header" id="q12">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#a12" aria-expanded="false" aria-controls="a12">
                            Q12: หากคำขอไม่ผ่านการอนุมัติ จะตรวจสอบได้อย่างไร?
                        </button>
                    </h2>
                    <div id="a12" class="accordion-collapse collapse" aria-labelledby="q12" data-bs-parent="#faqCat3">
                        <div class="accordion-body">
                            นิสิตสามารถตรวจสอบสถานะผ่านเมนู<strong>รายงานสถานะ</strong> หากสถานะเปลี่ยนเป็น <strong>ไม่ผ่านการอนุมัติ/ยกเลิก</strong> ควรติดต่ออาจารย์ที่ปรึกษาหรือเจ้าหน้าที่เพื่อสอบถามรายละเอียดเพิ่มเติม
                        </div>
                    </div>
                </div>
            </div>

            <!-- หมวดที่ 4 -->
            <h5 class="category-title">หมวดที่ 4: การใช้งานระบบและการติดต่อ</h5>
            <div class="accordion" id="faqCat4">
                <div class="accordion-item">
                    <h2 class="accordion-header" id="q13">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#a13" aria-expanded="false" aria-controls="a13">
                            Q13: อาจารย์สามารถตรวจสอบคำขอของนิสิตได้อย่างไร?
                        </button>
                    </h2>
                    <div id="a13" class="accordion-collapse collapse" aria-labelledby="q13" data-bs-parent="#faqCat4">
                        <div class="accordion-body">
                            อาจารย์สามารถเข้าสู่ระบบในส่วนของอาจารย์ เพื่อเรียกดูรายการคำขอสหกิจศึกษาของนิสิต ตรวจสอบรายละเอียด และพิจารณาอนุมัติหรือยกเลิกคำขอได้
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header" id="q14">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#a14" aria-expanded="false" aria-controls="a14">
                            Q14: เจ้าหน้าที่สามารถจัดการข้อมูลอะไรได้บ้าง?
                        </button>
                    </h2>
                    <div id="a14" class="accordion-collapse collapse" aria-labelledby="q14" data-bs-parent="#faqCat4">
                        <div class="accordion-body">
                            เจ้าหน้าที่สามารถเรียกดูรายการคำขอทั้งหมดของนิสิต ตรวจสอบข้อมูล และปรับปรุงสถานะการดำเนินงาน รวมถึงจัดการขั้นตอนด้านเอกสารที่เกี่ยวข้อง
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header" id="q15">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#a15" aria-expanded="false" aria-controls="a15">
                            Q15: หากพบปัญหาในการใช้งานระบบ ควรทำอย่างไร?
                        </button>
                    </h2>
                    <div id="a15" class="accordion-collapse collapse" aria-labelledby="q15" data-bs-parent="#faqCat4">
                        <div class="accordion-body">
                            หากพบปัญหาในการเข้าสู่ระบบ การกรอกข้อมูล หรือการติดตามสถานะคำขอ สามารถติดต่อเจ้าหน้าที่หรืออาจารย์ที่ปรึกษาประจำหลักสูตรสารสนเทศศึกษาเพื่อขอคำแนะนำและความช่วยเหลือ
                        </div>
                    </div>
                </div>
            </div>

            <!-- กล่องติดต่อเพิ่มเติม -->
            <div class="text-center mt-5 p-4 bg-white rounded-4 shadow-sm">
                <h5 class="fw-bold mb-2">ยังมีข้อสงสัยเพิ่มเติมหรือไม่?</h5>
                <p class="text-muted small mb-3">สามารถติดต่อเจ้าหน้าที่หรืออาจารย์ที่ปรึกษาประจำหลักสูตรสารสนเทศศึกษาได้โดยตรง</p>
                <a href="contact.php" class="btn btn-swu rounded-pill px-4">
                    <i class="bi bi-envelope me-1"></i> ติดต่อเรา
                </a>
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
</body>
</html>