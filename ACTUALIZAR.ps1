$ErrorActionPreference = 'Stop'
$source = Join-Path $PSScriptRoot 'app'
$destination = 'C:\xampp\htdocs\preverix-dia3\app'
$php = 'C:\xampp\php\php.exe'
if (-not (Test-Path "$destination\config.php")) { throw 'No se encontro app/config.php en XAMPP. No se modifico nada.' }
if (-not (Test-Path "$source\bootstrap.php")) { throw 'No se encontro app/bootstrap.php en el ZIP extraido.' }
if (-not (Test-Path $php)) { throw 'No se encontro PHP de XAMPP.' }
Write-Host 'Verificando PHP antes de copiar...' -ForegroundColor Cyan
Get-ChildItem $source -Filter '*.php' -File | ForEach-Object {
    & $php -l $_.FullName
    if ($LASTEXITCODE -ne 0) { throw "PHP invalido: $($_.Name). No se copio nada." }
}
$backup = Join-Path $env:USERPROFILE ('preverix-respaldo-app-' + (Get-Date -Format yyyyMMdd-HHmmss))
Copy-Item $destination $backup -Recurse -Force
Write-Host "Respaldo creado: $backup"
Get-ChildItem $source -Filter '*.php' -File | Where-Object { $_.Name -ne 'config.php' } | ForEach-Object {
    Copy-Item $_.FullName (Join-Path $destination $_.Name) -Force
}
New-Item -ItemType Directory -Path (Join-Path $destination 'assets') -Force | Out-Null
Get-ChildItem (Join-Path $source 'assets') -File | ForEach-Object {
    Copy-Item $_.FullName (Join-Path $destination 'assets') -Force
}
Write-Host 'OK: Pantallas PHP, CSS y JS actualizados. MySQL y config.php intactos.' -ForegroundColor Green
Start-Process 'http://localhost/preverix-dia3/app/directorio.php'
