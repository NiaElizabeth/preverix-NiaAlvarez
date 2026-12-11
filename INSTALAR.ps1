$ErrorActionPreference = 'Stop'
$mysql = 'C:\xampp\mysql\bin\mysql.exe'
$php = 'C:\xampp\php\php.exe'
$dest = 'C:\xampp\htdocs\preverix-dia3'
if (!(Test-Path $mysql) -or !(Test-Path $php)) { throw 'Instala e inicia XAMPP antes de continuar.' }
if (Test-Path $dest) { throw 'PREVERIX ya existe en htdocs: usa ACTUALIZAR.ps1. NO se sobreescribe.' }
$existing = & $mysql -u root -h 127.0.0.1 -P 3306 -N -e "SHOW DATABASES LIKE 'preverix_dia3'"
if ($LASTEXITCODE -ne 0) { throw 'No hay conexion MySQL con root local/puerto 3306.' }
if ($existing) { throw 'preverix_dia3 ya existe: NO se importa de nuevo. Usa ACTUALIZAR.ps1.' }
$files = @(
    'schema.sql',
    'seed.sql',
    'migrations/004_dia4_motor_ia.sql',
    'migrations/005_dia5_auditor.sql',
    'migrations/006_dia5_citas.sql',
    'migrations/007_dia5_reporte_automatizacion.sql',
    'seed_dia4.sql',
    'verificar.sql'
)
foreach ($name in $files) {
    $path = (Join-Path $PSScriptRoot "database\$name").Replace('\','/')
    $target = if ($name -eq 'schema.sql') { 'mysql' } else { 'preverix_dia3' }
    & $mysql -u root -h 127.0.0.1 -P 3306 --default-character-set=utf8mb4 -D $target -e "source $path"
    if ($LASTEXITCODE -ne 0) { throw "Fallo la importacion: $name. Revisa el error en pantalla." }
}
New-Item -ItemType Directory -Path $dest -Force | Out-Null
$appDest = New-Item -ItemType Directory -Path (Join-Path $dest 'app')
Get-ChildItem (Join-Path $PSScriptRoot 'app') | Where-Object { $_.Name -ne 'config.php' } |
    Copy-Item -Destination $appDest.FullName -Recurse
Copy-Item (Join-Path $PSScriptRoot 'prompts') $dest -Recurse
Copy-Item "$dest\app\config.example.php" "$dest\app\config.php"
Get-ChildItem "$dest\app" -Filter '*.php' -Recurse | ForEach-Object {
    & $php -l $_.FullName
    if ($LASTEXITCODE -ne 0) { throw "Sintaxis PHP invalida: $($_.Name)" }
}
Write-Host 'Instalacion creada. Comprueba V1-V5 en docs/pruebas-dia3.md.' -ForegroundColor Green
Start-Process 'http://localhost/preverix-dia3/app/'
