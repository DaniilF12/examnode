<?php
session_start();
include 'db.php';
$error = '';

// Защита страницы — если не вошёл, гоним на логин
// isset() — проверяет существует ли переменная
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Получаем все курсы из БД для выпадающего списка
$courses = $conn->query("SELECT * FROM courses");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // (int) — принудительно делаем число, защита от мусора
    $course_id  = (int)($_POST['course_id'] ?? 0);
    $start_date = trim($_POST['start_date'] ?? '');
    $payment    = trim($_POST['payment'] ?? '');

    // Дата приходит в формате ДД.ММ.ГГГГ
    // MySQL хочет формат ГГГГ-ММ-ДД
    // preg_match с группами () вытаскивает части даты в массив $m
    $date_mysql = '';
    if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $start_date, $m)) {
        // $m[1] = день, $m[2] = месяц, $m[3] = год
        $date_mysql = "{$m[3]}-{$m[2]}-{$m[1]}";
    } else {
        $error = 'Дата: формат ДД.ММ.ГГГГ';
    }

    // Проверяем что курс выбран и стоимость заполнена
    if (!$error && $course_id > 0 && $payment !== '') {
        $user_id = $_SESSION['user_id'];

        $stmt = $conn->prepare(
            "INSERT INTO applications (user_id, course_id, start_date, payment) VALUES (?,?,?,?)"
        );
        // "i" — integer (число), "s" — string, "d" — double (дробное число)
        $stmt->bind_param("iisd", $user_id, $course_id, $date_mysql, $payment);
        $stmt->execute();

        header("Location: applications.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Новая заявка — Корочки.есть</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h1>Новая заявка</h1>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post">
        <!-- Выпадающий список курсов из БД -->
        <select name="course_id" required>
            <option value="">— Выберите курс —</option>
            <?php while ($c = $courses->fetch_assoc()): ?>
                <!-- fetch_assoc() — достаёт одну строку из результата запроса -->
                <option value="<?= $c['id'] ?>">
                    <?= htmlspecialchars($c['name']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <input type="text"   name="start_date" placeholder="ДД.ММ.ГГГГ"       required>
        <input type="number" name="payment"    placeholder="Стоимость, руб."
               step="0.01" min="0"                                             required>

        <button type="submit">Подать заявку</button>
    </form>

    <a href="applications.php">← Мои заявки</a>
</div>
</body>
</html>
