# Ejecutar con pwsh -File desde la raíz de la copia privada reconstruida.
$ErrorActionPreference = 'Stop'
$root = (Get-Location).Path
if ($root -notmatch '^C:\\laragon\\www\\laravel11_admin\\storage\\framework\\crm-check-41\\[a-zA-Z0-9_-]+$') { throw 'Copia no autorizada' }
if ((Get-ChildItem -Force -Filter '.env*') -or (Test-Path public/hot) -or
    (Test-Path bootstrap/cache/config.php) -or (Get-ChildItem bootstrap/cache/routes*.php) -or
    $env:DB_URL -or $env:APP_CONFIG_CACHE -or $env:APP_RUNNING_IN_CONSOLE -or
    (Get-NetTCPConnection -LocalPort 18764 -State Listen -ErrorAction SilentlyContinue)) { throw 'Aislamiento' }
$env:CRM_PHP = (Get-Item C:/laragon/bin/php/php-8.4*/php.exe).FullName
$env:CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe'
$env:APP_ENV = 'testing'
$env:APP_URL = 'http://127.0.0.1:18764'
$env:PLAYWRIGHT_BASE_URL = $env:APP_URL
$env:APP_DEBUG = 'false'
$env:APP_KEY = 'base64:' + [Convert]::ToBase64String([Security.Cryptography.RandomNumberGenerator]::GetBytes(32))
$env:AUTH_STRICT = 'false'
$env:DB_CONNECTION = 'sqlite'
$env:MAIL_MAILER = 'array'
$env:QUEUE_CONNECTION = 'sync'
$env:FILESYSTEM_DISK = 'local'
$env:SESSION_DRIVER = 'file'
$env:SESSION_COOKIE = 'access1202'
$env:SESSION_SECURE_COOKIE = 'false'
$env:CACHE_STORE = 'file'
$env:LOG_CHANNEL = 'single'
$env:CRM_RUN = 'access1202-' + [guid]::NewGuid().ToString('N')
$dir = (New-Item -ItemType Directory -Path "storage/framework/$env:CRM_RUN").FullName
$env:DB_DATABASE = (New-Item -ItemType File -Path "$dir/test.sqlite").FullName
$env:CRM_PASS = [guid]::NewGuid().ToString('N')
$opts = @('-d','auto_prepend_file=block.php','-d','disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,mail')
& $env:CRM_PHP @opts router162.php init *> "$dir/setup.log"
if ($LASTEXITCODE -or !(Test-Path "$dir/ids.json")) { throw 'Preparación' }
node cgi162.cjs *> "$dir/browser.log"
$rc = $LASTEXITCODE
$lines = Get-Content "$dir/browser.log"
$lines | Select-String '^(BODY|CHECK (page-errors|complete|back|forward)|PASS|BLOCKED|FAIL|BRIDGE|JSERROR)'
if ($rc -or ($lines -match '^BODY \d+ \d+ true$').Count -ne 6 -or
    ($lines -match '^CHECK ').Count -ne 29 -or !($lines -contains 'PASS') -or
    ($lines -match '^(BRIDGE|FAIL|JSERROR)') -or
    (Get-NetTCPConnection -LocalPort 18764 -State Listen -ErrorAction SilentlyContinue)) { throw 'Recorrido incompleto' }
