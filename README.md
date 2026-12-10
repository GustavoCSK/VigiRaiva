# VigiRaiva

Sistema web para registrar e acompanhar avistamentos de cães e ocorrências de ataques em Canoinhas-SC. O público envia relatos; servidores autorizados consultam, complementam e acompanham registros, mapas e relatórios.

O [plano de desenvolvimento integrado](PLANO-DE-DESENVOLVIMENTO.md) define o escopo da próxima versão, os marcos e os critérios de aceite.

## Estado da entrega

A aplicação local está implementada em HTML, CSS e JavaScript no `frontend/`, PHP 8.6 ou superior com arquitetura MVC no `backend/` e SQLite. QA verificou o código do commit `c4aeac2` com dados sintéticos: 18 dos 21 critérios de aceite aprovados, nenhum defeito reproduzido e três critérios sem evidência completa. Isso **não autoriza publicação**. Faltam GPS concedido em dispositivo real (CA03), teste com leitor de tela e aprovação visual municipal (CA16), além de restauração na hospedagem escolhida (CA20).

Os limites e 15 bairros vêm das camadas públicas do [CigaGEO Canoinhas](https://canoinhas.geo.ciga.sc.gov.br/externo). O procedimento e a procedência estão em [backend/database/boundaries/README.md](backend/database/boundaries/README.md). Sobreposições e trechos de bairros fora do limite municipal exigem homologação; a permissão para redistribuir esses dados também precisa de confirmação. O mapa-base OpenStreetMap carrega automaticamente e oferece controles de zoom. No formulário, é possível buscar um endereço de Canoinhas, selecionar o resultado e ajustar o ponto. A busca oferece sugestões locais de um extrato OpenStreetMap com cobertura urbana parcial (379 registros), sem depender do Photon. Ruas sem número cadastrado têm posição aproximada; marcação manual, GPS e coordenadas continuam disponíveis.

A entrega de código e as verificações automatizadas locais estão concluídas para o escopo implementado. O aceite final permanece pendente dos critérios externos abaixo e da validação visual final da nova interface. Não houve publicação.

## Executar com Docker

```bash
docker compose up -d --build --wait
```

Abra http://localhost:8080. Banco e fotos persistem no volume do Compose;
as migrações são executadas automaticamente antes do backend. O runtime da
imagem usa PHP 8.5, compatível com o requisito Composer `^8.5`.
Consulte [DOCKER.md](DOCKER.md) para criar a conta administrativa,
verificar a execução e configurar o ambiente.

## Executar localmente

Pré-requisitos em Linux e Windows: PHP `^8.6` (alvo validado: 8.6.0) com PDO SQLite, GD/WebP, fileinfo, EXIF e iconv; Composer; Node.js; Python 3; navegador com JavaScript. Geolocalização exige contexto seguro (HTTPS ou `localhost`). Não há credenciais padrão.

Instale as extensões PHP pelo gerenciador de pacotes da distribuição, pelo gerenciador do runtime ou pelo instalador escolhido no Windows. Confirme que `php`, `composer`, `node` e `python3` ou `python` estão no `PATH`:

```bash
php --version
php -m
composer --version
node --version
python3 --version
```

No Windows, use `python --version` caso `python3` não esteja definido. Se `php` não estiver no `PATH`, use o caminho completo do executável em todos os comandos PHP. Exemplos: `C:\php\php.exe` no PowerShell ou `/opt/php/bin/php` em Linux.

A partir da raiz do repositório, copie a configuração local e prepare o banco. Os comandos abaixo criam o primeiro administrador. Para outras contas, selecione explicitamente `--perfil=agente`, `--perfil=gestor` ou `--perfil=administrador`; a criação sem perfil é recusada.

### Linux

```bash
composer install --working-dir=backend --no-interaction
test -f backend/.env || cp backend/.env.example backend/.env
php backend/bin/migrate.php
php backend/bin/create-user.php --perfil=administrador
php -S localhost:8000 -t frontend tools/dev-router.php
```

### Windows PowerShell

```powershell
composer install --working-dir=backend --no-interaction
if (-not (Test-Path backend/.env)) { Copy-Item backend/.env.example backend/.env }
php backend/bin/migrate.php
php backend/bin/create-user.php --perfil=administrador
php -S localhost:8000 -t frontend tools/dev-router.php
```

Abra `http://localhost:8000` para o formulário público e `http://localhost:8000/pages/servidor/login.html` para o acesso interno. Encerre o servidor com Ctrl+C. O roteador local serve apenas páginas e arquivos permitidos do frontend e encaminha `/api/*` ao backend; `backend/storage` não fica exposto. Em outro terminal, a verificação básica é:

### Linux

```bash
php backend/tests/run.php
node --test frontend/tests/*.test.mjs
export PHP_BIN="$(command -v php)"
python3 -B backend/tests/http_smoke.py
```

### Windows PowerShell

```powershell
php backend/tests/run.php
node --test frontend/tests/*.test.mjs
$env:PHP_BIN = (Get-Command php).Source
python -B backend/tests/http_smoke.py
```

O teste HTTP usa banco e imagens sintéticos isolados. Para demais verificações, migrações, cotas, recuperação de uploads e limites PDF, consulte [backend/docs/operations.md](backend/docs/operations.md). Se `php` não estiver no `PATH`, invoque todos os comandos PHP com o caminho absoluto do executável. Antes dos testes Python, defina `PHP_BIN` com esse mesmo caminho; no Linux use `export PHP_BIN="/caminho/php"` e no PowerShell use `$env:PHP_BIN = "C:\caminho\php.exe"`.

## Dados e limites

O arquivo `backend/.env` configura o caminho do SQLite e as cotas locais. SQLite, fotos, credenciais e logs de execução ficam fora do Git. Fotos aceitas são JPEG, PNG, GIF e WebP, convertidas para WebP e armazenadas no diretório fixo `backend/storage/uploads/ocorrencias`. Cada arquivo usa o ID imutável da ocorrência e o número da imagem, por exemplo `042-1.webp`; o SQLite guarda somente o caminho relativo e as chaves de associação. Até cinco fotos são aceitas por ocorrência. HEIC não está implementado.

Os limites de login/envio e de exportação PDF são provisórios e configuráveis. O município deve definir a política final de cotas e filtros, validar a taxonomia, os limites geográficos, a identidade visual e os direitos dos dados CigaGEO.

## Produção e documentação

O servidor `php -S` é somente para desenvolvimento. A hospedagem deve configurar HTTPS, cabeçalhos de segurança/CSP, origem da conexão sob proxy, acesso privado a SQLite/fotos, monitoramento e backup consistente com restauração testada. Essa configuração ainda não foi entregue nem validada.

- [spec.md](spec.md): requisitos, arquitetura, decisões e critérios CA01–CA21.
- [agents.md](agents.md): progresso, responsáveis, verificações e decisões.
- [backend/docs/api.md](backend/docs/api.md): contrato da API.
- [frontend/DESIGN.md](frontend/DESIGN.md): decisões da interface.

Ao terminar uma etapa, registre decisões e verificações em `agents.md`, revise o diff e faça um commit restrito ao trabalho concluído. Preserve arquivos locais não rastreados que não façam parte da entrega.
