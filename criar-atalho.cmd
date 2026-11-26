@echo off
rem Cria (ou recria) o atalho "Vigiraiva" com icone nesta pasta.
rem Rode de novo se mudar a pasta do projeto de lugar.

cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -Command ^
    "$p = (Get-Location).Path;" ^
    "$s = (New-Object -ComObject WScript.Shell).CreateShortcut((Join-Path $p 'Vigiraiva.lnk'));" ^
    "$s.TargetPath = (Join-Path $p 'abrir-vigiraiva.cmd');" ^
    "$s.WorkingDirectory = $p;" ^
    "$s.IconLocation = (Join-Path $p 'vigiraiva.ico') + ',0';" ^
    "$s.WindowStyle = 7;" ^
    "$s.Description = 'Abrir o Vigiraiva';" ^
    "$s.Save()"
if errorlevel 1 (
    echo Nao foi possivel criar o atalho.
    exit /b 1
)
echo Atalho "Vigiraiva" criado nesta pasta. Clique duas vezes nele para abrir o sistema.
