<?php
session_start();
include 'db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login'] ?? '');

    // Сразу хешируем пароль — будем сравнивать с md5 в базе
    $password = md5(trim($_POST['password'] ?? ''));

    // Ищем пользователя с таким логином И паролем одновременно
    $stmt = $conn->prepare("SELECT id, role FROM users WHERE login = ? AND password = ?");

    // "ss" — два строковых параметра
    $stmt->bind_param("ss", $login, $password);
    $stmt->execute();

    // bind_result() — привязываем результат к переменным
    $stmt->bind_result($id, $role);

    if ($stmt->fetch()) {
        // Пользователь найден — записываем в сессию кто вошёл
        // $_SESSION — хранится на сервере, живёт пока не закроешь браузер или logout
        $_SESSION['user_id'] = $id;
        $_SESSION['role']    = $role;

        // Если роль admin — идём в админку, иначе — в список заявок
        // Тернарный оператор: условие ? если_да : если_нет
        header("Location: " . ($role === 'admin' ? 'admin.php' : 'applications.php'));
        exit;
    } else {
        $error = 'Неверный логин или пароль';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход — Корочки.есть</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h1>Вход</h1>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post">
        <input type="text"     name="login"    placeholder="Логин"  required>
        <input type="password" name="password" placeholder="Пароль" required>
        <button type="submit">Войти</button>
    </form>

    <a href="register.php">Нет аккаунта? Зарегистрироваться</a>
</div>
</body>
</html>
