<?php
session_start();
require 'db.php';

if (isset($_POST['admin_pin'])) {
    if ($_POST['admin_pin'] === '1234') { 
        $_SESSION['is_admin'] = true; 
    } else {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script><script>document.addEventListener('DOMContentLoaded', function(){Swal.fire({title:'รหัสผิด!', icon:'error', confirmButtonText:'ตกลง'}).then(()=>{window.location='index.php';});});</script>";
        exit();
    }
}
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) { header("Location: index.php"); exit(); }
if (isset($_GET['action']) && $_GET['action'] == 'logout') { session_destroy(); header("Location: index.php"); exit(); }

if (isset($_GET['id']) && isset($_GET['status'])) {
    $id = $_GET['id'];
    $status = $_GET['status'];
    $conn->query("UPDATE tb_repairs SET status = $status WHERE repair_id = $id");
    header("Location: admin.php"); exit();
}

$sql_stats = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as fixing,
    SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as done
    FROM tb_repairs";
$res_stats = $conn->query($sql_stats);
$stats = $res_stats->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ระบบช่าง - หยงหอพักซิ่ง</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #2c3e50; color: white; }
        @media print {
            body { background-color: white !important; color: black !important; }
            .no-print { display: none !important; }
            .card { border: 1px solid #ccc !important; box-shadow: none !important; }
            .table { color: black !important; }
            .table-dark { --bs-table-bg: transparent; --bs-table-color: black; }
            h2 { color: black !important; }
        }
    </style>
</head>
<body>
<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom border-secondary no-print">
        <h2 class="fw-bold text-warning">👨‍🔧 หลังบ้าน - หยงหอพักซิ่ง</h2>
        <div>
            <button onclick="window.print()" class="btn btn-info fw-bold me-2 shadow">🖨️ พิมพ์รายงาน</button>
            <a href="javascript:void(0);" onclick="confirmLogout()" class="btn btn-danger fw-bold shadow">🚪 ออกจากระบบ</a>
        </div>
    </div>

    <div class="row mb-4 text-center no-print">
        <div class="col-md-3 mb-2">
            <div class="card bg-primary text-white border-0 shadow-sm py-2">
                <h5 class="m-0">งานทั้งหมด</h5>
                <h2 class="fw-bold m-0"><?php echo $stats['total'] ?? 0; ?></h2>
            </div>
        </div>
        <div class="col-md-3 mb-2">
            <div class="card bg-danger text-white border-0 shadow-sm py-2">
                <h5 class="m-0">รอดำเนินการ 🔴</h5>
                <h2 class="fw-bold m-0"><?php echo $stats['pending'] ?? 0; ?></h2>
            </div>
        </div>
        <div class="col-md-3 mb-2">
            <div class="card bg-warning text-dark border-0 shadow-sm py-2">
                <h5 class="m-0">กำลังซ่อมแซม 🟡</h5>
                <h2 class="fw-bold m-0"><?php echo $stats['fixing'] ?? 0; ?></h2>
            </div>
        </div>
        <div class="col-md-3 mb-2">
            <div class="card bg-success text-white border-0 shadow-sm py-2">
                <h5 class="m-0">ซ่อมเสร็จสิ้น 🟢</h5>
                <h2 class="fw-bold m-0"><?php echo $stats['done'] ?? 0; ?></h2>
            </div>
        </div>
    </div>

    <h3 class="text-center text-dark d-none d-print-block mb-4">📄 รายงานสรุปสถานะการแจ้งซ่อม (หยงหอพักซิ่ง)</h3>

    <div class="card bg-dark border-secondary shadow-lg">
        <div class="card-body p-0">
            <table class="table table-dark table-hover table-bordered align-middle m-0 text-center">
                <thead>
                    <tr class="text-warning">
                        <th>เวลาที่แจ้ง</th>
                        <th>ห้อง</th>
                        <th>หมวดหมู่</th>
                        <th class="text-start">ปัญหาที่พบ</th>
                        <th>สถานะปัจจุบัน</th>
                        <th class="no-print">อัปเดตงาน (Action)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql_admin = "SELECT r.*, c.cate_name FROM tb_repairs r JOIN tb_category c ON r.cate_id = c.cate_id ORDER BY r.status ASC, r.repair_id DESC";
                    $result = $conn->query($sql_admin);
                    if($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            if($row['status'] == 0) { $txt = "🔴 รอดำเนินการ"; }
                            elseif($row['status'] == 1) { $txt = "🟡 กำลังซ่อม"; }
                            else { $txt = "🟢 เสร็จสิ้น"; }
                    ?>
                    <tr>
                        <td class="text-muted" style="font-size: 0.9em;"><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                        <td class="fw-bold fs-5"><?php echo htmlspecialchars($row['room_no']); ?></td>
                        <td><?php echo $row['cate_name']; ?></td>
                        <td class="text-start"><?php echo htmlspecialchars($row['issue_detail']); ?></td>
                        <td class="fw-bold"><?php echo $txt; ?></td>
                        <td class="no-print">
                            <?php if($row['status'] == 0) { ?>
                                <a href="admin.php?id=<?php echo $row['repair_id']; ?>&status=1" class="btn btn-sm btn-warning fw-bold">รับงานซ่อม</a>
                            <?php } elseif($row['status'] == 1) { ?>
                                <a href="admin.php?id=<?php echo $row['repair_id']; ?>&status=2" class="btn btn-sm btn-success fw-bold">ปิดงาน (เสร็จ)</a>
                            <?php } else { echo "<span class='text-muted'>ปิดจ๊อบแล้ว</span>"; } ?>
                        </td>
                    </tr>
                    <?php } } else { echo "<tr><td colspan='6' class='py-4 text-muted'>ไม่มีรายการแจ้งซ่อม</td></tr>"; } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function confirmLogout() {
    Swal.fire({
        title: 'ออกจากระบบ?', text: "คุณกำลังจะออกจากระบบจัดการของช่าง", icon: 'question',
        showCancelButton: true, confirmButtonColor: '#dc3545', cancelButtonColor: '#6c757d',
        confirmButtonText: 'ออกจากระบบ', cancelButtonText: 'ยกเลิก'
    }).then((result) => { if (result.isConfirmed) { window.location.href = 'admin.php?action=logout'; } });
}
</script>
</body>
</html>