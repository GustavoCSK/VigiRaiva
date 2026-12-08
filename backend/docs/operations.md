# Backend: execução e limites

## Testado em 2026-11-29

PHP 8.6.0 para Windows com `pdo_sqlite`, `gd`, `fileinfo` e `openssl` ativos. O runtime foi instalado fora do repositório; `php` não estava no `PATH` desse computador. `composer install --working-dir=backend --no-interaction` gerou o lock sem dependências externas.

Os comandos abaixo foram registrados em Windows PowerShell. Os executáveis disponíveis são equivalentes em Linux; use o caminho do PHP ou o nome `php` quando estiver no `PATH`, e use `python3` em vez de `python` quando necessário.

### Windows PowerShell

```powershell
composer install --working-dir=backend --no-interaction
if (-not (Test-Path backend/.env)) { Copy-Item backend/.env.example backend/.env }
php backend/bin/migrate.php
php backend/bin/create-user.php
php -S localhost:8000 -t frontend tools/dev-router.php
php backend/tests/run.php
$env:PHP_BIN = (Get-Command php).Source
python backend/tests/http_smoke.py
php backend/bin/reconcile-images.php
```

Se `php` não estiver no `PATH`, substitua `php` pelo caminho completo do executável e atualize `PHP_BIN`:

```powershell
$env:PHP_BIN = "C:\caminho\php.exe"
& $env:PHP_BIN backend/bin/migrate.php
python -B backend/tests/http_smoke.py
```

### Linux

```bash
composer install --working-dir=backend --no-interaction
test -f backend/.env || cp backend/.env.example backend/.env
php backend/bin/migrate.php
php backend/bin/create-user.php
php -S localhost:8000 -t frontend tools/dev-router.php
php backend/tests/run.php
export PHP_BIN="$(command -v php)"
python3 -B backend/tests/http_smoke.py
php backend/bin/reconcile-images.php
```

Se o PHP estiver fora do `PATH`, use o caminho absoluto em todos os comandos PHP e defina o mesmo caminho em `PHP_BIN`:

```bash
export PHP_BIN="/caminho/php"
"$PHP_BIN" backend/bin/migrate.php
python3 -B backend/tests/http_smoke.py
```

`create-user.php` pede usuário e senha em terminal interativo; senha não tem padrão e precisa de pelo menos 12 caracteres. Para automação isolada, `--password-stdin` lê a senha da entrada padrão sem passar por argumentos de processo. O teste HTTP usa esse modo com dados sintéticos e banco temporário. A entrada oculta interativa do Windows não foi exercitada neste ambiente sem TTY.

O roteador serve `frontend/index.html`, HTML sob `frontend/pages` e CSS, JS, MJS e imagens sob `frontend/assets`. `/api/*` entra em `backend/public/index.php`. Outros caminhos dão 404. Em produção, Apache/Nginx deve reproduzir a restrição e fornecer HTTPS. A aplicação não inclui configuração de produção.

O arquivo SQLite e as fotos ficam em `backend/storage`, fora da raiz HTTP. O banco usa chaves estrangeiras e espera de bloqueio de 5 segundos. `migrate.php` é repetível. Para backup consistente, usar a API de backup do SQLite e copiar as imagens como conjunto. A restauração operacional ainda depende do ambiente de hospedagem.

`reconcile-images.php` lista fotos cadastradas e ausentes, arquivos órfãos e temporários. `--quarantine-orphans` move órfãos e temporários para `backend/storage/tmp/quarantine` sem apagá-los. A submissão também executa essa reconciliação automaticamente antes de converter fotos, inclusive após interrupção entre o movimento do WebP e o commit SQLite. Ambas as operações compartilham o bloqueio exclusivo `backend/storage/locks/uploads.lock`, mantido até o fim da transação e das movimentações; assim, a quarentena não concorre com uma submissão ativa. Arquivos com caminho cadastrado em `fotos` nunca são movidos pela reconciliação; se faltarem, ela apenas os reporta. Uma nova tentativa com a mesma chave continua idempotente. O bloqueio cobre processos no mesmo armazenamento local e requer `flock` funcional no sistema de arquivos usado.

O limitador de requisições usa a tabela SQLite `rate_limits` e `BEGIN IMMEDIATE` para reserva atômica entre processos. Padrões provisórios: 30 tentativas de login por IP e 10 por usuário em 15 minutos; 30 novos envios públicos e 120 tentativas totais por IP em uma hora. Os seis valores são configuráveis em `.env` (`LOGIN_IP_LIMIT`, `LOGIN_USER_LIMIT`, `LOGIN_WINDOW_SECONDS`, `PUBLIC_SUBMIT_IP_LIMIT`, `PUBLIC_ATTEMPT_IP_LIMIT`, `PUBLIC_SUBMIT_WINDOW_SECONDS`). Uma janela excedida devolve HTTP 429, código `RATE_LIMITED` e `Retry-After` em segundos; a próxima janela libera automaticamente. Login conta tentativas bem e malsucedidas, sem bloqueio permanente. Repetição de `Idempotency-Key` já gravada não consome cota de novo envio, mas consome a cota de tentativas totais. Identidade de origem usa apenas `REMOTE_ADDR`; `X-Forwarded-For` é ignorado, inclusive se enviado pelo cliente. Em implantação com proxy, preservar um endereço real confiável requer configuração explícita do servidor/proxy antes de alterar essa política. O banco guarda somente hashes SHA-256 de identificadores de cota, nunca senha ou CPF. Compartilhamento de IP por NAT pode atingir a cota; município deve homologar os padrões e monitorar respostas 429.

O PDF verifica primeiro `COUNT(*)` de ocorrências e fotos usando os filtros, antes de carregar os registros. Para fotos selecionadas, lê apenas caminhos e metadados de arquivo (`filesize` e dimensões), rejeitando o volume antes de decodificar imagens ou buscar todas as ocorrências. Padrões provisórios configuráveis: `REPORT_MAX_OCCURRENCES=500`, `REPORT_MAX_PHOTOS=50`, `REPORT_MAX_PHOTO_BYTES=16777216` (16 MiB de WebP) e `REPORT_MAX_PHOTO_PIXELS=8000000` (soma das dimensões). Excesso retorna 422 `REPORT_TOO_LARGE` com instrução para refinar filtros, sem truncar o PDF. O volume de JPEG convertido pode diferir do WebP; os tetos controlam a entrada, não garantem tamanho exato do PDF. Em teste sintético no limite de 500 ocorrências, 50 fotos de 400×400 e 8 milhões de pixels, `backend/tests/report_benchmark.php` mediu 0,101 s, pico de 18.874.368 bytes de memória e PDF de 876.901 bytes no PHP local; imagens planas pequenas não representam o pior caso de fotos reais.

## Decisões técnicas propostas

- Fotos são opcionais, até cinco por ocorrência; máximo de 8 MiB e 20 milhões de pixels por foto. Apenas JPEG, PNG, GIF e WebP foram implementados. Todos são decodificados e recodificados em WebP, sem metadados de origem. HEIC não é aceito.
- O limite municipal e os 15 bairros vêm das camadas públicas CigaGEO. A extração, CRS, reparo geométrico e limitações estão em `backend/database/boundaries/README.md`. A migração `003_bairro_state.sql` reclassifica os registros existentes na mesma transação, sem escolher arbitrariamente um bairro sobreposto. `php backend/bin/backfill-bairros.php` permite recalcular após troca da base; classificações manuais futuras ficam preservadas.
- O mapa incluído no PDF apresenta contorno municipal CigaGEO e cruzes para os pontos filtrados, sem ruas ou mapa base. A seleção de fotos inclui arquivos reais; foto ausente causa falha de geração, preservando a possibilidade de tentar novamente.
- Contatos classificados como mordedura, arranhão e lambedura são ataques; a taxonomia final depende da equipe municipal. Leitura é global; andamento é separado. Protocolos e códigos são derivados de IDs SQLite.
- As contas criadas pelo CLI recebem as quatro permissões. Ainda não há interface de administração de contas nem integração com identidade municipal. Os limites básicos de login e envios públicos acima são provisórios até política municipal específica.

## Verificações executadas

`backend/tests/run.php`: 30 checks de polígono, migração repetível, validação, idempotência, WebP, autenticação, CSRF, leitura global, versões, andamento, unificação, correção, filtros NULL, indicadores, mapa e PDF. `backend/tests/http_smoke.py`: envio público multipart, retry, login sintético, bloqueio de caminhos, CSRF, conflito de versão, leitura, indicadores e PDF parseado por `pypdf` quando disponível. `php -l` passou em todos os arquivos PHP antes da revisão final. Fotos sintéticas de teste e banco temporário são removidos; `backend/storage/database/vigiraiva.sqlite` vazio foi criado pelo comando de migração local e fica ignorado pelo Git.

Em 2026-11-29, passaram também `ciga_territory_test.php`, `bairro_migration_test.php`, `personal_response_test.php`, `merge_correction_test.php`, `animal_audit_atomicity_test.php`, `upload_recovery_test.php`, `rate_limits_test.php`, `report_limits_test.php`, `http_smoke.py`, `upload_process_test.py`, `rate_limit_http_test.py` e `rate_limit_process_test.py`. `report_benchmark.php` repetido no limite sintético mediu 0,104 s, pico 18.874.368 bytes e PDF 876.901 bytes. `php -l` passou em 33 arquivos PHP. Os testes de processos usam SQLite e fotos sintéticas em diretórios temporários; as medidas não substituem carga operacional representativa.
