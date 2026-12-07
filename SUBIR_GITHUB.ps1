$ErrorActionPreference = 'Stop'
$repo = Join-Path $env:USERPROFILE 'preverix-entrega-dia3'
if (-not (Test-Path (Join-Path $repo '.git'))) { throw 'No se encontro la carpeta Git local C:\Users\angel\preverix-entrega-dia3' }
if ((Resolve-Path $PSScriptRoot).Path -eq (Resolve-Path $repo).Path) { throw 'Extrae el ZIP en una carpeta aparte antes de ejecutar este script.' }
$remote = (& git -C $repo remote get-url origin)
if ($remote -notmatch '^https://github\.com/NiaElizabeth/preverix-NiaAlvarez(\.git)?$') { throw "Repositorio inesperado: $remote" }
# Solo copiar carpetas del proyecto; nunca copiar app/config.php ni respaldos.
$folders = @('app','database','docs','.kiro')
foreach ($folder in $folders) {
    $sourceFolder = Join-Path $PSScriptRoot $folder
    Get-ChildItem $sourceFolder -Recurse -File | ForEach-Object {
        $rel = $_.FullName.Substring($PSScriptRoot.Length + 1)
        if ($rel -match '(^|[\\/])(config\.php|\.env|backups)([\\/]|$)' -or $rel -match '\.bak$') { return }
        $target = Join-Path $repo $rel
        New-Item -ItemType Directory -Path (Split-Path $target -Parent) -Force | Out-Null
        Copy-Item $_.FullName $target -Force
    }
}
$rootFiles = @('README.md','REVISION_PARA_20.md','ACTUALIZAR.ps1','INSTALAR.ps1','SUBIR_GITHUB.ps1','.gitignore')
foreach ($name in $rootFiles) { Copy-Item (Join-Path $PSScriptRoot $name) (Join-Path $repo $name) -Force }
Set-Location $repo
$paths = @('app','database','docs','.kiro') + $rootFiles
git add -- $paths
if ($LASTEXITCODE -ne 0) { throw 'Fallo git add' }
$staged = @(git diff --cached --name-only)
if ($staged | Where-Object { $_ -match '(^|/)(config\.php|\.env|backups)(/|$)' -or $_ -match '\.bak$' }) { throw 'ADVERTENCIA: revisa git status --staged; no se publica por seguridad.' }
git diff --cached --check
if ($LASTEXITCODE -ne 0) { throw 'Error git diff --check' }
if (-not $staged) { Write-Host 'El repositorio ya tiene esta version.'; exit 0 }
git commit -m 'Dia 3: interfaz en espanol, pruebas y documentacion'
if ($LASTEXITCODE -ne 0) { throw 'No se pudo guardar commit.' }
git push origin main
if ($LASTEXITCODE -ne 0) { throw 'No se pudo publicar. No se modifico la base de datos.' }
Write-Host 'OK: PREVERIX Dia 3 publicado en GitHub' -ForegroundColor Green
