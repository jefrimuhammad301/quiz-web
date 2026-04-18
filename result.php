<?php
session_start();

$score = $_SESSION['score'];
$total = count($_SESSION['questions']);
$percent = ($score / $total) * 100;

session_destroy();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Hasil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-dark text-white d-flex justify-content-center align-items-center vh-100">

<div class="text-center">

    <h1>📊 Statistik Hasil</h1>

    <h2><?= $score ?> / <?= $total ?></h2>

    <!-- Progress -->
    <div class="progress mt-4" style="height:20px; width:300px;">
        <div class="progress-bar bg-success" style="width: <?= $percent ?>%">
            <?= round($percent) ?>%
        </div>
    </div>

    <!-- Detail -->
    <p class="mt-3">Benar: <?= $score ?></p>
    <p>Salah: <?= $total - $score ?></p>

    <h3 class="mt-4">
        <?php
        if ($percent >= 80) echo "🔥 Excellent!";
        elseif ($percent >= 60) echo "👍 Good!";
        else echo "😅 Keep Learning!";
        ?>
    </h3>

    <a href="index.php" class="btn btn-primary mt-3">Ulangi</a>

</div>

</body>
</html>