# Local presentation only. Run from PowerShell with a configured local .env.
$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
$runtime = Join-Path $env:LOCALAPPDATA 'BusPHP85'
if (Test-Path -LiteralPath "$runtime\php.exe") {
    $env:Path = "$runtime;$env:Path"
}
$php = (Get-Command php.exe -ErrorAction Stop).Source
function Invoke-BusArtisan {
    & $php artisan @args
    if ($LASTEXITCODE -ne 0) { throw "Artisan failed: $args" }
}
if (!(Test-Path .env) -or !(Select-String -Path .env -Pattern '^APP_ENV=local$' -Quiet)) {
    throw 'Configure a local .env first. See PAYMENT.md.'
}
if (!(Test-Path vendor/autoload.php)) {
    if (Test-Path "$runtime\composer.phar") {
        & $php "$runtime\composer.phar" install --no-interaction --prefer-dist
    } else {
        composer install --no-interaction --prefer-dist
    }
    if ($LASTEXITCODE -ne 0) { throw 'Composer install failed.' }
}
if (Select-String -Path .env -Pattern '^APP_KEY=$' -Quiet) { Invoke-BusArtisan key:generate }
Invoke-BusArtisan migrate
Invoke-BusArtisan db:seed --class=DemoTransportSeeder --no-interaction
Invoke-BusArtisan transit:demo
Invoke-BusArtisan test --filter=PaymentTest
Write-Host 'http://127.0.0.1:8000/payment'
$worker = Start-Process -FilePath $php -ArgumentList 'artisan','schedule:work' -WindowStyle Hidden -PassThru
try {
    Invoke-BusArtisan serve --host=127.0.0.1 --port=8000 --tries=1
} finally {
    if (!$worker.HasExited) { $worker.Kill() }
}
