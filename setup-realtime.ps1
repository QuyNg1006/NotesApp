$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
if (!(Test-Path .env)) { throw 'Create .env and configure APP_KEY/MySQL first.' }
composer require laravel/reverb --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'Composer require failed.' }
php artisan vendor:publish --provider="Laravel\Reverb\ReverbServiceProvider" --tag=reverb-config
if ($LASTEXITCODE -ne 0) { throw 'Reverb configuration publish failed.' }
$envFile = Join-Path $PSScriptRoot '.env'
$lines = [System.Collections.Generic.List[string]]::new()
Get-Content $envFile | ForEach-Object { $lines.Add($_) }
function Set-EnvValue($key, $value) {
    for ($i=0; $i -lt $lines.Count; $i++) { if ($lines[$i] -match ('^'+[regex]::Escape($key)+'=')) { $lines[$i] = "$key=$value"; return } }
    $lines.Add("$key=$value")
}
function New-RandomHex { $b=New-Object byte[] 24; $rng=[System.Security.Cryptography.RandomNumberGenerator]::Create(); try { $rng.GetBytes($b) } finally { $rng.Dispose() }; return ([BitConverter]::ToString($b)).Replace('-','').ToLowerInvariant() }
Set-EnvValue 'BROADCAST_CONNECTION' 'reverb'
foreach ($key in @('REVERB_APP_ID','REVERB_APP_KEY','REVERB_APP_SECRET')) {
    if (!($lines | Where-Object { $_ -match ('^'+$key+'=.+$') })) { Set-EnvValue $key (New-RandomHex) }
}
Set-EnvValue 'REVERB_HOST' '127.0.0.1'
Set-EnvValue 'REVERB_PORT' '8081'
Set-EnvValue 'REVERB_SCHEME' 'http'
Set-EnvValue 'REVERB_SERVER_HOST' '127.0.0.1'
Set-EnvValue 'REVERB_SERVER_PORT' '8081'
[System.IO.File]::WriteAllLines($envFile, $lines, (New-Object System.Text.UTF8Encoding($false)))
php artisan config:clear
if ($LASTEXITCODE -ne 0) { throw 'Config clear failed.' }
Write-Host 'Realtime setup complete. Run php artisan reverb:start --host=127.0.0.1 --port=8081 in a separate terminal.'
