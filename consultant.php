<?php require 'functions.php'; page('Консультант'); ?>
<section class="box chat"><h1>Страховой консультант</h1>
<small>Локальный справочник ищет ответы по ключевым словам. Это не нейросеть.</small>
<div id="messages" role="log" aria-live="polite"><p>Здравствуйте! Подскажу, как выбрать страхование, рассчитать стоимость и подать заявку.</p></div>
<div class="actions" id="ideas"><button>Какие нужны документы?</button><button>Сколько стоит страховка?</button><button>Как подать заявку?</button></div>
<form id="ask"><input aria-label="Ваш вопрос" placeholder="Введите вопрос" maxlength="500" required><button aria-label="Отправить"><?= icon('arrow') ?></button></form>
<p><a href="calculator.php">Перейти к расчёту →</a></p></section><?php endPage(); ?>
