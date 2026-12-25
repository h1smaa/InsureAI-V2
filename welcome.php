<?php require 'functions.php'; page('Страхование онлайн'); ?>
<section class="hero"><div>
<h1>Страхование<br>без сложностей</h1>
<p>Выберите, что хотите защитить, рассчитайте стоимость и оформите заявку онлайн.</p>
<div class="actions"><a class="btn" href="calculator.php">Рассчитать стоимость <?= icon('arrow') ?></a><a class="talk" href="consultant.php"><?= icon('chat') ?> Консультант</a></div>
<?php if (!$user): ?><p class="guest">Добро пожаловать! <a href="login.php">Войти</a> · <a href="register.php">Регистрация</a></p><?php endif ?>
</div></section>
<section><h2>Виды страхования</h2>
<div class="products">
<?php $desc=['car'=>'Защита от ДТП и угона','home'=>'Для квартиры и дома','health'=>'Медицинская помощь','travel'=>'Помощь в поездках'];
foreach(TYPES as $key=>$name): ?>
<a href="calculator.php?type=<?= $key ?>"><div><?= icon($key).icon('up') ?></div><h3><?= $name ?></h3><span><?= $desc[$key] ?></span></a>
<?php endforeach ?>
<?php if (!$user): ?><p class="guest">Добро пожаловать! <a href="login.php">Войти</a> · <a href="register.php">Регистрация</a></p><?php endif ?>
</div></section>
<section class="benefits">
<div><?= icon('clock') ?><h3>Быстрый расчёт</h3>Укажите сумму и срок, чтобы узнать стоимость до регистрации.</div>
<div><?= icon('shield') ?><h3>Прозрачные условия</h3>Формула и годовые ставки доступны в калькуляторе.</div>
<div><?= icon('file') ?><h3>Заявки под рукой</h3>Сохраняйте черновики и отслеживайте статус в кабинете.</div>
</section><?php endPage(); ?>
