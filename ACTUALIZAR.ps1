$ErrorActionPreference = 'Stop'
$dest = 'C:\xampp\htdocs\preverix-dia3\app'
if (!(Test-Path "$dest\config.php")) { throw 'No se encontro la instalacion existente.' }
$backup = Join-Path $env:USERPROFILE ('preverix-app-respaldo-' + (Get-Date -Format yyyyMMdd-HHmmss))
Copy-Item $dest $backup -Recurse
$php = 'C:\xampp\php\php.exe'
Get-ChildItem "$PSScriptRoot\app" -Filter *.php | ForEach-Object { & $php -l $_.FullName; if ($LASTEXITCODE -ne 0) { throw 'PHP invalido' } }
Get-ChildItem "$PSScriptRoot\app" -Exclude config.php | Copy-Item -Destination $dest -Recurse -Force
Write-Host 'Actualizacion aplicada. Base de datos intacta.'
Start-Process 'http://localhost/preverix-dia3/app/directorio.php'
