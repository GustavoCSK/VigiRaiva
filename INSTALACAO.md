# INSTALAÇÃO - Projeto Vigiraiva

Guia para preparar uma máquina nova e rodar o Vigiraiva em modo de desenvolvimento.

O projeto **não usa** Node.js, npm, Composer nem framework. A única dependência é o **PHP 8.2 ou mais novo** com algumas extensões. O banco (SQLite) já vem embutido no PHP.

---

## 1. Requisitos

| Item | Versão | Observação |
| --- | --- | --- |
| PHP | 8.2 ou mais novo | Testado com PHP 8.6.0 (versão mais recente, de 19/11/2026) e 8.5.12 no Windows |
| Extensões do PHP | `pdo_sqlite`, `gd`, `fileinfo`, `mbstring`, `exif` | `exif` é opcional: serve para endireitar fotos tiradas com o celular "deitado" |
| Navegador | Chrome, Edge ou Firefox atualizados | O GPS do navegador só funciona em `localhost` ou em HTTPS |
| Internet | Só para os mapas | As imagens do mapa vêm do OpenStreetMap |

As bibliotecas do mapa (Leaflet) já estão dentro do projeto em `frontend/assets/vendor/`; não é preciso baixar nada.

---

## 2. Instalar o PHP

### Windows

Escolha **uma** das opções:

**Opção A: pelo winget.** Abra o PowerShell, procure o pacote do PHP e instale o de versão 8.2 ou mais nova, usando o código (Id) que aparecer na lista:

```powershell
winget search PHP.PHP
```

```powershell
winget install --id <Id-da-lista>
```

Feche e abra o terminal de novo para o comando `php` ser reconhecido.

**Opção B: manual.**

1. Baixe o ZIP "VS18 x64 Non Thread Safe" do PHP 8.6 em https://windows.php.net/download/ (o PHP 8.6 precisa do Visual C++ Redistributable 2026; o 8.4 e o 8.5 usam o ZIP "VS17").
2. Extraia para uma pasta, por exemplo `C:\php`.
3. Adicione essa pasta ao `PATH` do Windows (Configurações > Sistema > Sobre > Configurações avançadas do sistema > Variáveis de Ambiente > `Path` > Novo).
4. Abra um terminal novo.

Confira a instalação:

```powershell
php -v
```

### Linux (Debian/Ubuntu)

```bash
sudo apt update
sudo apt install php-cli php-sqlite3 php-gd php-mbstring
```

`fileinfo` e `exif` normalmente já vêm no pacote `php-cli` (para conferir: `php -m`).

---

## 3. Ligar as extensões do PHP

No Windows, o PHP vem com as extensões desligadas. Há dois caminhos:

### Caminho 1: usar o `php-dev.cmd` (recomendado, não mexe em nada do sistema)

O projeto já traz o `php-dev.cmd`, que roda o PHP com as extensões ligadas só para o Vigiraiva. Use `php-dev.cmd` no lugar de `php` em todos os comandos deste guia. Nada mais a fazer.

### Caminho 2: ligar de vez no `php.ini`

1. Descubra qual `php.ini` está em uso:

   ```powershell
   php --ini
   ```

   Se aparecer `Loaded Configuration File: (none)`, copie o `php.ini-development` da pasta do PHP para `php.ini`.
2. Abra o `php.ini` e tire o `;` do começo destas linhas:

   ```ini
   extension_dir = "ext"
   extension=fileinfo
   extension=gd
   extension=mbstring
   extension=exif
   extension=pdo_sqlite
   ```

3. No mesmo arquivo, ajuste os limites de envio de fotos:

   ```ini
   upload_max_filesize = 8M
   post_max_size = 48M
   max_file_uploads = 20
   ```

4. Confira (as cinco extensões devem aparecer):

   ```powershell
   php -m
   ```

---

## 4. Copiar o projeto para a outra máquina

Copie a pasta inteira do projeto. Se já existirem, **não copie** (cada máquina deve ter os seus):

- `backend/database/vigiraiva.sqlite` (e os arquivos `vigiraiva.sqlite-wal` e `vigiraiva.sqlite-shm`)
- o conteúdo de `backend/storage/fotos/` e `backend/storage/logs/`

> Exceção: se a intenção for **levar os dados junto** (backup), copie o arquivo `.sqlite` **e** a pasta `storage/fotos/` sempre juntos, com o servidor parado.

---

## 5. Preparar o banco e o primeiro usuário

Todos os comandos abaixo são rodados **na pasta raiz do projeto**. No Windows, use o `php-dev.cmd` no lugar de `php` (Caminho 1) ou `php` direto (Caminho 2).

1. Criar o banco e as pastas de fotos e logs:

   ```powershell
   .\php-dev.cmd backend\bin\migrar.php
   ```

2. Importar os bairros.

   O projeto já traz `backend/database/bairros.geojson` com os **15 bairros oficiais do CIGA Geo de Canoinhas** (camada `canoinhas:bairro`, obtida em 18/11/2026). Basta rodar:

   ```powershell
   .\php-dev.cmd backend\bin\importar-bairros.php
   ```

   > **Fonte dos dados:** os dados de geolocalização devem vir do **CIGA Geo de Canoinhas** (https://canoinhas.geo.ciga.sc.gov.br/externo), mantido pelo CIGA. O serviço WFS do portal está desligado, então o arquivo foi gerado pelo WMS público do GeoServer, que devolve a camada como vetores em KML (sem simplificação), depois convertida para GeoJSON com a propriedade `nome`:
   >
   > `https://maps.geo.ciga.sc.gov.br/portal/canoinhas/wms?service=WMS&version=1.1.1&request=GetMap&layers=canoinhas:bairro&styles=&srs=EPSG:4326&bbox=-50.9,-26.7,-49.8,-25.8&width=2048&height=2048&format=application/vnd.google-earth.kml%2Bxml&format_options=mode:download;kmscore:100;kmattr:true`
   >
   > Se a Prefeitura alterar os bairros, baixe de novo por esse endereço (ou exporte a camada pelo QGIS em GeoJSON, SRC EPSG:4326), salve como `backend/database/bairros.geojson` e rode o importador outra vez. A caixa limite do município em `backend/config/config.php` foi calculada a partir da camada `canoinhas:limite_municipal` do mesmo serviço.

   - Só para testes, existe também um arquivo com 2 bairros fictícios:

     ```powershell
     .\php-dev.cmd backend\bin\importar-bairros.php backend\database\bairros.exemplo.geojson
     ```

   O arquivo precisa ser um GeoJSON `FeatureCollection`, com a propriedade `nome` em cada bairro e geometria `Polygon` ou `MultiPolygon` em latitude/longitude (WGS84). Pode rodar de novo quando quiser: bairros com o mesmo nome são atualizados e o bairro dos registros já existentes é recalculado.

3. Criar o primeiro administrador (o script pergunta nome, e-mail e senha):

   ```powershell
   .\php-dev.cmd backend\bin\criar-admin.php
   ```

   Os demais usuários são criados depois, pelo painel, por esse administrador.

---

## 6. Rodar o sistema

```powershell
.\iniciar.cmd
```

Abra no navegador:

- http://localhost:8000: área pública (registro anônimo);
- http://localhost:8000/painel/login.html: painel da equipe (entre com o administrador criado no passo 5.3).

Para usar outra porta: `.\iniciar.cmd 8080`. Para parar, use `Ctrl+C` no terminal.

Para conferir só a API, abra http://localhost:8000/api/opcoes: deve aparecer um JSON com as opções dos formulários.

### Testar no celular na mesma rede

O GPS do navegador só funciona em `localhost` ou em HTTPS. Para testar o GPS no celular, publique o sistema com HTTPS (seção 7) ou use um túnel HTTPS de desenvolvimento.

---

## 7. Produção (Apache ou Nginx)

Em produção, **não** use o servidor embutido do PHP. A ideia é:

- a pasta `frontend/` é a raiz do site;
- o endereço `/api` é atendido por `backend/public/index.php`;
- `backend/database/`, `backend/storage/` e `backend/config/` **nunca** podem ser acessíveis pela web;
- defina a variável de ambiente `VIGIRAIVA_AMBIENTE=producao` (esconde detalhes de erros);
- use HTTPS (necessário para o GPS do celular e para o cookie seguro da sessão);
- dê permissão de escrita ao usuário do servidor web em `backend/database/` e `backend/storage/`.

### Exemplo Apache

```apache
<VirtualHost *:443>
    ServerName vigiraiva.exemplo.gov.br
    DocumentRoot /var/www/vigiraiva/frontend

    Alias /api /var/www/vigiraiva/backend/public
    <Directory /var/www/vigiraiva/backend/public>
        AllowOverride All
        Require all granted
    </Directory>

    SetEnv VIGIRAIVA_AMBIENTE producao

    # Segurança: força HTTPS (veja a dica sobre max-age abaixo).
    Header always set Strict-Transport-Security "max-age=300"

    # Segurança das páginas (os mesmos cabeçalhos do router.php). A API manda os dela pelo PHP.
    <Directory /var/www/vigiraiva/frontend>
        Header set Content-Security-Policy "default-src 'self'; img-src 'self' data: blob: https://tile.openstreetmap.org; style-src 'self'; script-src 'self' https://challenges.cloudflare.com; frame-src https://challenges.cloudflare.com; connect-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'"
        Header set X-Content-Type-Options "nosniff"
        Header set X-Frame-Options "DENY"
        Header set Referrer-Policy "no-referrer"
        Header set Permissions-Policy "geolocation=(self), camera=(), microphone=(), payment=(), usb=()"
        Header set Cross-Origin-Opener-Policy "same-origin"
    </Directory>

    # Privacidade (RN04): não registrar o acesso ao formulário público.
    SetEnvIf Request_URI "^/api/publico/" sem_log
    CustomLog ${APACHE_LOG_DIR}/vigiraiva-acesso.log combined env=!sem_log
</VirtualHost>
```

É preciso os módulos `mod_rewrite` e `mod_headers` ligados (`sudo a2enmod rewrite headers`).

### Exemplo Nginx + PHP-FPM

```nginx
server {
    listen 443 ssl;
    server_name vigiraiva.exemplo.gov.br;
    root /var/www/vigiraiva/frontend;
    client_max_body_size 48m;

    location /api/publico/ {
        access_log off;  # privacidade (RN04)
        add_header Strict-Transport-Security "max-age=300" always;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME /var/www/vigiraiva/backend/public/index.php;
        fastcgi_param VIGIRAIVA_AMBIENTE producao;
        fastcgi_pass unix:/run/php/php8.6-fpm.sock;  # troque 8.6 pela versão instalada (ls /run/php)
    }

    location /api/ {
        add_header Strict-Transport-Security "max-age=300" always;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME /var/www/vigiraiva/backend/public/index.php;
        fastcgi_param VIGIRAIVA_AMBIENTE producao;
        fastcgi_pass unix:/run/php/php8.6-fpm.sock;  # troque 8.6 pela versão instalada (ls /run/php)
    }

    location / {
        try_files $uri $uri/ =404;
        # Segurança das páginas (os mesmos cabeçalhos do router.php). A API manda os dela pelo PHP.
        add_header Strict-Transport-Security "max-age=300" always;
        add_header Content-Security-Policy "default-src 'self'; img-src 'self' data: blob: https://tile.openstreetmap.org; style-src 'self'; script-src 'self' https://challenges.cloudflare.com; frame-src https://challenges.cloudflare.com; connect-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'" always;
        add_header X-Content-Type-Options "nosniff" always;
        add_header X-Frame-Options "DENY" always;
        add_header Referrer-Policy "no-referrer" always;
        add_header Permissions-Policy "geolocation=(self), camera=(), microphone=(), payment=(), usb=()" always;
        add_header Cross-Origin-Opener-Policy "same-origin" always;
    }
}
```

No servidor, o `php.ini` precisa das extensões e limites da seção 3 (Caminho 2). Coloque também `expose_php = Off`, para o PHP não divulgar a versão.

**Cabeçalhos de segurança.** Sem eles, o navegador não aplica as proteções contra XSS e clickjacking nas páginas. Depois de publicar, confira com `curl -I https://vigiraiva.exemplo.gov.br/`: devem aparecer `Content-Security-Policy`, `X-Frame-Options` e `Strict-Transport-Security`.

**HSTS (`Strict-Transport-Security`).** Os exemplos usam `max-age=300` (5 minutos) de propósito. Quando o HTTPS estiver funcionando sem problemas, aumente aos poucos até `max-age=31536000` (1 ano). Um valor alto com HTTPS mal configurado deixa o site inacessível nos navegadores que já o visitaram, até o prazo vencer.

**Servidor atrás de proxy (HTTPS terminado em outro servidor).** O cookie da sessão só recebe `Secure` quando o PHP percebe o HTTPS (`$_SERVER['HTTPS']` ou porta 443). Se o HTTPS terminar num proxy, repasse `HTTPS on` para o PHP (`fastcgi_param HTTPS on;` no Nginx ou `SetEnv HTTPS on` no Apache).

### Cloudflare Turnstile (anti-robô)

O formulário público e o login da equipe podem exigir a verificação "Não sou um robô" do **Cloudflare Turnstile**. Ela fica **desligada** até as chaves serem configuradas; sem elas, o sistema funciona como antes (o honeypot e o tempo mínimo de preenchimento continuam valendo).

1. No painel do Cloudflare (gratuito), abra **Turnstile > Add widget**, informe o domínio do site (e `localhost` para testes) e escolha o modo **Managed**.
2. Copie a **Site Key** (pública) e a **Secret Key** (secreta).
3. Defina as variáveis de ambiente no servidor (nunca grave as chaves no código nem no GitHub):
   - `VIGIRAIVA_TURNSTILE_SITE_KEY` = Site Key
   - `VIGIRAIVA_TURNSTILE_SECRET_KEY` = Secret Key

   No Apache: `SetEnv VIGIRAIVA_TURNSTILE_SITE_KEY "..."` dentro do `<VirtualHost>`. No PHP-FPM: `env[VIGIRAIVA_TURNSTILE_SITE_KEY] = ...` no pool. No Windows, para testar: `set VIGIRAIVA_TURNSTILE_SITE_KEY=...` no mesmo terminal antes do `iniciar.cmd`.
4. O PHP precisa da extensão **openssl** (o `php-dev.cmd` já a liga) para conferir o token em `https://challenges.cloudflare.com`.
5. A Content-Security-Policy das páginas precisa liberar `https://challenges.cloudflare.com` em `script-src` e `frame-src` (os exemplos acima e o `router.php` já fazem isso).

Chaves de **teste** do próprio Cloudflare, para conferir sem conta: Site Key `1x00000000000000000000AA` com Secret Key `1x0000000000000000000000000000000AA` (sempre aprova) ou `2x0000000000000000000000000000000AA` (sempre recusa).

**Privacidade (RN04).** O Vigiraiva **não** envia o endereço de internet do cidadão ao Cloudflare (o campo opcional `remoteip` não é usado). Mas o widget roda no navegador e se conecta aos servidores do Cloudflare, que recebem o endereço de internet; quando a verificação está ligada, o rodapé do formulário público avisa isso. Mencione também na política de privacidade da Prefeitura.

Se o Cloudflare não responder, o envio é recusado com uma mensagem pedindo para tentar de novo (a verificação não é pulada).

### Cloudflare como proxy (WAF, HTTPS e limite de requisições)

Quando o site for publicado num domínio próprio, também dá para colocá-lo atrás do proxy do Cloudflare:

1. Cadastre o domínio no Cloudflare e deixe o registro DNS do site com a nuvem **laranja** (Proxied).
2. **SSL/TLS > Overview:** modo **Full (strict)**, com um certificado válido no servidor (ex.: Let's Encrypt ou o *Origin Certificate* do Cloudflare). Ligue **Always Use HTTPS**.
3. **Security > WAF:** ligue as regras gerenciadas e o **Bot Fight Mode**.
4. **Security > WAF > Rate limiting rules:** limite `POST /api/auth/login` (ex.: 10 por minuto por IP) e `POST /api/publico/registros` (ex.: 5 por minuto por IP). Isso soma à trava de login por e-mail que o sistema já tem.
5. **Caching > Cache Rules:** *Bypass cache* para `/api/*` (as respostas da API nunca podem ficar em cache).
6. No servidor de origem, aceite conexões só dos IPs do Cloudflare (lista em `https://www.cloudflare.com/ips/`), para ninguém contornar o proxy.
7. Repasse o HTTPS ao PHP como no item acima (`SetEnv HTTPS on` / `fastcgi_param HTTPS on;`), porque o Cloudflare fala com a origem por HTTPS e o cookie seguro depende disso.

O sistema não lê o IP do visitante (nem o cabeçalho `CF-Connecting-IP`), então nada muda no código. Desative ou anonimize os logs de acesso do Cloudflare para `/api/publico/*`, como já recomendado para o servidor web.

---

## 8. Banco de teste separado (opcional)

Para testar sem mexer no banco de verdade, defina duas variáveis de ambiente antes de rodar os comandos. No PowerShell:

```powershell
$env:VIGIRAIVA_BANCO = "C:\temp\vigiraiva-teste\teste.sqlite"; $env:VIGIRAIVA_FOTOS = "C:\temp\vigiraiva-teste\fotos"
```

Depois rode a seção 5 e a seção 6 nesse mesmo terminal. Ao fechar o terminal, as variáveis deixam de valer.

### Testes de segurança

O `testes/seguranca.sh` faz 56 verificações de segurança. Entre elas:
- acesso a arquivos internos com `../`;
- injeção de SQL;
- CSRF e sessão;
- permissões por perfil;
- força bruta no login;
- upload de arquivos falsos;
- fórmulas no CSV;
- cabeçalhos de segurança.

Ele cria sozinho um banco e uma pasta de fotos temporários, sobe o servidor numa porta própria e apaga tudo ao terminar. O banco de verdade não é usado.

No Windows, rode pelo **Git Bash** (vem com o Git), na raiz do projeto:

```bash
bash testes/seguranca.sh          # usa a porta 8766
bash testes/seguranca.sh 9000     # se a 8766 estiver ocupada
```

Cada item aparece como `[OK]` ou `[FALHA]`, e a última linha diz se tudo passou. Rode de novo sempre que mexer em login, sessão, upload, relatórios ou nos cabeçalhos.

---

## 9. Problemas comuns

| Sintoma | Causa e solução |
| --- | --- |
| `'php' não é reconhecido como um comando` | O PHP não está no `PATH`. Refaça a seção 2 e abra um terminal novo. |
| `could not find driver` ou `Call to undefined function imagecreatefromjpeg` | Extensões desligadas. Use o `php-dev.cmd` ou ligue-as no `php.ini` (seção 3). |
| `Status de sistema ausente: pendente. Rode as migrations.` | O banco não foi criado. Rode `backend\bin\migrar.php`. |
| Envio com fotos responde "As fotos enviadas são grandes demais" | `post_max_size` baixo. Ajuste conforme a seção 3. |
| Todos os registros aparecem como "Bairro não identificado" | Nenhum bairro importado, ou o ponto está fora dos polígonos. Veja a seção 5, passo 2. |
| `.ps1 não está assinado digitalmente` | Use os arquivos `.cmd` do projeto, que não dependem da política de execução do PowerShell. |
| O mapa aparece cinza | Sem internet ou endereço do OpenStreetMap bloqueado pela rede. |
| Erro ao gravar em `database` ou `storage` | Falta de permissão de escrita nessas pastas para o usuário que roda o PHP. |
| "Não foi possível confirmar a verificação anti-robô agora" | O PHP não alcança `https://challenges.cloudflare.com`: falta a extensão openssl, o servidor está sem internet ou um firewall bloqueia a saída. |
| O quadro "Não sou um robô" não aparece | A Content-Security-Policy do servidor não libera `https://challenges.cloudflare.com` em `script-src` e `frame-src`, ou a Site Key não vale para o domínio aberto. |
