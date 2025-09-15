<?php
// amortization.php
// โปรแกรมคำนวณตารางผ่อนชำระแบบง่าย (ภาษาไทย)
// Save as amortization.php and open in a PHP-capable web server

function format2($v){
    return number_format((float)$v, 2, '.', ',');
}

$errors = [];
$results = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // รับค่า
    $principal = floatval($_POST['principal'] ?? 0);
    $annual_rate = floatval($_POST['annual_rate'] ?? 0);
    $years = intval($_POST['years'] ?? 0);

    // ตรวจความถูกต้องเบื้องต้น
    if ($principal <= 0) $errors[] = "กรุณาใส่ยอดเงินกู้ (> 0)";
    if ($annual_rate < 0) $errors[] = "กรุณาใส่อัตราดอกเบี้ย (>= 0)";
    if ($years <= 0) $errors[] = "กรุณาใส่ระยะเวลาเป็นจำนวนปี (> 0)";

    if (empty($errors)) {
        $i = $annual_rate / 100.0 / 12.0; // อัตราดอกเบี้ยต่อเดือน
        $n = $years * 12; // จำนวนงวดทั้งหมด (เดือน)

        if ($i == 0) {
            // ดอกเบี้ย 0%: จ่ายเท่ากัน = principal / n
            $monthly_payment = $principal / $n;
        } else {
            // สูตร: M = P * i(1+i)^n / ((1+i)^n - 1)
            $pow = pow(1 + $i, $n);
            $monthly_payment = $principal * $i * $pow / ($pow - 1);
        }

        // สร้างตารางผ่อนชำระ
        $schedule = [];
        $balance = $principal;
        for ($month = 1; $month <= $n; $month++) {
            $interest = $balance * $i;
            $principal_paid = $monthly_payment - $interest;

            // ป้องกันกรณีตัวเลขทศนิยมทำให้ยอดคงเหลือเป็นค่าติดลบช่วงสุดท้าย
            if ($month == $n) {
                // ตั้งยอดชำระงวดสุดท้ายให้หมดจด
                $principal_paid = $balance;
                $monthly_payment = $interest + $principal_paid;
                $balance = 0.0;
            } else {
                $balance -= $principal_paid;
            }

            $schedule[] = [
                'month' => $month,
                'payment' => $monthly_payment,
                'interest' => $interest,
                'principal_paid' => $principal_paid,
                'balance' => $balance
            ];
        }

        $results = [
            'principal' => $principal,
            'annual_rate' => $annual_rate,
            'years' => $years,
            'monthly_payment' => $monthly_payment,
            'n' => $n,
            'schedule' => $schedule
        ];
    }
}
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<title>โปรแกรมคำนวณตารางผ่อนชำระ</title>
<style>
    body { font-family: Arial, sans-serif; padding:20px; max-width:1000px; margin:auto; }
    label { display:block; margin-top:8px; }
    input[type="text"], input[type="number"] { padding:6px; width:200px; }
    table { border-collapse: collapse; width:100%; margin-top:12px; }
    th, td { border:1px solid #ccc; padding:6px; text-align:right; }
    th { background:#f0f0f0; }
    .left { text-align:left; }
    .error { color: red; }
</style>
</head>
<body>
<h2>โปรแกรมคำนวณตารางผ่อนชำระเงินกู้</h2>

<form method="post" action="">
    <label>ยอดเงิน (บาท):
        <input type="number" step="0.01" name="principal" value="<?= isset($_POST['principal']) ? htmlspecialchars($_POST['principal']) : '20000' ?>">
    </label>
    <label>อัตราดอกเบี้ยต่อปี (%):
        <input type="number" step="0.01" name="annual_rate" value="<?= isset($_POST['annual_rate']) ? htmlspecialchars($_POST['annual_rate']) : '10' ?>">
    </label>
    <label>ระยะเวลา (ปี):
        <input type="number" name="years" value="<?= isset($_POST['years']) ? htmlspecialchars($_POST['years']) : '2' ?>">
    </label>
    <p><button type="submit">คำนวณตารางผ่อนชำระ</button></p>
</form>

<?php if (!empty($errors)): ?>
    <div class="error"><strong>พบข้อผิดพลาด:</strong><br>
        <ul>
            <?php foreach($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($results): ?>
    <h3>สรุปข้อมูลเงินกู้</h3>
    <p>ยอดเงินกู้: <?= format2($results['principal']) ?> บาท<br>
       อัตราดอกเบี้ย: <?= format2($results['annual_rate']) ?> % ต่อปี<br>
       ระยะเวลา: <?= intval($results['years']) ?> ปี (<?= $results['n'] ?> เดือน)<br>
       ยอดผ่อนชำระต่อเดือน (ประมาณ): <?= format2($results['monthly_payment']) ?> บาท
    </p>

    <h3>ตารางผ่อนชำระ</h3>
    <table>
        <thead>
            <tr>
                <th>งวดที่</th>
                <th>ยอดผ่อนงวด</th>
                <th>ดอกเบี้ย</th>
                <th>เงินต้น</th>
                <th>ยอดคงเหลือ</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($results['schedule'] as $row): ?>
            <tr>
                <td class="left"><?= $row['month'] ?></td>
                <td><?= format2($row['payment']) ?></td>
                <td><?= format2($row['interest']) ?></td>
                <td><?= format2($row['principal_paid']) ?></td>
                <td><?= format2($row['balance']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

</body>
</html>