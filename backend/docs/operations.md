# Backend: execução e limites

## Testado em 2026-11-28

PHP 8.6.0 para Windows com `pdo_sqlite`, `gd`, `fileinfo` e `openssl` ativos. O runtime foi instalado fora do repositório; `php` não está no PATH deste computador. `composer install --working-dir=backend --no-interaction` gerou o lock sem dependências externas. Os comandos equivalentes devem usar o caminho local do PHP.

```powershell
php backend/bin/migrate.php
php backend/bin/create-user.php
php -S localhost:8000 -t frontend tools/dev-router.php
php backend/tests/run.php
$env:PHP_BIN = (Get-Command php).Source
python backend/tests/http_smoke.py
php backend/bin/reconcile-images.php
```

`create-user.php` pede usuário e senha em terminal interativo; senha não tem padrão e precisa de pelo menos 12 caracteres. Para automação isolada, `--password-stdin` lê a senha da entrada padrão sem passar por argumentos de processo. O teste HTTP usa esse modo com dados sintéticos e banco temporário. A entrada oculta interativa do Windows não foi exercitada neste ambiente sem TTY.

O roteador serve `frontend/index.html`, HTML sob `frontend/pages` e CSS, JS, MJS e imagens sob `frontend/assets`. `/api/*` entra em `backend/public/index.php`. Outros caminhos dão 404. Em produção, Apache/Nginx deve reproduzir a restrição e fornecer HTTPS. A aplicação não inclui configuração de produção.

O arquivo SQLite e as fotos ficam em `backend/storage`, fora da raiz HTTP. O banco usa chaves estrangeiras e espera de bloqueio de 5 segundos. `migrate.php` é repetível. Para backup consistente, usar a API de backup do SQLite e copiar as imagens como conjunto. A restauração operacional ainda depende do ambiente de hospedagem.

`reconcile-images.php` lista fotos cadastradas e ausentes, arquivos órfãos e temporários. `--quarantine-orphans` move órfãos e temporários para `backend/storage/tmp/quarantine` sem apagá-los. A submissão também executa essa reconciliação automaticamente antes de converter fotos, inclusive após interrupção entre o movimento do WebP e o commit SQLite. Ambas as operações compartilham o bloqueio exclusivo `backend/storage/locks/uploads.lock`, mantido até o fim da transação e das movimentações; assim, a quarentena não concorre com uma submissão ativa. Arquivos com caminho cadastrado em `fotos` nunca são movidos pela reconciliação; se faltarem, ela apenas os reporta. Uma nova tentativa com a mesma chave continua idempotente. O bloqueio cobre processos no mesmo armazenamento local e requer `flock` funcional no sistema de arquivos usado.

## Decisões técnicas propostas

- Fotos são opcionais, até cinco por ocorrência; máximo de 8 MiB e 20 milhões de pixels por foto. Apenas JPEG, PNG, GIF e WebP foram implementados. Todos são decodificados e recodificados em WebP, sem metadados de origem. HEIC não é aceito.
- O limite municipal e os 15 bairros vêm das camadas públicas CigaGEO. A extração, CRS, reparo geométrico e limitações estão em `backend/database/boundaries/README.md`. A migração `003_bairro_state.sql` reclassifica os registros existentes na mesma transação, sem escolher arbitrariamente um bairro sobreposto. `php backend/bin/backfill-bairros.php` permite recalcular após troca da base; classificações manuais futuras ficam preservadas.
- O mapa incluído no PDF apresenta contorno municipal CigaGEO e cruzes para os pontos filtrados, sem ruas ou mapa base. A seleção de fotos inclui arquivos reais; foto ausente causa falha de geração, preservando a possibilidade de tentar novamente.
- Contatos classificados como mordedura, arranhão e lambedura são ataques; a taxonomia final depende da equipe municipal. Leitura é global; andamento é separado. Protocolos e códigos são derivados de IDs SQLite.
- As contas criadas pelo CLI recebem as quatro permissões. Ainda não há interface de administração de contas nem integração com identidade municipal. Controle de volume de envios públicos depende de política municipal; a API ainda não limita taxa por origem.

## Verificações executadas

`backend/tests/run.php`: 30 checks de polígono, migração repetível, validação, idempotência, WebP, autenticação, CSRF, leitura global, versões, andamento, unificação, correção, filtros NULL, indicadores, mapa e PDF. `backend/tests/http_smoke.py`: envio público multipart, retry, login sintético, bloqueio de caminhos, CSRF, conflito de versão, leitura, indicadores e PDF parseado por `pypdf` quando disponível. `php -l` passou em todos os arquivos PHP antes da revisão final. Fotos sintéticas de teste e banco temporário são removidos; `backend/storage/database/vigiraiva.sqlite` vazio foi criado pelo comando de migração local e fica ignorado pelo Git.
