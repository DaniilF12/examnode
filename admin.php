<?php
session_start();
include 'db.php';

// Защита — только для администратора
// Если не вошёл вообще — на логин
// Если вошёл но не админ — на страницу заявок
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
if ($_SESSION['role'] !== 'admin') {
    header("Location: applications.php");
    exit;
}

// Обработка смены статуса
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $app_id    = (int)$_POST['app_id'];
    $new_status = trim($_POST['status']);

    // Список допустимых статусов — защита от подмены значения
    $allowed = ['Новая', 'Идет обучение', 'Обучение завершено'];

    // in_array() — проверяет есть ли значение в массиве
    if (in_array($new_status, $allowed)) {
        $stmt = $conn->prepare("UPDATE applications SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $app_id);
        $stmt->execute();
    }

    header("Location: admin.php");
    exit;
}

// Получаем ВСЕ заявки всех пользователей
// u.full_name — имя пользователя из таблицы users
$result = $conn->query("
    SELECT a.*, c.name AS course_name, u.full_name AS user_name
    FROM applications a
    JOIN courses c ON a.course_id = c.id
    JOIN users u ON a.user_id = u.id
    ORDER BY a.id DESC
");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ — Корочки.есть</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h1>Все заявки</h1>
    <a href="logout.php">Выйти</a>

    <?php if ($result->num_rows === 0): ?>
        <p>Заявок пока нет.</p>
    <?php endif; ?>

    <?php while ($row = $result->fetch_assoc()): ?>
        <div class="card">
            <p><strong>Пользователь:</strong> <?= htmlspecialchars($row['user_name']) ?></p>
            <p><strong>Курс:</strong> <?= htmlspecialchars($row['course_name']) ?></p>
            <p><strong>Дата начала:</strong> <?= htmlspecialchars($row['start_date']) ?></p>
            <p><strong>Стоимость:</strong> <?= htmlspecialchars($row['payment']) ?> руб.</p>
            <p><strong>Статус:</strong> <?= htmlspecialchars($row['status']) ?></p>

            <?php if ($row['review']): ?>
                <p><strong>Отзыв:</strong> <?= htmlspecialchars($row['review']) ?></p>
            <?php endif; ?>

            <!-- Форма смены статуса прямо в карточке -->
            <form method="post">
                <!-- Передаём id заявки скрытым полем -->
                <input type="hidden" name="app_id" value="<?= $row['id'] ?>">

                <!-- Выпадающий список статусов -->
                <!-- selected — отмечает текущий статус выбранным -->
                <select name="status">
                    <option value="Новая"
                        <?= $row['status'] === 'Новая' ? 'selected' : '' ?>>
                        Новая
                    </option>
                    <option value="Идет обучение"
                        <?= $row['status'] === 'Идет обучение' ? 'selected' : '' ?>>
                        Идет обучение
                    </option>
                    <option value="Обучение завершено"
                        <?= $row['status'] === 'Обучение завершено' ? 'selected' : '' ?>>
                        Обучение завершено
                    </option>
                </select>

                <button type="submit">Сохранить</button>
            </form>
        </div>
    <?php endwhile; ?>
</div>
</body>
</html>
