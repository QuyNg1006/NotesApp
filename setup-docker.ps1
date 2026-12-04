$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
if (Test-Path .env.docker) { Write-Host '.env.docker already exists; preserved.'; exit 0 }
function New-Secret { $b = New-Object byte[] 32; $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create(); try { $rng.GetBytes($b) } finally { $rng.Dispose() }; return ([BitConverter]::ToString($b)).Replace('-','').ToLowerInvariant() }
$b = New-Object byte[] 32; $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create(); try { $rng.GetBytes($b) } finally { $rng.Dispose() }
$text = Get-Content .env.docker.example -Raw
$text = $text -replace '(?m)^APP_KEY=?$', ('APP_KEY=base64:' + [Convert]::ToBase64String($b))
foreach ($key in @('DB_PASSWORD','MYSQL_ROOT_PASSWORD','REVERB_APP_KEY','REVERB_APP_SECRET')) { $text = $text -replace "(?m)^$key=?$", ($key + '=' + (New-Secret)) }
[IO.File]::WriteAllText((Join-Path $PSScriptRoot '.env.docker'), $text, (New-Object System.Text.UTF8Encoding($false)))
Write-Host 'Created .env.docker with local credentials. Edit SMTP if needed.'
