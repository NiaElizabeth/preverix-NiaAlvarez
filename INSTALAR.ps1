$ErrorActionPreference = 'Stop'
$mysql = 'C:\xampp\mysql\bin\mysql.exe'
$php = 'C:\xampp\php\php.exe'
$dest = 'C:\xampp\htdocs\preverix-dia3'
if (!(Test-Path $mysql) -or !(Test-Path $php)) { throw 'Instala e inicia XAMPP antes de continuar.' }
if (Test-Path $dest) { throw 'PREVERIX ya existe en htdocs: usa ACTUALIZAR.ps1. NO se sobreescribe.' }
$existing = & $mysql -u root -h 127.0.0.1 -P 3306 -N -e "SHOW DATABASES LIKE 'preverix_dia3'"
if ($LASTEXITCODE -ne 0) { throw 'No hay conexion MySQL con root local/puerto 3306.' }
if ($existing) { throw 'preverix_dia3 ya existe: NO se importa de nuevo. Usa ACTUALIZAR.ps1.' }
$files = @('schema.sql','seed.sql','verificar.sql')
foreach ($name in $files) {
    $path = (Join-Path $PSScriptRoot "database\$name").Replace('\','/')
    & $mysql -u root -h 127.0.0.1 -P 3306 --default-character-set=utf8mb4 -e "source $path"
    if ($LASTEXITCODE -ne 0) { throw "Fallo la importacion: $name. Revisa el error en pantalla." }
}
New-Item -ItemType Directory -Path $dest -Force | Out-Null
Copy-Item (Join-Path $PSScriptRoot 'app') $dest -Recurse
Copy-Item "$dest\app\config.example.php" "$dest\app\config.php"
Get-ChildItem "$dest\app" -Filter '*.php' | ForEach-Object {
    & $php -l $_.FullName
    if ($LASTEXITCODE -ne 0) { throw "Sintaxis PHP invalida: $($_.Name)" }
}
Write-Host 'Instalacion creada. Comprueba V1-V5 en docs/pruebas-dia3.md.' -ForegroundColor Green
Start-Process 'http://localhost/preverix-dia3/app/'
