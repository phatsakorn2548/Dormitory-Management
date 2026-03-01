<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $room_no = $conn->real_escape_string($_POST['room_no']);
    $cate_id = $_POST['cate_id'];
    $issue_detail = $conn->real_escape_string($_POST['issue_detail']);

    $sql = "INSERT INTO tb_repairs (room_no, cate_id, issue_detail, status) VALUES ('$room_no', '$cate_id', '$issue_detail', 0)";
    
    if($conn->query($sql)){
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'แจ้งซ่อมสำเร็จ!',
                    text: 'กรุณารอช่างหยงหอพักซิ่งติดต่อกลับ',
                    icon: 'success',
                    confirmButtonText: 'ตกลง',
                    confirmButtonColor: '#0d6efd'
                }).then(() => { window.location = 'index.php'; });
            });
        </script>";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>แจ้งซ่อมออนไลน์ - หยงหอพักซิ่ง</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>body { font-family: 'Kanit', sans-serif; background-color: #f8f9fa; }</style>
</head>
<body>
<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-primary">🛠️ แจ้งซ่อม - หยงหอพักซิ่ง</h2>
        <button type="button" class="btn btn-outline-dark fw-bold" data-bs-toggle="modal" data-bs-target="#loginModal">
            สำหรับช่างซ่อม 👨‍🔧
        </button>
    </div>

    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm border-0 border-top border-primary border-3">
                <div class="card-body">
                    <h5 class="card-title fw-bold mb-3">📝 ฟอร์มแจ้งซ่อม</h5>
                    <form action="index.php" method="post">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3">
                            <label class="fw-bold">หมายเลขห้อง</label>
                            <input type="text" name="room_no" class="form-control" required placeholder="เช่น 101, A2">
                        </div>
                        <div class="mb-3">
                            <label class="fw-bold">หมวดหมู่ปัญหา</label>
                            <select name="cate_id" class="form-select" required>
                                <option value="">-- เลือกหมวดหมู่ --</option>
                                <?php
                                $cates = $conn->query("SELECT * FROM tb_category");
                                if($cates) { while($c = $cates->fetch_assoc()) { echo "<option value='{$c['cate_id']}'>{$c['cate_name']}</option>"; } }
                                ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="fw-bold">รายละเอียดปัญหา</label>
                            <textarea name="issue_detail" class="form-control" rows="3" required placeholder="เช่น แอร์น้ำหยด, ไฟดับ"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-bold">ส่งเรื่องแจ้งซ่อม</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-bold">📋 ติดตามสถานะการแจ้งซ่อมล่าสุด</div>
                <div class="card-body p-0">
                    <table class="table table-hover align-middle m-0 text-center">
                        <thead class="table-light">
                            <tr>
                                <th>เวลาแจ้ง</th>
                                <th>ห้อง</th>
                                <th>หมวดหมู่</th>
                                <th>รายละเอียด</th>
                                <th>สถานะ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql_list = "SELECT r.*, c.cate_name FROM tb_repairs r JOIN tb_category c ON r.cate_id = c.cate_id ORDER BY r.repair_id DESC LIMIT 20";
                            $result = $conn->query($sql_list);
                            if ($result && $result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    if($row['status'] == 0) { $badge = "<span class='badge bg-danger'>รอดำเนินการ</span>"; }
                                    elseif($row['status'] == 1) { $badge = "<span class='badge bg-warning text-dark'>กำลังซ่อม</span>"; }
                                    else { $badge = "<span class='badge bg-success'>เสร็จสิ้น</span>"; }
                            ?>
                            <tr>
                                <td class="text-muted" style="font-size: 0.9em;"><?php echo date('d/m H:i', strtotime($row['created_at'])); ?></td>
                                <td class="fw-bold"><?php echo htmlspecialchars($row['room_no']); ?></td>
                                <td><?php echo $row['cate_name']; ?></td>
                                <td class="text-start"><?php echo htmlspecialchars($row['issue_detail']); ?></td>
                                <td><?php echo $badge; ?></td>
                            </tr>
                            <?php } } else { echo "<tr><td colspan='5' class='py-4'>ยังไม่มีรายการแจ้งซ่อม</td></tr>"; } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="loginModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title fw-bold">🔒 เข้าสู่ระบบช่าง</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form action="admin.php" method="POST">
        <div class="modal-body p-4">
            <label class="form-label fw-bold">กรุณากรอกรหัสผ่าน (PIN)</label>
            <input type="password" name="admin_pin" class="form-control text-center fs-4" required placeholder="****" autofocus>
        </div>
        <div class="modal-footer border-0 p-3 pt-0 d-flex justify-content-between">
            <button type="button" class="btn btn-secondary w-100 mb-2" data-bs-dismiss="modal">ยกเลิก</button>
            <button type="submit" class="btn btn-warning w-100 fw-bold">เข้าสู่ระบบ</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>