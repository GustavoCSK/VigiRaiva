# VigiRaiva com Docker

## Execução local

Pré-requisitos: Docker Engine e Docker Compose 2.24.4 ou superior.
Execute na raiz do repositório:

```bash
docker compose up -d --build --wait
```

Abra http://localhost:8080 e, para acesso interno,
http://localhost:8080/pages/servidor/login.html.
Para outra porta, use `HTTP_PORT=8081 docker compose up -d --build --wait`.
O serviço é publicado somente em 127.0.0.1. HTTP em localhost permite testar
geolocalização; acesso remoto requer HTTPS e configuração de implantação.

O Compose executa as migrações e o backfill de bairros em `db-init` antes
de iniciar PHP-FPM. O Nginx aguarda o backend saudável. `db-init` terminar
com código 0 é esperado. Não há contas ou senhas padrão. Crie a primeira
conta interativamente:

```bash
docker compose exec backend php bin/create-user.php --perfil=administrador
```

O frontend estático, o backend PHP e as configurações fazem parte das imagens.
Depois de alterar código ou configuração, reconstrua com o comando inicial.
O runtime Docker usa PHP 8.5, compatível com `backend/composer.json` (`^8.5`).
A instalação Composer verifica os requisitos de plataforma e usa o lockfile.

## Verificação

```bash
docker compose ps -a
docker compose logs --tail=100
curl --fail http://localhost:8080/health
curl --fail http://localhost:8080/api/health
curl --fail http://localhost:8080/api/ready
curl --fail http://localhost:8080/api/territorio
docker compose exec backend composer check-platform-reqs --no-dev
docker compose exec backend php tests/run.php
python3 tools/docker-smoke.py
node --test frontend/tests/*.test.mjs
```

`/health` verifica o Nginx. `/api/health` deve informar `status: ok`,
`webp: true`, banco e migrações disponíveis. `/api/ready` deve informar
`ready: true`. O processo PHP-FPM roda como usuário sem privilégios;
o SQLite e as fotos ficam fora da raiz HTTP.

## Persistência e atualização

O volume `vigiraiva_vigiraiva-storage` guarda banco e fotos em
`/var/www/html/storage`. O nome de projeto é fixado em `vigiraiva` para
reutilizar o volume existente mesmo quando a pasta do checkout muda.
`docker compose down` preserva esses dados; `down -v` os apaga.
As variáveis de ambiente do backend usam os padrões do Compose e podem ser
alteradas pelo ambiente do comando ou por `--env-file`. O caminho `DB_PATH`
é fixo em `/var/www/html/storage/database/vigiraiva.sqlite` nos dois serviços
para manter a inicialização e o PHP-FPM no mesmo banco. Um `backend/.env`
do host não é copiado para a imagem.

Antes de atualizar uma instalação com dados reais, pare as gravações e faça
backup conjunto do SQLite e das fotos. Consulte
[operações](backend/docs/operations.md#backup-e-restauração).
Os antigos perfis `backup` e `scheduler` foram retirados do Compose: usavam
comandos incompatíveis com a imagem e scripts de agendamento inexistentes.
Não existe backup automático habilitado por esta configuração. Agendamento,
retenção e restauração devem ser configurados e ensaiados na hospedagem.

Para falhas de inicialização, examine primeiro `docker compose logs db-init`
e `docker compose logs backend`. Não remova o volume para corrigir permissões.
Volumes importados precisam manter acesso de leitura e escrita para UID/GID
1000. Novos volumes recebem as permissões da imagem.

## Implantação com HTTPS

A sobreposição `docker-compose.prod.yml` encaminha o tráfego por Traefik,
que termina TLS e alcança o Nginx pela rede interna. Requer domínio público,
DNS e portas 80/443 disponíveis, e configuração real de ACME e ambiente:

```bash
cp backend/.env.example .env.prod
# Revise .env.prod (APP_ENV=production), o domínio e o e-mail ACME.
# DB_PATH é fixado pelo Compose; não pode ser alterado pelo arquivo.
docker compose --env-file .env.prod -f docker-compose.yml -f docker-compose.prod.yml config --quiet
docker compose --env-file .env.prod -f docker-compose.yml -f docker-compose.prod.yml up -d --build --wait
```

Esse procedimento não foi implantado nem validado com certificados públicos.
A autorização desta tarefa cobre execução local. Aprovação municipal,
política de privacidade, backup/restauração na hospedagem e demais critérios
de campo continuam pendentes conforme [README](README.md).

Referências de configuração: [ordem de inicialização do Compose](https://docs.docker.com/compose/how-tos/startup-order/)
e [volumes persistentes](https://docs.docker.com/reference/compose-file/volumes/).
