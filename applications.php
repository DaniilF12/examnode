<?php
session_start();
include 'db.php';

// Защита — только авторизованные
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Обработка отзыва — если пришёл POST с полем review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review'])) {
    $app_id = (int)$_POST['app_id'];
    $review = trim($_POST['review']);

    // Обновляем отзыв ТОЛЬКО если заявка принадлежит этому пользователю
    // И ТОЛЬКО если статус "Обучение завершено"
    // Двойная проверка — через WHERE в SQL, это надёжнее
    $stmt = $conn->prepare("
        UPDATE applications
        SET review = ?
        WHERE id = ? AND user_id = ? AND status = 'Обучение завершено'
    ");
    // "sii" — строка, число, число
    $stmt->bind_param("sii", $review, $app_id, $user_id);
    $stmt->execute();

    // Перезагружаем страницу чтобы показать обновлённые данные
    header("Location: applications.php");
    exit;
}

// Получаем все заявки текущего пользователя
// JOIN — объединяем таблицы чтобы получить название курса
// a.* — все поля из таблицы applications
// c.name AS course_name — поле name из courses, называем его course_name
$result = $conn->query("
    SELECT a.*, c.name AS course_name
    FROM applications a
    JOIN courses c ON a.course_id = c.id
    WHERE a.user_id = $user_id
    ORDER BY a.id DESC
");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мои заявки — Корочки.есть</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h1>Мои заявки</h1>

    <a href="new_application.php" class="btn">+ Новая заявка</a>
    <a href="logout.php">Выйти</a>

    <?php if ($result->num_rows === 0): ?>
        <p>У вас пока нет заявок.</p>
    <?php endif; ?>

    <?php while ($row = $result->fetch_assoc()): ?>
        <div class="card">
            <!-- Выводим данные заявки -->
            <p><strong>Курс:</strong> <?= htmlspecialchars($row['course_name']) ?></p>
            <p><strong>Дата начала:</strong> <?= htmlspecialchars($row['start_date']) ?></p>
            <p><strong>Стоимость:</strong> <?= htmlspecialchars($row['payment']) ?> руб.</p>
            <p><strong>Статус:</strong> <?= htmlspecialchars($row['status']) ?></p>

            <?php if ($row['review']): ?>
                <!-- Отзыв уже есть — просто показываем -->
                <p><strong>Ваш отзыв:</strong> <?= htmlspecialchars($row['review']) ?></p>

            <?php elseif ($row['status'] === 'Обучение завершено'): ?>
                <!-- Отзыва нет, но статус позволяет оставить — показываем форму -->
                <form method="post">
                    <!-- Скрытое поле — передаём id заявки незаметно для пользователя -->
                    <input type="hidden" name="app_id" value="<?= $row['id'] ?>">
                    <textarea name="review" placeholder="Напишите отзыв..." required></textarea>
                    <button type="submit">Отправить отзыв</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endwhile; ?>
</div>
</body>
</html>
