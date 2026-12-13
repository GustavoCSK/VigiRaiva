# Backend: execução e limites

## Instalação Linux (M6 T18)

A instalação deve ser executada como root (`sudo`). Com privilégios de root, o instalador executa o PHP do repositório, o Composer e o `PHP_BIN` informado, portanto todos precisam estar em caminhos controlados por root: a árvore da aplicação, o executável Composer e o `PHP_BIN`. `PHP_BIN` deve ser PHP CLI 8.6.0 com PDO SQLite, SQLite3, GD/WebP, fileinfo, EXIF e iconv, sem permissão de escrita para grupo ou outros em qualquer diretório pai. O instalador recusa executáveis em `/tmp` e em caminhos não controlados por root. Informe a conta usada pelo serviço PHP-FPM em `PHP_FPM_USER` (padrão: `www-data`); o grupo é detectado pela conta, ou pode ser definido em `PHP_FPM_GROUP`.

```bash
sudo PHP_BIN=/caminho/controlado-por-root/php PHP_FPM_USER=www-data bash backend/tools/install.sh
```

O script cria `backend/storage` e subdiretórios com permissões privadas (`root:$PHP_FPM_GROUP`, `0770`), aplica as migrações ao `DB_PATH` configurado e só conclui se o health check de linha de comando retornar `ok`. Antes da aceitação em produção, verifique também `/api/health` pelo PHP-FPM e HTTPS configurados para o servidor.

Para `DB_PATH` fora de `backend/storage`, prepare previamente um diretório dedicado, pertencente a `root` e ao grupo PHP-FPM, com acesso `0770`. O instalador apenas verifica esse diretório existente (dono, grupo e modo) e **não altera** suas permissões; se a verificação falhar, encerra com erro claro exigindo que o diretório seja adequado ou que se use o diretório próprio da aplicação (`backend/storage`).

## Registro histórico e ensaio M1

O registro anterior, datado de 2026-11-29, relata um runtime Windows instalado fora do repositório, com `pdo_sqlite`, `gd`, `fileinfo` e `openssl`, e um `composer install` sem dependências externas. A versão exata desse runtime histórico não foi verificada nesta etapa. O M1 não foi retestado no Windows; os requisitos atuais são os descritos abaixo.

Para M1, a CI seleciona a série PHP 8.6 e exige exatamente 8.6.0, com PDO SQLite, GD/WebP, fileinfo, EXIF e iconv (usado no PDF). Se a série receber novo patch, a verificação falha até a equipe atualizar e testar o alvo. Em 08/12/2026, a página oficial de downloads apresentava 8.6.0 como versão estável mais recente; reconsultar antes de cada release. A execução da CI hospedada ainda deve ser verificada.

Ensaio local Linux de M1: PHP CLI 8.6.0 foi compilado isoladamente em `/tmp/vigiraiva-php86/install/bin/php`, sem substituir o PHP do sistema. O arquivo oficial `php-8.6.0.tar.xz` teve SHA-256 `5f84beaa3d763aee1e4feed99bf54ec692c383b322e25626807b589238c3a087`, conferido com a página oficial de releases. Foram usados cabeçalhos SQLite, PNG, WebP e JPEG extraídos de pacotes Ubuntu em diretório temporário. A configuração foi `--disable-all --enable-cli --enable-session --enable-filter --enable-exif --enable-fileinfo --enable-pdo --with-pdo-sqlite --with-sqlite3 --enable-gd --with-webp --with-jpeg --with-zlib --enable-ctype --enable-tokenizer --with-iconv`. Esse ensaio não valida PHP-FPM ou a hospedagem.

Esse runtime temporário serve somente para testes sem privilégios e não é aceito pelo instalador com sudo. Para repetir as verificações enquanto o runtime temporário existir:

```bash
export PHP_BIN=/tmp/vigiraiva-php86/install/bin/php
export PATH="$(dirname "$PHP_BIN"):$PATH"
php backend/tests/run.php
(for test in backend/tests/*_test.php; do php "$test" || exit 1; done)
python3 -B backend/tests/http_smoke.py
(for test in backend/tests/*_test.py; do python3 -B "$test" || exit 1; done)
node --test frontend/tests/*.test.mjs
```

Os comandos abaixo foram registrados em Windows PowerShell. Os executáveis disponíveis são equivalentes em Linux; use o caminho do PHP ou o nome `php` quando estiver no `PATH`, e use `python3` em vez de `python` quando necessário.

### Windows PowerShell

```powershell
composer install --working-dir=backend --no-interaction
if (-not (Test-Path backend/.env)) { Copy-Item backend/.env.example backend/.env }
php backend/bin/migrate.php
php backend/bin/create-user.php --perfil=administrador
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
php backend/bin/create-user.php --perfil=administrador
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

`create-user.php` exige exatamente um `--perfil=agente`, `--perfil=gestor` ou `--perfil=administrador`; opções ausentes, repetidas ou desconhecidas são rejeitadas. Pede usuário e senha em terminal interativo; a senha precisa ter entre 12 e 72 bytes UTF-8, limite imposto pelo bcrypt usado neste runtime. Para automação isolada, `--password-stdin` lê a senha da entrada padrão sem passar por argumentos de processo. O teste HTTP usa esse modo com dados sintéticos e banco temporário. A entrada oculta interativa do Windows não foi exercitada neste ambiente sem TTY.

### Recuperação de acesso administrativo

Se nenhuma conta administrativa puder entrar, uma pessoa autorizada a operar o servidor pode criar uma nova conta administrativa localmente. A partir da raiz do repositório, confirme que `.env` aponta para o banco correto e execute `php backend/bin/create-user.php --perfil=administrador` (ou o caminho completo do PHP). Informe um nome de usuário novo e uma senha forte de 12 a 72 bytes UTF-8 no prompt interativo; a senha não é exibida nem passada como argumento. O script executa migrações pendentes e cria a conta sem alterar usuários existentes. Depois, confirme o login e use a tela de contas para revisar os administradores anteriores. Não edite `usuarios` diretamente no SQLite nem use banco de teste como destino.

A API impede que a última conta administradora ativa seja rebaixada ou desativada. Criação, alteração de conta, redefinição administrativa e troca própria de senha registram autor, alvo, ação e instante UTC na tabela `auditoria`; os detalhes não contêm senha nem hash.

O roteador serve `frontend/index.html`, HTML sob `frontend/pages` e CSS, JS, MJS e imagens sob `frontend/assets`. `/api/*` entra em `backend/public/index.php`. Outros caminhos dão 404. Em produção, Apache/Nginx deve reproduzir a restrição e fornecer HTTPS. A aplicação não inclui configuração de produção.

O arquivo SQLite e as fotos ficam em `backend/storage`, fora da raiz HTTP. O banco usa chaves estrangeiras e espera de bloqueio de 5 segundos. `migrate.php` é repetível. O procedimento de [backup e restauração](#backup-e-restauração) cobre os dois componentes.

### Migrações de status e recuperação de índices

Execute as migrações pelo comando `php backend/bin/migrate.php`, em uma conexão
sem transação externa. Não execute os arquivos SQL isoladamente: o migrador
coordena a transação e, apenas na migração 011, suspende temporariamente as
chaves estrangeiras antes de iniciar a transação. Antes do commit, verifica
`PRAGMA foreign_key_check`; falhas desfazem as alterações e não registram a
migração. O modo anterior de chaves estrangeiras é restaurado tanto no sucesso
quanto na falha, conforme as [regras transacionais do SQLite](https://www.sqlite.org/foreignkeys.html#fk_enable).

A versão corrigida de 011 amplia os códigos de status sem reconstruir
`ocorrencias`. Ela preserva os vínculos e o contador AUTOINCREMENT de status.
A migração 012 restaura os oito índices de ocorrências perdidos pela versão
antiga de 011, inclusive quando 011 já consta no histórico. Não apague esse
histórico nem repita a reconstrução antiga. As migrações são repetíveis;
faça backup conjunto de banco e fotos e suspenda gravações antes de atualizar,
conforme o procedimento abaixo.

`reconcile-images.php` lista fotos cadastradas e ausentes, arquivos órfãos e temporários. `--quarantine-orphans` move órfãos e temporários para `backend/storage/tmp/quarantine` sem apagá-los. A submissão também executa essa reconciliação automaticamente antes de converter fotos, inclusive após interrupção entre o movimento do WebP e o commit SQLite. Ambas as operações compartilham o bloqueio exclusivo `backend/storage/locks/uploads.lock`, mantido até o fim da transação e das movimentações; assim, a quarentena não concorre com uma submissão ativa. Arquivos com caminho cadastrado em `fotos` nunca são movidos pela reconciliação; se faltarem, ela apenas os reporta. Uma nova tentativa com a mesma chave continua idempotente. O bloqueio cobre processos no mesmo armazenamento local e requer `flock` funcional no sistema de arquivos usado.

O limitador de requisições usa a tabela SQLite `rate_limits` e `BEGIN IMMEDIATE` para reserva atômica entre processos. Padrões provisórios: 30 tentativas de login por IP e 10 por usuário em 15 minutos; 30 novos envios públicos e 120 tentativas totais por IP em uma hora. Os seis valores são configuráveis em `.env` (`LOGIN_IP_LIMIT`, `LOGIN_USER_LIMIT`, `LOGIN_WINDOW_SECONDS`, `PUBLIC_SUBMIT_IP_LIMIT`, `PUBLIC_ATTEMPT_IP_LIMIT`, `PUBLIC_SUBMIT_WINDOW_SECONDS`). Uma janela excedida devolve HTTP 429, código `RATE_LIMITED` e `Retry-After` em segundos; a próxima janela libera automaticamente. Login conta tentativas bem e malsucedidas, sem bloqueio permanente. Repetição de `Idempotency-Key` já gravada não consome cota de novo envio, mas consome a cota de tentativas totais. Identidade de origem usa apenas `REMOTE_ADDR`; `X-Forwarded-For` é ignorado, inclusive se enviado pelo cliente. Em implantação com proxy, preservar um endereço real confiável requer configuração explícita do servidor/proxy antes de alterar essa política. O banco guarda somente hashes SHA-256 de identificadores de cota, nunca senha ou CPF. Compartilhamento de IP por NAT pode atingir a cota; município deve homologar os padrões e monitorar respostas 429.

O PDF verifica primeiro `COUNT(*)` de ocorrências e fotos usando os filtros, antes de carregar os registros. Para fotos selecionadas, lê apenas caminhos e metadados de arquivo (`filesize` e dimensões), rejeitando o volume antes de decodificar imagens ou buscar todas as ocorrências. Padrões provisórios configuráveis: `REPORT_MAX_OCCURRENCES=500`, `REPORT_MAX_PHOTOS=50`, `REPORT_MAX_PHOTO_BYTES=16777216` (16 MiB de WebP) e `REPORT_MAX_PHOTO_PIXELS=8000000` (soma das dimensões). Excesso retorna 422 `REPORT_TOO_LARGE` com instrução para refinar filtros, sem truncar o PDF. O volume de JPEG convertido pode diferir do WebP; os tetos controlam a entrada, não garantem tamanho exato do PDF. Em teste sintético no limite de 500 ocorrências, 50 fotos de 400×400 e 8 milhões de pixels, `backend/tests/report_benchmark.php` mediu 0,101 s, pico de 18.874.368 bytes de memória e PDF de 876.901 bytes no PHP local; imagens planas pequenas não representam o pior caso de fotos reais.

## Backup e restauração

Suspenda o tráfego e as demais operações que escrevem no banco ou nas fotos, inclusive migrações e reconciliação, e aguarde as requisições em curso. Mantenha essa pausa até copiar o banco e as fotos, pois o backup do SQLite sozinho não coordena as gravações de arquivos WebP.

Execute a partir da raiz da instalação, em uma área com acesso restrito. Os exemplos assumem o `DB_PATH` padrão. Passe o caminho efetivo como primeiro argumento se a instalação usar outro banco. O diretório das fotos é fixo em `backend/storage/uploads/ocorrencias`. Escolha um diretório de destino novo para cada backup.

```bash
python3 - backend/storage/database/vigiraiva.sqlite /caminho/privado/backup-vigiraiva <<'PY'
from contextlib import closing
from pathlib import Path
from shutil import copytree
import sqlite3
import sys

database = Path(sys.argv[1]).resolve(strict=True)
backup = Path(sys.argv[2])
storage = Path("backend")
photos = storage / "storage/uploads/ocorrencias"
with closing(sqlite3.connect(database.as_uri() + "?mode=ro", uri=True)) as source:
    for (relative_path,) in source.execute("SELECT caminho FROM fotos"):
        if not (storage / relative_path).is_file():
            raise SystemExit(f"Foto cadastrada ausente: {relative_path}")
    backup.mkdir(mode=0o700)
    with closing(sqlite3.connect(backup / "vigiraiva.sqlite")) as target:
        source.backup(target)

if photos.exists():
    copytree(photos, backup / "ocorrencias")
else:
    (backup / "ocorrencias").mkdir()
PY
```

Se houver uma foto cadastrada ausente, investigue a instalação de origem. Em caso de falha na cópia, use um novo diretório para repetir o backup e mantenha a cópia parcial fora da rotina de restauração.

Em uma instalação isolada da mesma versão, defina `RESTORE_ROOT` para a raiz dessa instalação e `BACKUP_DIR` para o diretório recém-criado. Com o servidor parado e os caminhos de banco e fotos ainda vazios, copie o conjunto. Preserve a instância anterior para poder voltar a ela.

```bash
cd "$RESTORE_ROOT"
mkdir -p backend/storage/database backend/storage/uploads
test ! -e backend/storage/database/vigiraiva.sqlite &&
    test ! -e backend/storage/database/vigiraiva.sqlite-wal &&
    test ! -e backend/storage/database/vigiraiva.sqlite-shm &&
    test ! -e backend/storage/uploads/ocorrencias &&
    cp "$BACKUP_DIR/vigiraiva.sqlite" backend/storage/database/ &&
    cp -R "$BACKUP_DIR/ocorrencias" backend/storage/uploads/
```

Verifique a integridade do SQLite e os vínculos entre registros, depois compare as fotos cadastradas com os arquivos restaurados:

```bash
python3 - backend/storage/database/vigiraiva.sqlite <<'PY'
from contextlib import closing
from pathlib import Path
import sqlite3
import sys

database = Path(sys.argv[1]).resolve(strict=True)
with closing(sqlite3.connect(database.as_uri() + "?mode=ro", uri=True)) as connection:
    if connection.execute("PRAGMA integrity_check").fetchall() != [("ok",)]:
        raise SystemExit("A verificação de integridade do SQLite falhou.")
    if connection.execute("PRAGMA foreign_key_check").fetchone() is not None:
        raise SystemExit("Foram encontrados vínculos inválidos no SQLite.")
PY
DB_PATH=storage/database/vigiraiva.sqlite php backend/bin/reconcile-images.php
```

Prossiga após os dois comandos retornarem sucesso e a reconciliação reportar listas vazias. Confira, em uma instância isolada, o login, a abertura de uma ocorrência com foto e o download da imagem. A restauração operacional do CA20 ainda depende de um ensaio na hospedagem escolhida.

## Decisões técnicas propostas

- Fotos são opcionais, até cinco por ocorrência; máximo de 8 MiB e 20 milhões de pixels por foto. Apenas JPEG, PNG, GIF e WebP foram implementados. Todos são decodificados e recodificados em WebP, sem metadados de origem. HEIC não é aceito.
- O limite municipal e os 15 bairros vêm das camadas públicas CigaGEO. A extração, CRS, reparo geométrico e limitações estão em `backend/database/boundaries/README.md`. A migração `003_bairro_state.sql` reclassifica os registros existentes na mesma transação, sem escolher arbitrariamente um bairro sobreposto. `php backend/bin/backfill-bairros.php` permite recalcular após troca da base; classificações manuais futuras ficam preservadas.
- O mapa incluído no PDF apresenta contorno municipal CigaGEO e células de densidade coloridas para os pontos filtrados, com peso 1 por ocorrência, sem ruas ou mapa base. A seleção de fotos inclui arquivos reais; foto ausente causa falha de geração, preservando a possibilidade de tentar novamente.

### Compatibilidade de horários GMT-3

Novos registros da aplicação gravam timestamp ISO 8601 com offset fixo `-03:00`. Registros antigos em UTC com `Z` permanecem intactos: consultas por período usam `datetime()` do SQLite para comparar instantes, e a migração aditiva `013_timestamp_compatibility.sql` cria índice da expressão. Não reescrever dados antigos em execução. Fazer backup antes de aplicar a migração em um ambiente real e validar a fronteira de mês/dia em cópia isolada. Metadados de testes e ferramentas fora de `backend/src` não fazem parte do contrato de persistência da aplicação.
- Contatos classificados como mordedura, arranhão e lambedura são ataques; a taxonomia final depende da equipe municipal. Leitura é global; andamento é separado. Protocolos e códigos são derivados de IDs SQLite.
- As contas criadas pelo CLI recebem as quatro permissões. Ainda não há interface de administração de contas nem integração com identidade municipal. Os limites básicos de login e envios públicos acima são provisórios até política municipal específica.

## Verificações executadas

## Atualização e reversão

### Atualização (update)
1. Pare o servidor web e o PHP-FPM.
2. Faça backup do banco e das fotos (ver [Backup e restauração](#backup-e-restauração)).
3. Aplique o novo código: `git pull origin/v2-test` ou copie os arquivos atualizados.
4. Execute `composer install --working-dir=backend --no-interaction`.
5. Execute `php backend/bin/migrate.php` (repetível e idempotente).
6. Reinicie o PHP-FPM e o servidor web.
7. Verifique `GET /api/health` retornando `{"status":"ok",...}`.

### Reversão (rollback)
1. Pare o servidor web e o PHP-FPM.
2. Restaure o código da versão anterior (`git checkout <tag anterior>` ou restore dos arquivos).
3. Restaure o banco e as fotos do backup pré-atualização (ver [Backup e restauração](#backup-e-restauração)).
4. Reinicie o PHP-FPM e o servidor web.
5. Verifique `GET /api/health` e login do administrador.

Não há migrações de downgrade; a reversão restaura o banco completo do backup.

## Espaço em disco

Monitore o uso de disco da partição que hospeda `backend/storage`. Alerta quando acima de 80%:
```bash
df -h "$(pwd)/backend/storage" | awk 'NR==2 {print $5}'
```
O banco SQLite e as fotos WebP crescem com o uso. Planeje capacidade com base no volume esperado de ocorrências e fotos por mês.

## Alerta de backup

Execulte o backup diariamente (cron ou agendador do sistema) e verifique a integridade após cada execução:
```bash
python3 - backend/storage/database/vigiraiva.sqlite <<'PY'
from contextlib import closing
from pathlib import Path
import sqlite3, sys
database = Path(sys.argv[1]).resolve(strict=True)
with closing(sqlite3.connect(database.as_uri() + "?mode=ro", uri=True)) as connection:
    if connection.execute("PRAGMA integrity_check").fetchall() != [("ok",)]:
        raise SystemExit("Falha na integridade do backup.")
    if connection.execute("PRAGMA foreign_key_check").fetchone() is not None:
        raise SystemExit("Falha na verificação de chaves estrangeiras.")
PY
```
Se a verificação falhar, não substitua o backup anterior e acione a equipe de operação.

### Scripts de backup e restauração

`backend/tools/backup.sh` cria um backup consistente (snapshot online do SQLite via `source.backup` + cópia de `storage/uploads/ocorrencias`) em um diretório novo com metadados (`backup.meta`: timestamp, sha256 do banco, contagem de fotos, duração). Usa `flock` para impedir backups concorrentes. Antes de executar, suspenda gravações no banco e nas fotos (submissões, migrações, reconciliação) e aguarde requisições em curso.

`backend/tools/restore.sh BACKUP_DIR [RESTORE_ROOT] [--force]` restaura banco e fotos em uma raiz isolada. Valida `PRAGMA integrity_check`, `foreign_key_check` e a presença das fotos cadastradas antes de alterar o destino; repete a conferência após a cópia e reporta arquivos órfãos. Com `--force` permite substituir banco/fotos existentes depois da pré-verificação.

Exemplo de uso:

```bash
# backup (destino privado, novo a cada execução)
bash backend/tools/backup.sh /backups/privado/backup-vigiraiva-$(date +%Y%m%d-%H%M%S)

# restauração em raiz isolada (servidor parado)
bash backend/tools/restore.sh /backups/privado/backup-vigiraiva-... /caminho/da/instalacao
```

### Validação de RPO/RTO

- RPO (objetivo de ponto de recuperação): 24h. Executar `backup.sh` diariamente (cron ou agendador do sistema) e verificar a integridade após cada execução. O banco e as fotos são copiados no mesmo instantâneo, preservando a consistência entre registros e arquivos.
- RTO (objetivo de tempo de recuperação): 4h. O restore completo (cópia + verificações de integridade e vínculos) leva menos de 1 segundo em ambiente de teste, muito abaixo do limite de 4h.

Teste de restore executado (raiz isolada):
- backup: banco 212.992 bytes (sha256 `461e...c310`), 3 fotos, 0,2 s
- restore: integridade OK, `foreign_key_check` vazio, 3 fotos vinculadas a 3 arquivos, 0 órfãos, 0,3 s

## Verificações executadas


`backend/tests/run.php`: 30 checks de polígono, migração repetível, validação, idempotência, WebP, autenticação, CSRF, leitura global, versões, andamento, unificação, correção, filtros NULL, indicadores, mapa e PDF. `backend/tests/http_smoke.py`: envio público multipart, retry, login sintético, bloqueio de caminhos, CSRF, conflito de versão, leitura, indicadores e PDF parseado por `pypdf` quando disponível. `php -l` passou em todos os arquivos PHP antes da revisão final. Fotos sintéticas de teste e banco temporário são removidos; `backend/storage/database/vigiraiva.sqlite` vazio foi criado pelo comando de migração local e fica ignorado pelo Git.

Em 2026-11-29, passaram também `ciga_territory_test.php`, `bairro_migration_test.php`, `personal_response_test.php`, `merge_correction_test.php`, `animal_audit_atomicity_test.php`, `upload_recovery_test.php`, `rate_limits_test.php`, `report_limits_test.php`, `http_smoke.py`, `upload_process_test.py`, `rate_limit_http_test.py` e `rate_limit_process_test.py`. `report_benchmark.php` repetido no limite sintético mediu 0,104 s, pico 18.874.368 bytes e PDF 876.901 bytes. `php -l` passou em 33 arquivos PHP. Os testes de processos usam SQLite e fotos sintéticas em diretórios temporários; as medidas não substituem carga operacional representativa.
