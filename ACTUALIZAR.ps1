$ErrorActionPreference = 'Stop'
$source = Join-Path $PSScriptRoot 'app'
$destination = 'C:\xampp\htdocs\preverix-dia3\app'
$php = 'C:\xampp\php\php.exe'
if (-not (Test-Path "$destination\config.php")) { throw 'No se encontro app/config.php en XAMPP. No se modifico nada.' }
if (-not (Test-Path "$source\bootstrap.php")) { throw 'No se encontro app/bootstrap.php en el ZIP extraido.' }
if (-not (Test-Path $php)) { throw 'No se encontro PHP de XAMPP.' }
Write-Host 'Verificando PHP antes de copiar...' -ForegroundColor Cyan
Get-ChildItem $source -Filter '*.php' -File -Recurse | Where-Object { $_.Name -ne 'config.php' } | ForEach-Object {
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
$services = Join-Path $destination 'services'
New-Item -ItemType Directory -Path $services -Force | Out-Null
Get-ChildItem (Join-Path $source 'services') -Filter '*.php' -File | ForEach-Object {
    Copy-Item $_.FullName $services -Force
}
$prompts = Join-Path (Split-Path $destination) 'prompts'
New-Item -ItemType Directory -Path $prompts -Force | Out-Null
Get-ChildItem (Join-Path $PSScriptRoot 'prompts') -Filter '*.md' -File | ForEach-Object {
    Copy-Item $_.FullName $prompts -Force
}
Write-Host 'OK: pantallas, servicios, recursos y prompts actualizados. MySQL y config.php intactos.' -ForegroundColor Green
Start-Process 'http://localhost/preverix-dia3/app/'
