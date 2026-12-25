<?php
require 'functions.php';
protect();
$id=field('id',$_GET);
$login=$_SESSION['user_login'];
$a=isset($_GET['id']) ? getItemById($id,$login) : null;
if (isset($_GET['id']) && !$a) deny();
$edit=isset($_GET['edit']) || isset($_GET['new']) || isset($_GET['quote']);
$q=$a ?? (isset($_GET['quote']) ? ($_SESSION['quote'] ?? null) : null)
    ?? ['type'=>'car','sum'=>1000000,'months'=>12];
if ($post){
    if (field('action')==='delete'){
        if (!$a || !deleteItem($id,$login)) deny('Не удалось удалить заявку.');
        go('applications.php','Заявка удалена.');
    }
    if (!validateItem($_POST)){
        $error='Выберите вид и статус, укажите от 10 000 до 100 000 000 ₽ и от 1 до 36 целых месяцев.';
        $edit=true;
    } else {
        if ($a){
            if (!updateItem($id,$login,$_POST)) deny();
        } else {
            $id=saveItem($login,$_POST);
            if (!$id) deny('Не удалось сохранить заявку.',422);
        }
        unset($_SESSION['quote']);
        go('applications.php?id='.$id,'Заявка сохранена.');
    }
}
if (!$edit && !$a){
    $rows=getAllItems($login);
    $sort=field('sort',$_GET);
    uasort($rows,fn($x,$y)=>($sort==='old'?1:-1)*([$x['created'],(int)$x['id']] <=> [$y['created'],(int)$y['id']]));
    if ($sort==='name') uasort($rows,fn($x,$y)=>strcmp(TYPES[$x['type']],TYPES[$y['type']]));
    if ($sort==='cost') uasort($rows,fn($x,$y)=>$y['cost']<=>$x['cost']);
}

page('Заявки');
if ($edit): ?>
<section class="box narrow"><h1><?= $a?'Изменить заявку':'Новая заявка' ?></h1>
<form method="post"><?php csrf(); quoteFields($q); ?>
<label>Статус<select name="status"><?php foreach(STATES as $i=>$label): ?>
<option value="<?= $i ?>" <?= ($a['status'] ?? 0)===$i?'selected':'' ?>><?= $label ?></option>
<?php endforeach ?></select></label>
<small>Стоимость пересчитается при сохранении. Статусы учебные, вы меняете их самостоятельно.</small>
<button>Сохранить заявку</button><a href="applications.php">Отмена</a></form></section>
<?php elseif ($a): ?>
<section class="box narrow"><h1><?= TYPES[$a['type']] ?></h1>
<small>№ <?= h($id) ?> · <?= date('d.m.Y H:i',$a['created']) ?> UTC</small>
<p>Владелец · <?= h($user['name']) ?> (<?= h($a['user_login']) ?>)</p><p>Статус · <?= STATES[$a['status']] ?></p>
<p>Сумма · <?= money($a['sum']) ?></p><p>Срок · <?= $a['months'] ?> мес.</p>
<h3>Стоимость · <?= money($a['cost']) ?></h3>
<div class="actions"><a class="btn" href="?id=<?= h($id) ?>&amp;edit=1">Изменить</a>
<form method="post" class="delete"><?php csrf() ?><button class="link" name="action" value="delete">Удалить</button></form></div>
<p><a href="applications.php">← Все заявки</a></p></section>
<?php else: ?><h1>Мои заявки</h1><div class="box"><a href="?new=1" class="btn">Создать заявку <?= icon('arrow') ?></a><form method="get" class="actions sorting">
<label>Сортировка<select name="sort">
<?php foreach (['new'=>'Сначала новые','old'=>'Сначала старые','name'=>'По виду страхования','cost'=>'По убыванию стоимости'] as $key=>$label): ?>
<option value="<?= $key ?>" <?= $sort===$key?'selected':'' ?>><?= $label ?></option>
<?php endforeach ?></select></label><button class="navy">Применить</button></form>
<?php listing($rows) ?></div>
<?php endif; endPage(); ?>
