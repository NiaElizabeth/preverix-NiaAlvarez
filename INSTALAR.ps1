$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
$mysql = 'C:\xampp\mysql\bin\mysql.exe'
$php = 'C:\xampp\php\php.exe'
$dest = 'C:\xampp\htdocs\preverix-dia3'
if (Test-Path $dest) { throw 'La carpeta de destino ya existe. No se sobrescribe.' }
& $mysql -u root -h 127.0.0.1 -P 3306 -e "SELECT 1"
if ($LASTEXITCODE -ne 0) { throw 'No hay conexion a MariaDB.' }
$existing = & $mysql -u root -h 127.0.0.1 -P 3306 -N -e "SHOW DATABASES LIKE 'preverix_dia3'"
if ($LASTEXITCODE -ne 0 -or $existing) { throw 'La base de prueba ya existe o no se pudo consultar. No se modifica.' }
foreach ($file in @('schema.sql','seed.sql','verificar.sql')) {
  $path = (Join-Path $root "database\$file").Replace('\','/')
  & $mysql -u root -h 127.0.0.1 -P 3306 --default-character-set=utf8mb4 -e "source $path"
  if ($LASTEXITCODE -ne 0) { throw "Error en $file. No continuar." }
}
New-Item -ItemType Directory -Path $dest | Out-Null
Copy-Item (Join-Path $root 'app') $dest -Recurse
Copy-Item "$dest\app\config.example.php" "$dest\app\config.php"
Get-ChildItem "$dest\app" -Filter *.php | ForEach-Object { & $php -l $_.FullName; if ($LASTEXITCODE -ne 0) { throw 'PHP invalido' } }
Start-Process 'http://localhost/preverix-dia3/app/'
