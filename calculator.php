<?php
require 'functions.php';
$type=field('type',$_GET);
$q=['type'=>isset(TYPES[$type])?$type:'car','sum'=>1000000,'months'=>12];
$result=null;
if (isset($_GET['resume'],$_SESSION['quote'])) $q=$result=$_SESSION['quote'];
if ($post){
    if ($result=quoteData($_POST)){
        $q=$_SESSION['quote']=$result;
        if (field('action')==='apply') go($user?'applications.php?quote=1':'login.php','Расчёт сохранён. Продолжите оформление заявки.');
    } else $error='Проверьте сумму от 10 000 до 100 000 000 ₽ и срок от 1 до 36 целых месяцев.';
}
page('Калькулятор'); ?>
<h1>Страховой калькулятор</h1><div class="split">
<form method="post" class="box"><?php csrf(); quoteFields($q); ?><button>Рассчитать стоимость</button></form>
<section class="box">
<?php if ($result): ?><h2><?= TYPES[$q['type']] ?> · <?= money($q['cost']) ?></h2>
<p><?= money($q['sum']) ?> × <?= RATES[$q['type']] ?>% × <?= $q['months'] ?> / 12</p>
<form method="post"><?php csrf(); foreach(['type','sum','months'] as $key): ?><input type="hidden" name="<?= $key ?>" value="<?= h($q[$key]) ?>"><?php endforeach ?>
<button name="action" value="apply"><?= $user?'Создать заявку':'Войти для оформления' ?></button></form>
<?php else: ?><h2>Как считается стоимость</h2><p>Страховая сумма × годовая ставка × срок в месяцах / 12. Округляем до копеек.</p><?php endif ?>
<?php foreach(TYPES as $key=>$label): ?><p><?= $label ?> · <?= RATES[$key] ?>% в год</p><?php endforeach ?>
<small>Расчёт демонстрационный. Ставки не являются реальными страховыми тарифами.</small></section></div>
<?php endPage(); ?>
