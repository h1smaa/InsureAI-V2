<?php
require 'functions.php';
if (!$post) deny('Используйте кнопку выхода.',405);
logoutUser();
go('login.php');
