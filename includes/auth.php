<?php
require __DIR__.'/../functions.php';
if ($user) go('index.php');
$login=field('login');
$name=field('name');
$email=field('email');
$pw=field('password');
if ($post){
    if ($register){
        $error=passwordError($pw) ?: registerUser($login,$pw,$name,$email);
        if (!$error){
            signIn(findUserByLogin($login));
            go('index.php','Аккаунт создан.');
        }
    } elseif (loginUser($login,$pw,field('remember')==='1')){
        go('index.php','Вы вошли в аккаунт.');
    } else $error='Неверный логин или пароль.';
}
$title=$register?'Регистрация':'Вход в кабинет';
page($title); ?>
<section class="box narrow">
<h1><?= $title ?></h1>
<?php if (!$register): ?><p>Добро пожаловать в InsureAI! <a href="welcome.php">О сервисе</a></p><?php endif ?>
<form method="post"><?php csrf(); ?>
<label>Логин<input name="login" autocomplete="username" value="<?= h($login) ?>" required></label>
<?php if ($register): ?><small>От 3 символов. Буквы, цифры и знак _.</small><?php profileFields($name,$email); endif ?>

<label>Пароль<input type="password" autocomplete="<?= $register?'new':'current' ?>-password" name="password" required></label>
<?php if ($register): ?>
<small>От 6 символов</small>
<label>Повторите пароль<input type="password" name="confirm" autocomplete="new-password" required></label>
<?php else: ?>
<label class="check"><input type="checkbox" name="remember" value="1"> Запомнить меня на 30 дней</label>
<?php endif ?>
<button><?= $register?'Создать аккаунт':'Войти' ?></button>
<a href="<?= $register?'login':'register' ?>.php"><?= $register?'Уже есть аккаунт? Войти':'Зарегистрироваться' ?></a>
</form></section><?php endPage(); ?>
