<?php
require 'functions.php';
protect();
if ($post){
    $passwordChange=field('action')==='password';
    $error=$passwordChange ? passwordError(field('password')) : '';
    if (!$error){
        $data=$passwordChange ? ['current'=>field('current'),'password'=>field('password')]
                              : ['name'=>field('name'),'email'=>field('email')];
        $error=updateUser($user['login'],$data);
    }
    if (!$error){
        $updated=findUserByLogin($user['login']);
        if ($passwordChange) remember($updated,false);
        signIn($updated);
        go('settings.php','Изменения сохранены.');
    }
}
page('Настройки'); ?>
<h1>Настройки</h1><div class="split">
<form method="post" class="box"><h2>Профиль</h2><?php csrf(); profileFields($user['name'],$user['email']); ?><button>Сохранить профиль</button></form>
<form method="post" class="box"><h2>Смена пароля</h2><?php csrf() ?>
<label>Текущий пароль<input type="password" name="current" autocomplete="current-password" required></label>
<label>Новый пароль<input type="password" name="password" autocomplete="new-password" required></label>
<label>Повторите новый пароль<input type="password" name="confirm" autocomplete="new-password" required></label>
<button name="action" value="password">Изменить пароль</button></form></div><?php endPage(); ?>
