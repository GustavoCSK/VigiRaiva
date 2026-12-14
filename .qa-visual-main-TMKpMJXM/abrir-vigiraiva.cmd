@echo off
rem Abre o Vigiraiva com dois cliques: liga o servidor (se ainda nao estiver
rem ligado) numa janela minimizada e abre o navegador em http://localhost:8000
rem Para desligar o sistema, feche a janela "Vigiraiva - servidor".

set "PORTA=8000"
set "ENDERECO=http://localhost:%PORTA%/"
set "CURL=%SystemRoot%\System32\curl.exe"
set "ESPERAR=%SystemRoot%\System32\timeout.exe"
cd /d "%~dp0"

if not exist "backend\database\vigiraiva.sqlite" (
    echo O banco de dados ainda nao foi criado.
    echo Siga as etapas 3 e 4 do PASSO-A-PASSO.md e depois abra o Vigiraiva de novo.
    pause
    exit /b 1
)

rem Cria o atalho com icone na pasta, se ainda nao existir.
if not exist "Vigiraiva.lnk" call "%~dp0criar-atalho.cmd" >nul 2>&1

rem Ja esta ligado? Entao so abre o navegador.
"%CURL%" -s -o nul "%ENDERECO%" && goto :abrir

start "Vigiraiva - servidor (feche para desligar)" /min cmd /c ""%~dp0iniciar.cmd" %PORTA%"

rem Espera o servidor responder (ate 20 segundos).
for /l %%I in (1,1,20) do (
    "%ESPERAR%" /t 1 /nobreak >nul
    "%CURL%" -s -o nul "%ENDERECO%" && goto :abrir
)
echo O servidor nao respondeu. Veja a janela "Vigiraiva - servidor" para saber o motivo.
pause
exit /b 1

:abrir
start "" "%ENDERECO%"
exit /b 0
