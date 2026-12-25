# Отдельная демонстрационная копия без локальных пользователей и сессий.
$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
$php = (Get-Command php.exe).Source
$tunnel = (Get-Command cloudflared.exe).Source
$demo = Join-Path $env:TEMP ('InsureAI-demo-' + [guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Path $demo | Out-Null
Copy-Item -Path *.php,assets,includes -Destination $demo -Recurse
New-Item -ItemType Directory -Path "$demo/sessions" | Out-Null
# Cloudflare завершает HTTPS перед перенаправлением на локальный PHP.
Set-Content -LiteralPath "$demo/public.php" -Encoding ascii -Value '<?php $_SERVER["HTTPS"]="on"; require __DIR__."/router.php";'
$address = '127.0.0.1:18084'
$server = Start-Process -FilePath $php -WorkingDirectory $demo -ArgumentList '-d session.save_path=sessions -S 127.0.0.1:18084 -t assets public.php' -WindowStyle Hidden -PassThru
try {
    Start-Sleep -Milliseconds 900
    if ($server.HasExited) { throw 'Порт 18084 занят или PHP не запустился.' }
    Write-Host 'Демонстрация с отдельными данными. Используйте вымышленные данные.'
    Write-Host 'Ссылка появится ниже. Для остановки нажмите Ctrl+C.'
    & $tunnel tunnel --no-autoupdate --url "http://$address"
} finally {
    if (!$server.HasExited) { $server.Kill() }
    Write-Host "Временная папка демонстрации: $demo"
}
