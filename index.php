<?php
session_start();

$conn = new mysqli("localhost", "root", "", "quiz_app");

/* ================= LEVEL ================= */
function getLevelKategori($level) {
    if ($level <= 10) return "A1";
    elseif ($level <= 20) return "A2";
    elseif ($level <= 30) return "B1";
    elseif ($level <= 40) return "B2";
    elseif ($level <= 50) return "C1";
    else return "C2";
}

/* ================= RESET LEVEL ================= */
if (isset($_GET['reset'])) {
    $id = $_SESSION['user']['id'];
    $conn->query("UPDATE users SET level=1,xp=0 WHERE id=$id");
    $_SESSION['level']=1;
    $_SESSION['xp']=0;
    header("Location: ?start=1");
    exit;
}

/* ================= END ================= */
if (isset($_GET['end'])) {
    $_SESSION['show_result'] = true;
    header("Location: ?result=1");
    exit;
}

/* ================= LOGOUT ================= */
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

/* ================= LOGIN ================= */
$login_error = "";

if (isset($_POST['login'])) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
    $stmt->bind_param("s", $_POST['username']);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();

    if ($data && password_verify($_POST['password'], $data['password'])) {
        $_SESSION['user'] = $data;
    } else {
        $login_error = "❌ Username atau password salah!";
    }
}

/* ================= REGISTER ================= */
if (isset($_POST['register'])) {
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username,password,level,xp) VALUES (?,?,1,0)");
    $stmt->bind_param("ss", $_POST['username'], $pass);
    $stmt->execute();
}

/* ================= INIT SCORE ================= */
if (!isset($_SESSION['benar'])) $_SESSION['benar']=0;
if (!isset($_SESSION['salah'])) $_SESSION['salah']=0;

/* ================= RESULT ================= */
if (isset($_GET['result']) && isset($_SESSION['show_result'])) {

    $benar = $_SESSION['benar'];
    $salah = $_SESSION['salah'];
    $skor = $benar * 10;
    $level = $_SESSION['level'];
    $kategori = getLevelKategori($level);

    unset($_SESSION['benar'], $_SESSION['salah'], $_SESSION['show_result']);
?>
<!DOCTYPE html>
<html>
<head>
<title>Hasil</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{
    background:linear-gradient(135deg,#141e30,#243b55);
    height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    color:white;
}
.card{
    padding:40px;
    border-radius:20px;
    background:rgba(255,255,255,0.1);
    text-align:center;
}
</style>
</head>

<body>

<div style="position:absolute;top:20px;right:20px;">
👤 <?= $_SESSION['user']['username'] ?><br>
Lv <?= $level ?> (<?= $kategori ?>)
<br>
<a href="?reset=1" class="btn btn-warning btn-sm">Reset</a>
<a href="?logout=1" class="btn btn-danger btn-sm">Logout</a>
</div>

<div class="card">
<h2>🎉 Hasil Quiz</h2>
<p>✅ <?= $benar ?> | ❌ <?= $salah ?></p>
<p>🎯 Skor: <?= $skor ?></p>

<a href="?start=1" class="btn btn-success w-100 mt-3">Main Lagi</a>
</div>

</body>
</html>
<?php exit; }

/* ================= LOGIN PAGE ================= */
if (!isset($_SESSION['user'])) {
?>
<!DOCTYPE html>
<html>
<head>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{
    background:linear-gradient(135deg,#141e30,#243b55);
    height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    color:white;
}
.card{
    width:350px;
    padding:30px;
    border-radius:20px;
    background:rgba(255,255,255,0.1);
}
</style>
</head>
<body>

<div class="card">
<h3 class="text-center">Login</h3>

<?php if($login_error): ?>
<div class="alert alert-danger"><?= $login_error ?></div>
<?php endif; ?>

<form method="post">
<input name="username" class="form-control mb-2" placeholder="Username" required>
<input type="password" name="password" class="form-control mb-2" placeholder="Password" required>
<button name="login" class="btn btn-success w-100">Login</button>
</form>

<hr>

<form method="post">
<input name="username" class="form-control mb-2" placeholder="Username" required>
<input type="password" name="password" class="form-control mb-2" placeholder="Password" required>
<button name="register" class="btn btn-info w-100">Daftar</button>
</form>

</div>
</body>
</html>
<?php exit; }

/* ================= MENU ================= */
if (!isset($_GET['start'])) {
?>
<!DOCTYPE html>
<html>
<head>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{
    background:linear-gradient(135deg,#141e30,#243b55);
    height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    color:white;
}
.card{
    padding:40px;
    border-radius:20px;
    background:rgba(255,255,255,0.1);
    text-align:center;
}
</style>
</head>
<body>

<div style="position:absolute;top:20px;right:20px;">
👤 <?= $_SESSION['user']['username'] ?><br>
Lv <?= $_SESSION['level'] ?? 1 ?> (<?= getLevelKategori($_SESSION['level'] ?? 1) ?>)
<br>
<a href="?reset=1" class="btn btn-warning btn-sm">Reset</a>
<a href="?logout=1" class="btn btn-danger btn-sm">Logout</a>
</div>

<div class="card">
<h1>🎮 Quiz Game</h1>
<a href="?start=1" class="btn btn-success w-100 mt-3">Mulai</a>
</div>

</body>
</html>
<?php exit; }

/* ================= LOAD WORD ================= */
$words = json_decode(file_get_contents("words.json"), true);
$current = $words[array_rand($words)];

/* ================= USER DATA ================= */
$id = $_SESSION['user']['id'];
$data = $conn->query("SELECT level,xp FROM users WHERE id=$id")->fetch_assoc();
$_SESSION['level'] = $data['level'];
$_SESSION['xp'] = $data['xp'];

$result = "";

/* ================= ANSWER ================= */
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $_SESSION['last_correct'] = $_POST['correct'];

    if (strtolower($_POST['answer']) === strtolower($_POST['correct'])) {
        $_SESSION['xp'] += 10;
        $_SESSION['benar']++;
        $result = "correct";
    } else {
        $_SESSION['salah']++;
        $result = "wrong";
    }
}

/* ================= FEEDBACK ================= */
$feedback = $_SESSION['last_correct'] ?? "";
unset($_SESSION['last_correct']);
?>

<!DOCTYPE html>
<html>
<head>
<title>Quiz</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body{
    background:linear-gradient(135deg,#141e30,#243b55);
    height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    color:white;
}
.card{
    width:400px;
    padding:30px;
    border-radius:20px;
    background:rgba(255,255,255,0.1);
    text-align:center;
}
.word{
    font-size:40px;
    color:red;
}
</style>
</head>

<body>

<div style="position:absolute;top:20px;right:20px;">
👤 <?= $_SESSION['user']['username'] ?><br>
Lv <?= $_SESSION['level'] ?> (<?= getLevelKategori($_SESSION['level']) ?>)
<br>
<a href="?reset=1" class="btn btn-warning btn-sm">Reset</a>
<a href="?logout=1" class="btn btn-danger btn-sm">Logout</a>
</div>

<div class="card">

<h5>Level <?= $_SESSION['level'] ?></h5>

<div class="progress mb-3">
<div class="progress-bar bg-warning" style="width: <?= $_SESSION['xp'] ?>%">
<?= $_SESSION['xp'] ?> XP
</div>
</div>

<div class="word mb-3" id="word">
<?= htmlspecialchars($current['en']) ?>
</div>

<form method="post">
<input type="hidden" name="correct" value="<?= $current['id'] ?>">
<input name="answer" class="form-control text-center" required autofocus>
<button class="btn btn-success w-100 mt-3">Submit</button>
</form>

<button onclick="speak()" class="btn btn-info w-100 mt-2">
🔊 Dengarkan
</button>

<?php if($result=="wrong"): ?>
<div class="text-danger mt-2">
❌ Jawaban benar: <b><?= htmlspecialchars($feedback) ?></b>
</div>
<?php elseif($result=="correct"): ?>
<div class="text-success mt-2">
✅ Benar!
</div>
<?php endif; ?>

<a href="?end=1" class="btn btn-danger w-100 mt-3">Akhiri Quiz</a>

</div>

<script>
function speak(){
    let word = document.getElementById("word").innerText;
    speechSynthesis.cancel();
    let speech = new SpeechSynthesisUtterance(word);
    speech.lang = "en-US";
    speech.rate = 0.9;
    speechSynthesis.speak(speech);
}

window.onload = () => setTimeout(speak,300);
</script>

</body>
</html>