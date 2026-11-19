# INSTALAÇÃO - Projeto Vigiraiva

Guia para preparar uma máquina nova e rodar o Vigiraiva em modo de desenvolvimento.

O projeto **não usa** Node.js, npm, Composer nem framework. A única dependência é o **PHP 8.2 ou mais novo** com algumas extensões. O banco (SQLite) já vem embutido no PHP.

---

## 1. Requisitos

| Item | Versão | Observação |
| --- | --- | --- |
| PHP | 8.2 ou mais novo | Testado com PHP 8.5.12 no Windows 11 |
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

1. Baixe o ZIP "VS17 x64 Non Thread Safe" em https://windows.php.net/download/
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

    # Privacidade (RN04): não registrar o acesso ao formulário público.
    SetEnvIf Request_URI "^/api/publico/" sem_log
    CustomLog ${APACHE_LOG_DIR}/vigiraiva-acesso.log combined env=!sem_log
</VirtualHost>
```

É preciso o módulo `mod_rewrite` ligado (`sudo a2enmod rewrite`).

### Exemplo Nginx + PHP-FPM

```nginx
server {
    listen 443 ssl;
    server_name vigiraiva.exemplo.gov.br;
    root /var/www/vigiraiva/frontend;
    client_max_body_size 48m;

    location /api/publico/ {
        access_log off;  # privacidade (RN04)
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME /var/www/vigiraiva/backend/public/index.php;
        fastcgi_param VIGIRAIVA_AMBIENTE producao;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }

    location /api/ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME /var/www/vigiraiva/backend/public/index.php;
        fastcgi_param VIGIRAIVA_AMBIENTE producao;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }

    location / {
        try_files $uri $uri/ =404;
    }
}
```

No servidor, o `php.ini` precisa das extensões e limites da seção 3 (Caminho 2).

---

## 8. Banco de teste separado (opcional)

Para testar sem mexer no banco de verdade, defina duas variáveis de ambiente antes de rodar os comandos. No PowerShell:

```powershell
$env:VIGIRAIVA_BANCO = "C:\temp\vigiraiva-teste\teste.sqlite"; $env:VIGIRAIVA_FOTOS = "C:\temp\vigiraiva-teste\fotos"
```

Depois rode a seção 5 e a seção 6 nesse mesmo terminal. Ao fechar o terminal, as variáveis deixam de valer.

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
