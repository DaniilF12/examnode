<?php
// ВСЕГДА первой строкой — запускаем сессию
session_start();

// Подключаем файл с подключением к БД
include 'db.php';

// Пустая переменная для ошибок — будем заполнять если что-то не так
$error = '';

// Проверяем — форма была отправлена или просто открыта страница
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Получаем данные из формы
    // trim() — убирает пробелы по краям
    // ?? '' — если поле вообще не пришло, берём пустую строку
    $login     = trim($_POST['login'] ?? '');
    $password  = trim($_POST['password'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $email     = trim($_POST['email'] ?? '');

    // ВАЛИДАЦИЯ — проверяем каждое поле по очереди
    // preg_match() — проверяет строку по шаблону (регулярное выражение)

    // Логин: только латиница и цифры, минимум 6 символов
    // ^ — начало строки, $ — конец строки
    // [a-zA-Z0-9] — любая латинская буква или цифра
    // {6,} — минимум 6 таких символов
    if (!preg_match('/^[a-zA-Z0-9]{6,}$/', $login)) {
        $error = 'Логин: только латиница и цифры, минимум 6 символов';

    // Пароль: минимум 8 символов
    // strlen() — считает длину строки
    } elseif (strlen($password) < 8) {
        $error = 'Пароль: минимум 8 символов';

    // ФИО: только кириллица и пробелы
    // А-Яа-яЁё — все русские буквы
    // \s — пробел
    // u — флаг для работы с кириллицей
    } elseif (!preg_match('/^[А-Яа-яЁё\s]+$/u', $full_name)) {
        $error = 'ФИО: только кириллица и пробелы';

    // Телефон: формат 8(XXX)XXX-XX-XX
    // \d — любая цифра, {3} — ровно 3 цифры
    } elseif (!preg_match('/^8\(\d{3}\)\d{3}-\d{2}-\d{2}$/', $phone)) {
        $error = 'Телефон: формат 8(XXX)XXX-XX-XX';

    // Email: стандартная проверка встроенной функцией PHP
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email: неверный формат';

    } else {
        // Валидация прошла — проверяем что такой логин ещё не занят

        // prepare() — защищённый запрос (защита от SQL-инъекций)
        // ? — место куда подставим значение
        $stmt = $conn->prepare("SELECT id FROM users WHERE login = ?");

        // bind_param() — подставляем значение вместо ?
        // "s" — тип данных string (строка)
        $stmt->bind_param("s", $login);
        $stmt->execute();

        // store_result() нужен чтобы num_rows заработал
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            // Нашли пользователя с таким логином — занят
            $error = 'Такой логин уже занят';
        } else {
            // Логин свободен — хешируем пароль и записываем в БД
            // md5() — хеширование пароля (не храним пароль в открытом виде)
            $pass_md5 = md5($password);

            $stmt2 = $conn->prepare(
                "INSERT INTO users (login, password, full_name, phone, email) VALUES (?,?,?,?,?)"
            );
            // "sssss" — пять строковых параметров
            $stmt2->bind_param("sssss", $login, $pass_md5, $full_name, $phone, $email);
            $stmt2->execute();

            // Перенаправляем на страницу входа
            // exit — ОБЯЗАТЕЛЬНО после header, иначе редирект не сработает
            header("Location: login.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация — Корочки.есть</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h1>Регистрация</h1>

    <?php if ($error): ?>
        <!-- Показываем ошибку если она есть -->
        <!-- htmlspecialchars() — защита от XSS (вредоносный код в тексте) -->
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post">
        <!-- name="login" — должно совпадать с $_POST['login'] выше -->
        <input type="text"     name="login"     placeholder="Логин"           required>
        <input type="password" name="password"  placeholder="Пароль"          required>
        <input type="text"     name="full_name" placeholder="ФИО"             required>
        <input type="text"     name="phone"     placeholder="8(XXX)XXX-XX-XX" required>
        <input type="email"    name="email"     placeholder="Email"           required>
        <button type="submit">Зарегистрироваться</button>
    </form>

    <a href="login.php">Уже есть аккаунт? Войти</a>
</div>
</body>
</html>
