param(
    [switch]$TestMode
)

$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot

$url = 'http://127.0.0.1:8000'

Write-Host '======================================================================' -ForegroundColor Cyan
Write-Host '   TIKLAAL PAZARYERI - YUKSEK PERFORMANS SUNUCUSU (OPcache Aktif)' -ForegroundColor Cyan
Write-Host '======================================================================' -ForegroundColor Cyan
Write-Host ''

$phpCommand = Get-Command php -ErrorAction SilentlyContinue
if ($null -ne $phpCommand) {
    $phpBin = $phpCommand.Source
} else {
    $wingetPhp = Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe'
    if (Test-Path -LiteralPath $wingetPhp) {
        $phpBin = $wingetPhp
    } else {
        Write-Host '[HATA] PHP 8.3 bulunamadi. Lutfen PHP kurulumunu kontrol edin.' -ForegroundColor Red
        exit 1
    }
}

if (-not (Test-Path -LiteralPath (Join-Path $PSScriptRoot '.env'))) {
    Copy-Item -LiteralPath (Join-Path $PSScriptRoot '.env.example') -Destination (Join-Path $PSScriptRoot '.env')
}

if (-not (Test-Path -LiteralPath (Join-Path $PSScriptRoot 'vendor\autoload.php'))) {
    Write-Host '[HATA] vendor klasoru bulunamadi. Once composer install calistirin.' -ForegroundColor Red
    exit 1
}

# 8000 portunda calisan eski bir PHP sureci varsa temizle
$existingConnections = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue
if ($existingConnections) {
    foreach ($conn in $existingConnections) {
        $oldProc = Get-Process -Id $conn.OwningProcess -ErrorAction SilentlyContinue
        if ($oldProc -and $oldProc.ProcessName -match '^php') {
            Write-Host "Eski sunucu sureci durduruluyor (PID: $($oldProc.Id))..." -ForegroundColor Yellow
            Stop-Process -Id $oldProc.Id -Force -ErrorAction SilentlyContinue
        }
    }
    Start-Sleep -Milliseconds 500
}

$phpDir = Split-Path -Parent $phpBin
$opcacheDll = Join-Path $phpDir 'ext\php_opcache.dll'
$publicDir = Join-Path $PSScriptRoot 'public'
# Bosluk ve Turkce karakter icermeyen goreli yol (PowerShell Start-Process tirnak hatasini %100 onler)
$routerRelative = '..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'

$argParts = @()
if (Test-Path -LiteralPath $opcacheDll) {
    $argParts += "-d `"zend_extension=$opcacheDll`""
    $argParts += '-d opcache.enable=1'
    $argParts += '-d opcache.enable_cli=1'
    $argParts += '-d opcache.memory_consumption=256'
    $argParts += '-d opcache.interned_strings_buffer=32'
    $argParts += '-d opcache.max_accelerated_files=20000'
    $argParts += '-d opcache.revalidate_freq=2'
}
$argParts += '-d realpath_cache_size=4096K'
$argParts += '-d realpath_cache_ttl=3600'
$argParts += '-S 127.0.0.1:8000'
$argParts += $routerRelative

$argString = $argParts -join ' '

Write-Host 'Sunucu baslatiliyor ve onbellek isitiliyor, lutfen bekleyin...' -ForegroundColor Yellow

$serverProc = Start-Process -FilePath $phpBin -ArgumentList $argString -WorkingDirectory $publicDir -NoNewWindow -PassThru

$ready = $false
$lastError = 'Sunucudan yanit alinamadi.'

for ($i = 0; $i -lt 60; $i++) {
    Start-Sleep -Milliseconds 500

    if ($serverProc.HasExited) {
        $lastError = "PHP sunucusu beklenmedik sekilde kapandi (Kod: $($serverProc.ExitCode))."
        break
    }

    try {
        $res = Invoke-WebRequest -Uri $url -TimeoutSec 5 -UseBasicParsing
        if ($res.StatusCode -ge 200 -and $res.StatusCode -lt 400 -and $res.Content -match 'csrf-token') {
            $ready = $true
            break
        }
    } catch {
        $lastError = $_.Exception.Message
    }
}

if (-not $ready) {
    if (-not $serverProc.HasExited) {
        Stop-Process -Id $serverProc.Id -Force -ErrorAction SilentlyContinue
    }
    Write-Host "[HATA] Site acilamadi: $lastError" -ForegroundColor Red
    exit 1
}

foreach ($route in @('/kategori/elektronik', '/sepet', '/login')) {
    try {
        Invoke-WebRequest -Uri ($url + $route) -TimeoutSec 5 -UseBasicParsing | Out-Null
    } catch {
    }
}

if ($TestMode) {
    Write-Host "TEST BASARILI: $url 200 OK ve csrf-token dogrulandi!" -ForegroundColor Green
    Stop-Process -Id $serverProc.Id -Force -ErrorAction SilentlyContinue
    exit 0
}

Start-Process $url

Write-Host ''
Write-Host '======================================================================' -ForegroundColor Green
Write-Host "   SITE HAZIR VE TARAYICIDA ACILDI: $url" -ForegroundColor Green
Write-Host '   Sunucuyu kapatmak icin bu pencereyi kapatabilir veya Ctrl+C basabilirsiniz.' -ForegroundColor White
Write-Host '======================================================================' -ForegroundColor Green
Write-Host ''

Wait-Process -Id $serverProc.Id
