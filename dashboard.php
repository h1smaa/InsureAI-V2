<?php
require 'functions.php';
protect();
$rows=getAllItems($_SESSION['user_login']);
page('Кабинет'); ?>
<h1>Здравствуйте, <?= h($user['name']) ?>!</h1>
<div class="actions"><a class="btn" href="applications.php?new=1">Создать заявку <?= icon('arrow') ?></a><a href="calculator.php">Калькулятор</a><a href="welcome.php">Виды страхования</a><a href="settings.php">Настройки</a></div>
<?php if (isset($_SESSION['quote'])): ?><p class="notice"><a href="applications.php?quote=1">Оформить заявку по последнему расчёту · <?= money($_SESSION['quote']['cost']) ?></a></p><?php endif ?>
<section class="products stats"><div>Всего заявок<strong><?= count($rows) ?></strong></div>
<?php foreach(STATES as $i=>$label): $n=count(array_filter($rows,fn($a)=>$a['status']===$i)); ?>
<div><?= $label ?><strong><?= $n ?></strong><progress aria-label="<?= $label ?>" max="<?= max(1,count($rows)) ?>" value="<?= $n ?>"></progress></div>
<?php endforeach ?></section><section class="box"><h2>Последние заявки</h2><?php listing(array_slice($rows,0,5,true)) ?><p><a href="applications.php">Все заявки →</a></p></section>
<?php endPage(); ?>
