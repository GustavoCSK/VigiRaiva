@echo off
rem Sobe o Vigiraiva em modo de desenvolvimento em http://localhost:8000
rem Uso: iniciar.cmd [porta]

set "PORTA=%~1"
if "%PORTA%"=="" set "PORTA=8000"

cd /d "%~dp0"
echo Vigiraiva rodando em http://localhost:%PORTA%  (Ctrl+C para parar)
call "%~dp0php-dev.cmd" -S localhost:%PORTA% router.php
