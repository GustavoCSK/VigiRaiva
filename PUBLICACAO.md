# Publicação do Vigiraiva no servidor

Guia para a equipe de TI publicar o Vigiraiva num servidor Linux (Ubuntu 22.04+ ou Debian 12+) com Nginx, PHP-FPM e HTTPS. Os detalhes de cada item, a versão para Apache e as explicações de segurança estão no [INSTALACAO.md](INSTALACAO.md), seção 7.

> Nos comandos e arquivos abaixo, troque **`SEU-DOMINIO`** pelo endereço do site (ex.: `vigiraiva.canoinhas.sc.gov.br`). O domínio precisa apontar para o IP do servidor antes do passo 5.

---

## Requisitos

| Item | Valor |
| --- | --- |
| Sistema | Linux Ubuntu 22.04+ ou Debian 12+ |
| Servidor web | Nginx (ou Apache, ver INSTALACAO.md) |
| PHP | 8.2 ou mais novo, com `pdo_sqlite`, `gd`, `fileinfo`, `mbstring`, `exif` e `openssl` |
| Banco | SQLite (arquivo local; não precisa de servidor de banco) |
| Espaço | ~200 MB + fotos (cada foto fica com no máximo ~1 MB) |
| Rede | HTTPS obrigatório (a localização do celular só funciona em HTTPS) |

---

## 1. Instalar os programas

```bash
sudo apt update
sudo apt install nginx php-fpm php-sqlite3 php-gd php-mbstring git sqlite3 certbot python3-certbot-nginx
php -v          # confira a versão (8.2 ou mais nova)
ls /run/php     # anote o nome do socket, ex.: php8.3-fpm.sock
```

## 2. Ajustar o PHP

No `php.ini` do FPM (ex.: `/etc/php/8.3/fpm/php.ini`; troque `8.3` pela versão instalada):

```ini
upload_max_filesize = 8M
post_max_size = 48M
max_file_uploads = 20
expose_php = Off
```

```bash
sudo systemctl restart php8.3-fpm
```

## 3. Baixar o projeto

```bash
sudo git clone https://github.com/agfuc/VigiRaiva.git /var/www/vigiraiva
cd /var/www/vigiraiva
```

## 4. Preparar o banco, os bairros e o administrador

```bash
sudo chown -R www-data:www-data backend/database backend/storage
sudo -u www-data php backend/bin/migrar.php
sudo -u www-data php backend/bin/importar-bairros.php
sudo -u www-data php backend/bin/criar-admin.php      # pergunta nome, e-mail e senha
```

O banco do servidor começa vazio. Os demais usuários são criados depois, pelo painel, pelo administrador.

## 5. Configurar o Nginx

Crie `/etc/nginx/sites-available/vigiraiva` com o conteúdo abaixo. Troque `SEU-DOMINIO` e, nas duas linhas `fastcgi_pass`, o `php8.3-fpm.sock` pelo nome anotado no passo 1.

```nginx
server {
    listen 80;
    server_name SEU-DOMINIO;
    root /var/www/vigiraiva/frontend;
    client_max_body_size 48m;

    # Formulário público: sem log de acesso (privacidade, nenhum IP é guardado).
    location /api/publico/ {
        access_log off;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME /var/www/vigiraiva/backend/public/index.php;
        fastcgi_param VIGIRAIVA_AMBIENTE producao;
        # Cloudflare Turnstile (opcional): descomente e preencha as chaves.
        # fastcgi_param VIGIRAIVA_TURNSTILE_SITE_KEY   "CHAVE-DO-SITE";
        # fastcgi_param VIGIRAIVA_TURNSTILE_SECRET_KEY "CHAVE-SECRETA";
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    location /api/ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME /var/www/vigiraiva/backend/public/index.php;
        fastcgi_param VIGIRAIVA_AMBIENTE producao;
        # fastcgi_param VIGIRAIVA_TURNSTILE_SITE_KEY   "CHAVE-DO-SITE";
        # fastcgi_param VIGIRAIVA_TURNSTILE_SECRET_KEY "CHAVE-SECRETA";
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    location / {
        try_files $uri $uri/ =404;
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

```bash
sudo ln -s /etc/nginx/sites-available/vigiraiva /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

Só a pasta `frontend/` e a rota `/api` ficam acessíveis. `backend/database`, `backend/storage` e `backend/config` nunca podem ser servidos pela web.

## 6. Ligar o HTTPS (certificado gratuito)

```bash
sudo certbot --nginx -d SEU-DOMINIO --redirect
```

O certbot passa o site para a porta 443 e renova o certificado sozinho. Quando tudo estiver funcionando, aumente o `max-age` do `Strict-Transport-Security` aos poucos, até `31536000` (1 ano).

## 7. Conferir

- Abra `https://SEU-DOMINIO/` (página pública) e `https://SEU-DOMINIO/painel/login.html` (equipe).
- Faça um registro de teste pelo celular, usando a localização.
- Confira os cabeçalhos de segurança:
  ```bash
  curl -I https://SEU-DOMINIO/
  ```
  Devem aparecer `Content-Security-Policy`, `X-Frame-Options` e `Strict-Transport-Security`.

## 8. Cloudflare (opcional)

- **Turnstile ("Não sou um robô"):**
  1. No painel do Cloudflare, crie um widget para `SEU-DOMINIO`.
  2. Preencha as duas chaves nas linhas `fastcgi_param` do passo 5 e tire o `#` delas.
  3. Recarregue o Nginx.
- **Proxy, WAF e limite de requisições:** INSTALACAO.md, seção 7, "Cloudflare como proxy".
- As chaves **nunca** podem ir para o código nem para o GitHub.

## 9. Backup diário

O banco e as fotos precisam ser copiados **juntos**. Exemplo com o cron do root (todo dia às 2h, guardando 30 dias):

```bash
sudo mkdir -p /var/backups/vigiraiva
sudo crontab -e
```

```cron
0 2 * * * D=$(date +\%F); sqlite3 /var/www/vigiraiva/backend/database/vigiraiva.sqlite ".backup /var/backups/vigiraiva/banco-$D.sqlite" && tar -czf /var/backups/vigiraiva/fotos-$D.tar.gz -C /var/www/vigiraiva/backend/storage fotos && find /var/backups/vigiraiva -mtime +30 -delete
```

Guarde também uma cópia dos backups fora do servidor.

## 10. Atualizar o sistema

```bash
cd /var/www/vigiraiva
sudo git pull
sudo -u www-data php backend/bin/migrar.php
sudo systemctl reload php8.3-fpm
```

## Privacidade

- O formulário público é anônimo: o sistema não guarda IP, cookies nem dados pessoais. Por isso, o log de acesso de `/api/publico/` fica desligado.
- O mapa carrega imagens do OpenStreetMap. Com o Turnstile ligado, o widget também se conecta ao Cloudflare. Os dois recebem o IP do visitante, e isso deve constar na política de privacidade da Prefeitura.
