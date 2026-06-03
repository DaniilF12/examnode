<?php
session_start();

// Уничтожаем все данные сессии
// После этого $_SESSION становится пустым
session_destroy();

// Отправляем на страницу входа
header("Location: login.php");
exit;
?>
