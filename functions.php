<?php
ini_set('display_errors','0');
set_exception_handler(function(Throwable $e){
    error_log($e->getMessage());
    http_response_code(500);
    exit('Не удалось обработать запрос. Проверьте доступ к хранилищу.');
});
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
ini_set('session.use_strict_mode','1');
ini_set('session.use_only_cookies','1');
session_name('INSURESID');
$cookie = ['path'=>'/', 'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
           'httponly'=>true, 'samesite'=>'Lax'];
session_set_cookie_params($cookie);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$post = $_SERVER['REQUEST_METHOD'] === 'POST';

function field($key, $source=null){
    $v = ($source ?? $_POST)[$key] ?? '';
    return is_string($v) ? $v : '';
}
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf(){ echo '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">'; }
function go($page, $message=''){
    if ($message) $_SESSION['notice']=$message;
    header('Location: '.$page, true, 303);
    exit;
}
function deny($message='Заявка не найдена', $code=404){
    http_response_code($code);
    exit('<meta charset="utf-8">'.h($message).' <a href="/">На главную</a>');
}
if ($post && !hash_equals($_SESSION['csrf'],field('csrf'))) deny('Обновите страницу и повторите действие.',403);

const DATA_DIR=__DIR__.'/data';
function ensureDataDir(){
    if (!is_dir(DATA_DIR) && !mkdir(DATA_DIR,0700,true) && !is_dir(DATA_DIR))
        throw new RuntimeException('data');
    if (!is_writable(DATA_DIR)) throw new RuntimeException('data permission');
    foreach (['users','applications','tokens'] as $name){
        $file=DATA_DIR.'/'.$name.'.txt';
        if (!is_file($file)) fclose(fopen($file,'ab'));
    }
}

// Один замок на операцию чтения или на весь цикл чтение → изменение → запись.
function locked($write, callable $task){
    $lock=fopen(DATA_DIR.'/storage.lock','c');
    if (!$lock || !flock($lock,$write ? LOCK_EX : LOCK_SH)) throw new RuntimeException('lock');
    try { return $task(); } finally { fclose($lock); }
}
function readText($path){
    $text=file_get_contents($path);
    if ($text===false) throw new RuntimeException('read');
    return $text;
}
function writeText($path,$text){
    $tmp=$path.'.tmp';
    if (file_put_contents($tmp,$text)!==strlen($text) || !rename($tmp,$path))
        throw new RuntimeException('write');
}
function validateLogin($login){
    return is_string($login) && preg_match('/^[\p{L}\p{Nd}_]{3,}$/uD',$login)===1;
}
function validatePassword($password){
    return is_string($password) && preg_match('/^.{6,}$/usD',$password)===1;
}
function validateName($name){
    return is_string($name) && preg_match('/^\p{L}{2,}$/uD',$name)===1;
}
function validateEmail($email){
    return is_string($email) && !str_contains($email,'|') && filter_var($email,FILTER_VALIDATE_EMAIL)!==false;
}
function profileError($name,$email){
    if (!validateName($name)) return 'Имя должно содержать минимум две буквы, без пробелов и других знаков.';
    if (!validateEmail($email)) return 'Укажите корректный адрес почты без символа |.';
    return '';
}
function passwordError($pw){
    if (!validatePassword($pw)) return 'Пароль должен содержать минимум 6 символов.';
    return $pw!==field('confirm') ? 'Пароли не совпадают.' : '';
}

// Внутри блокировки читаем пять полей в порядке, заданном методичкой.
function readUsers(){
    $rows=[];
    $lines=file(DATA_DIR.'/users.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines===false) throw new RuntimeException('users');
    foreach ($lines as $line){
        $parts=explode('|',$line);
        if (count($parts)!==5) throw new RuntimeException('users format');
        [$login,$password,$name,$email,$registered]=$parts;
        $rows[$login]=compact('login','password','name','email','registered');
    }
    return $rows;
}
function getAllUsers(){
    return locked(false,fn()=>readUsers());
}
function findUserByLogin($login){
    return validateLogin($login) ? (getAllUsers()[$login] ?? null) : null;
}
function writeUsers($rows){
    $text='';
    foreach ($rows as $u){
        $text.=implode('|',[$u['login'],$u['password'],$u['name'],$u['email'],$u['registered']])."\n";
    }
    writeText(DATA_DIR.'/users.txt',$text);
}
function saveUser($user){
    return locked(true,function() use($user){
        $rows=readUsers();
        if (isset($rows[$user['login']])) return 'Этот логин уже занят.';
        if (in_array($user['email'],array_column($rows,'email'),true)) return 'Эта почта уже используется.';
        $rows[$user['login']]=$user;
        writeUsers($rows);
        return '';
    });
}
function updateUser($login, $new_data){
    return locked(true,function() use($login,$new_data){
        $rows=readUsers();
        if (!isset($rows[$login])) return 'Пользователь не найден.';
        $u=&$rows[$login];
        if (isset($new_data['password'])){
            if (!password_verify($new_data['current'],$u['password'])) return 'Текущий пароль неверен.';
            if (!validatePassword($new_data['password'])) return 'Введите минимум 6 символов.';
            $u['password']=password_hash($new_data['password'],PASSWORD_ARGON2ID);
        } else {
            $name=$new_data['name'];
            $email=strtolower($new_data['email']);
            if ($err=profileError($name,$email)) return $err;
            foreach ($rows as $other){
                if ($other['login']!==$login && $other['email']===$email) return 'Эта почта уже используется.';
            }
            $u['name']=$name;
            $u['email']=$email;
        }
        writeUsers($rows);
        return '';
    });
}
function registerUser($login, $password, $name, $email){
    if (!validateLogin($login)) return 'Логин от 3 символов. Разрешены буквы, цифры и знак _.';
    if (!validatePassword($password)) return 'Пароль должен содержать минимум 6 символов.';
    if ($err=profileError($name,$email)) return $err;
    $email=strtolower($email);
    $password=password_hash($password,PASSWORD_ARGON2ID);
    $registered=gmdate('Y-m-d H:i:s');
    return saveUser(compact('login','password','name','email','registered'));
}
function signIn($u){
    session_regenerate_id(true);
    $_SESSION=['quote'=>$_SESSION['quote'] ?? null,'user_login'=>$u['login'],
        'name'=>$u['name'],'email'=>$u['email'],'version'=>hash('sha256',$u['password']),
        'csrf'=>bin2hex(random_bytes(32))];
}
function readTokens(){
    $text=readText(DATA_DIR.'/tokens.txt');
    return $text==='' ? [] : json_decode($text,true,512,JSON_THROW_ON_ERROR);
}
function remember($u,$enabled){
    global $cookie;
    $token=$enabled ? bin2hex(random_bytes(32)) : '';
    $until=$enabled ? time()+30*86400 : 1;
    locked(true,function() use($u,$token,$until){
        $rows=readTokens();
        unset($rows[$u['login']]);
        if ($token!=='') $rows[$u['login']]=['hash'=>hash_hmac('sha256',$token,$u['password']),'until'=>$until];
        writeText(DATA_DIR.'/tokens.txt',json_encode($rows,JSON_THROW_ON_ERROR));
    });
    setcookie('insure_remember',$token,$cookie+['expires'=>$until]);
}
function loginUser($login, $password, $remember){
    $u=findUserByLogin($login);
    if (!$u || !password_verify($password,$u['password'])) return false;
    signIn($u);
    remember($u,$remember);
    return true;
}
function logoutUser(){
    global $cookie;
    if ($u=getCurrentUser()) remember($u,false);
    else setcookie('insure_remember','',$cookie+['expires'=>1]);
    $_SESSION=[];
    session_destroy();
    setcookie(session_name(),'',$cookie+['expires'=>1]);
}
function getCurrentUser(){
    if (!isset($_SESSION['user_login'])) return null;
    $u=findUserByLogin($_SESSION['user_login']);
    if (!$u || ($_SESSION['version'] ?? '')!==hash('sha256',$u['password'])) return null;
    $_SESSION['name']=$u['name'];
    $_SESSION['email']=$u['email'];
    return $u;
}
function isLoggedIn(){
    return isset($_SESSION['user_login']) && getCurrentUser()!==null;
}
function protect(){
    if (!isLoggedIn()) go('login.php','Для продолжения войдите в аккаунт.');
}
ensureDataDir();
$user=getCurrentUser();
$token=field('insure_remember',$_COOKIE);
if (!$user && !$post && preg_match('/^[a-f0-9]{64}$/D',$token)){
    $tokens=locked(false,fn()=>readTokens());
    foreach (getAllUsers() as $candidate){
        $entry=$tokens[$candidate['login']] ?? null;
        if ($entry && $entry['until']>time() && hash_equals($entry['hash'],hash_hmac('sha256',$token,$candidate['password']))){
            $user=$candidate;
            signIn($user);
            break;
        }
    }
}
const TYPES=['car'=>'Автомобиль','home'=>'Недвижимость','health'=>'Здоровье','travel'=>'Путешествия'];
const RATES=['car'=>4,'home'=>0.4,'health'=>3,'travel'=>1.2];
const STATES=['Черновик','На рассмотрении','Отозвана'];
function quoteData($source){
    $type=field('type',$source);
    $sum=filter_var(field('sum',$source),FILTER_VALIDATE_INT);
    $months=filter_var(field('months',$source),FILTER_VALIDATE_INT);
    if (!isset(TYPES[$type]) || $sum<10000 || $sum>100000000 || $months<1 || $months>36) return null;
    $cost=round($sum*RATES[$type]/100*$months/12,2);
    return compact('type','sum','months','cost');
}
function money($n){ return number_format($n,round($n)!= $n ? 2 : 0,',',' ').' ₽'; }
function validateItem($data){
    if (!is_array($data)) return null;
    $q=quoteData($data);
    $state=field('status',$data);
    return $q && in_array($state,['0','1','2'],true) ? $q+['status'=>(int)$state] : null;
}
function itemPath($id){
    if (!is_string($id) && !is_int($id)) return null;
    if (!preg_match('/^[1-9][0-9]{0,18}$/D',(string)$id)) return null;
    return DATA_DIR.'/application_'.$id.'.txt';
}
function readItem($id,$user_login){
    $path=itemPath($id);
    if (!$path || is_link($path) || !is_file($path)) return null;
    $item=json_decode(readText($path),true,512,JSON_THROW_ON_ERROR);
    return $item['user_login']===$user_login && (string)$item['id']===(string)$id ? $item : null;
}
function getAllItems($user_login){
    return locked(false,function() use($user_login){
        $rows=[];
        foreach (glob(DATA_DIR.'/application_*.txt') as $path){
            $id=substr(basename($path),12,-4);
            if ($a=readItem($id,$user_login)) $rows[$id]=$a;
        }
        krsort($rows,SORT_NUMERIC);
        return $rows;
    });
}
function getItemById($id, $user_login){
    return locked(false,fn()=>readItem($id,$user_login));
}
// Общий счётчик резервирует номер даже при одновременном создании заявок.
function getNextId($user_login){
    if (!validateLogin($user_login)) throw new InvalidArgumentException('login');
    return locked(true,function(){
        $counter=DATA_DIR.'/applications.txt';
        $value=trim(readText($counter));
        if ($value!=='' && !ctype_digit($value)) throw new RuntimeException('counter');
        $id=(int)$value;
        do { ++$id; } while (file_exists(itemPath($id)));
        writeText($counter,(string)$id);
        return (string)$id;
    });
}
function saveItem($user_login, $data){
    if (!$input=validateItem($data)) return null;
    $id=getNextId($user_login);
    return locked(true,function() use($id,$user_login,$input){
        $a=$input+compact('id','user_login')+['created'=>time()];
        writeText(itemPath($id),json_encode($a,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        return $id;
    });
}
function updateItem($id, $user_login, $data){
    if (!$input=validateItem($data)) return false;
    return locked(true,function() use($id,$user_login,$input){
        $old=readItem($id,$user_login);
        if (!$old) return false;
        writeText(itemPath($id),json_encode($input+$old,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        return true;
    });
}
function deleteItem($id, $user_login){
    return locked(true,function() use($id,$user_login){
        if (!readItem($id,$user_login)) return false;
        return unlink(itemPath($id));
    });
}
require __DIR__.'/includes/ui.php';
