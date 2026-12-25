<?php
function icon($key){
    $paths=[
    'car'=>'M3 11l3-6h12l3 6v7H3z M3 11h18 M6 14h2m8 0h2 M5 18v2m14-2v2 M2 9h2m16 0h2',
    'home'=>'M2 11L12 3l10 8 M5 9v12h14V9 M10 21v-7h4v7 M16 6V4h3v5',
    'health'=>'M12 21C-7 9 6-1 12 7c6-8 19 2 0 14Z M5 12h4l2-3 2 6 2-3h4',
    'travel'=>'M2 13l8-4V4q2-5 4 0v5l8 4v2l-8-2v5l3 2v2l-5-1-5 1v-2l3-2v-5l-8 2Z',
    'arrow'=>'M4 12h16m-6-6 6 6-6 6','up'=>'M5 19 19 5M7 5h12v12',
    'user'=>'M16 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0 M4 21a8 7 0 0 1 16 0',
    'chat'=>'M21 11a9 8 0 0 1-12 8l-6 2 1-6a9 8 0 1 1 17-4Z M8 11h.1m4 0h.1m4 0h.1',
    'shield'=>'M12 2 3 6q0 12 9 16 9-4 9-16Z M8 12l3 3 5-6',
    'clock'=>'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0 M12 6v6l4 2',
    'file'=>'M5 2h10l4 4v16H5Z M9 11h6m-6 5h6','menu'=>'M3 6h18M3 12h18M3 18h18'];
    return '<svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="'.$paths[$key].'"/></svg>';
}
function page($title){
    global $user,$error;
    $links=[$user?'index':'welcome'=>'Главная','calculator'=>'Калькулятор','consultant'=>'Консультант'];
    if ($user) $links+=['applications'=>'Заявки','settings'=>'Настройки'];
    $current=basename($_SERVER['REQUEST_URI']==='/'?'index.php':explode('?',$_SERVER['REQUEST_URI'])[0],'.php');
?>
<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($title) ?> · InsureAI</title><link rel="stylesheet" href="/assets/css/style.css"><script defer src="/assets/js/app.js"></script></head>
<body><header><div class="wrap bar">
<a class="logo" href="/<?= $user?'index':'welcome' ?>.php" aria-label="InsureAI, главная"><svg viewBox="0 0 40 44" aria-hidden="true"><path fill="#00856b" d="M20 1 38 8v10Q37 34 20 43 2 34 2 18V8Z"/><path fill="white" d="m9 19 8 4L32 11 18 31Z"/></svg>Insure<span>AI</span></a>
<nav id="nav"><?php foreach($links as $url=>$label): ?><a <?= $current===$url?'aria-current="page"':'' ?> href="/<?= $url ?>.php"><?= $label ?></a><?php endforeach ?>
<?php if ($user): ?><form method="post" action="/logout.php"><?php csrf() ?><button class="link">Выйти</button></form><?php endif ?></nav>
<a class="btn navy" href="/<?= $user?'dashboard':'login' ?>.php"><?= icon('user') ?><?= $user?'Кабинет':'Войти' ?></a>
<button class="toggle" aria-label="Меню" aria-controls="nav" aria-expanded="false"><?= icon('menu') ?></button>
</div></header><main class="wrap">
<?php if ($error ?? false): ?><p class="error" role="alert"><?= h($error) ?></p><?php elseif(isset($_SESSION['notice'])): ?><p class="notice" role="status"><?= h($_SESSION['notice']) ?></p><?php endif; unset($_SESSION['notice']);
}
function endPage(){ ?>
</main><footer class="wrap">InsureAI · Учебный проект. Расчёты демонстрационные, реальные полисы не оформляются.</footer></body></html>
<?php }
function emailField($email){ ?><label>Электронная почта<input type="email" required name="email" autocomplete="email" value="<?= h($email) ?>"></label><?php }
function profileFields($name,$email){ ?><label>Имя<input name="name" required autocomplete="name" value="<?= h($name) ?>"></label><?php emailField($email); }
function quoteFields($q){ ?>
<label>Вид страхования<select name="type"><?php foreach(TYPES as $key=>$name): ?>
<option value="<?= $key ?>" <?= $key===$q['type']?'selected':'' ?>><?= $name ?></option><?php endforeach ?></select></label>
<label>Страховая сумма, ₽<input type="number" min="10000" max="100000000" name="sum" value="<?= h($q['sum']) ?>" required></label>
<label>Срок в месяцах<input type="number" min="1" max="36" name="months" value="<?= h($q['months']) ?>" required></label>
<?php }
function listing($rows){
    if (!$rows) echo '<p>Заявок пока нет. Начните с расчёта стоимости.</p>';
    foreach ($rows as $id=>$a): ?>
<a class="row" href="applications.php?id=<?= h($id) ?>"><?= icon($a['type']) ?><strong><?= TYPES[$a['type']] ?></strong><small><?= date('d.m.Y',$a['created']) ?></small><span><?= STATES[$a['status']] ?></span><b><?= money($a['cost']) ?></b><?= icon('arrow') ?></a>
<?php endforeach;
}
