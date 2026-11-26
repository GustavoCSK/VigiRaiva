@echo off
rem Executa o PHP com as extensoes exigidas pelo Vigiraiva ligadas,
rem sem alterar o php.ini global da maquina.
rem Exemplos:
rem   php-dev.cmd backend\bin\migrar.php
rem   php-dev.cmd -S localhost:8000 router.php

for /f "delims=" %%P in ('where php') do (
    set "PHP_EXE=%%P"
    goto :encontrado
)
echo PHP nao encontrado no PATH. Instale o PHP 8.2+ e tente novamente.
exit /b 1

:encontrado
for %%D in ("%PHP_EXE%") do set "PHP_EXT=%%~dpDext"

"%PHP_EXE%" -d extension_dir="%PHP_EXT%" ^
    -d extension=pdo_sqlite -d extension=gd -d extension=fileinfo ^
    -d extension=mbstring -d extension=exif -d extension=openssl ^
    -d upload_max_filesize=8M -d post_max_size=48M -d max_file_uploads=20 ^
    %*
exit /b %ERRORLEVEL%
