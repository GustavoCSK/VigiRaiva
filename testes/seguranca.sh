#!/usr/bin/env bash
# Testes de segurança do Vigiraiva (56 verificações).
#
# Sobe o servidor embutido do PHP numa porta própria, com um banco e uma pasta
# de fotos TEMPORÁRIOS (o banco de verdade não é tocado), ataca a aplicação e
# mostra [OK] ou [FALHA] para cada item. No fim, apaga tudo o que criou.
#
# Uso (na raiz do projeto; no Windows, pelo Git Bash):
#   bash testes/seguranca.sh            # porta 8766
#   bash testes/seguranca.sh 9000       # outra porta
#
# Precisa de: PHP 8.2+ (com as DLLs/módulos pdo_sqlite, gd, fileinfo, mbstring
# e exif disponíveis) e curl. Código de saída: 0 se tudo passou, 1 se não.

RAIZ="$(cd "$(dirname "$0")/.." && pwd)"
cd "$RAIZ" || exit 1
PORTA="${1:-8766}"
S="$(mktemp -d)"
# Git Bash: troca /tmp/... por C:/... para o php.exe e o curl.exe do Windows entenderem.
command -v cygpath >/dev/null && S="$(cygpath -m "$S")"
mkdir -p "$S/fotos"
FALHAS=0

# Liga as extensões como o php-dev.cmd faz (a pasta ext fica ao lado do php).
EXT="$(dirname "$(command -v php)")/ext"
if [ -d "$EXT" ]; then
  EXTS="-d extension_dir=$EXT -d extension=pdo_sqlite -d extension=gd -d extension=fileinfo -d extension=mbstring -d extension=exif"
else
  EXTS=""  # Linux: as extensões já vêm ligadas pelo php.ini do sistema.
fi
P="php $EXTS -d error_reporting=-1 -d display_errors=stderr -d log_errors=0 -d upload_max_filesize=8M -d post_max_size=48M -d max_file_uploads=20"
export VIGIRAIVA_BANCO="$S/teste.sqlite" VIGIRAIVA_FOTOS="$S/fotos"
$P backend/bin/migrar.php >/dev/null && $P backend/bin/importar-bairros.php >/dev/null || { echo "Falha ao preparar o banco temporário."; exit 1; }
printf 'Admin\nadmin@exemplo.com\nsenha12345\n' | $P backend/bin/criar-admin.php >/dev/null
$P -S localhost:$PORTA router.php > "$S/server.log" 2>&1 &
PID=$!; trap 'kill $PID 2>/dev/null; rm -rf "$S"' EXIT
for i in $(seq 1 50); do curl -s -o /dev/null localhost:$PORTA/ && break; done
B=localhost:$PORTA
ok(){ echo "  [OK]   $*"; }; ruim(){ echo "  [FALHA] $*"; FALHAS=$((FALHAS+1)); }
code(){ curl -s -o /dev/null -w '%{http_code}' "$@"; }
chk(){ # descricao esperado obtido
  if [ "$2" = "$3" ]; then ok "$1 ($3)"; else ruim "$1 (esperado $2, veio $3)"; fi; }

echo "== 1. Travessia de diretório e arquivos internos"
for u in "/../backend/config/config.php" "/%2e%2e/backend/config/config.php" "/..%2fbackend/database/teste.sqlite" \
         "/%2e%2e%2f%2e%2e%2fWindows/win.ini" "/backend/bootstrap.php" "/api/../../backend/config/config.php" \
         "/api/fotos/..%2f..%2fconfig" "/.htaccess" "/router.php"; do
  c=$(curl -s --path-as-is -o "$S/r" -w '%{http_code}' "$B$u"); if grep -q "<?php\|SQLite format\|\[fonts\]" "$S/r"; then ruim "$u vazou conteúdo ($c)"; else ok "$u -> $c sem vazamento"; fi
done

echo "== 2. Cabeçalhos de segurança"
curl -s -D "$S/h1" -o /dev/null $B/; curl -s -D "$S/h2" -o /dev/null $B/api/opcoes
for h in Content-Security-Policy X-Content-Type-Options X-Frame-Options Referrer-Policy; do
  grep -qi "^$h:" "$S/h1" && ok "HTML tem $h" || ruim "HTML sem $h"; done
for h in X-Content-Type-Options X-Frame-Options Cache-Control; do
  grep -qi "^$h:" "$S/h2" && ok "API tem $h" || ruim "API sem $h"; done
grep -qi "^Access-Control-Allow-Origin" "$S/h2" && ruim "API libera CORS" || ok "API não libera CORS para outros sites"
grep -qi "^X-Powered-By" "$S/h2" && ruim "API expõe X-Powered-By: $(grep -i '^X-Powered-By' "$S/h2" | tr -d '\r')" || ok "sem X-Powered-By"
grep -i "^Content-Security-Policy" "$S/h1" | tr -d '\r' | sed 's/^/        /'

echo "== 3. Rota pública não cria cookie (RN04)"
curl -s -D "$S/h3" -o /dev/null $B/api/opcoes; grep -qi "^Set-Cookie" "$S/h3" && ruim "rota pública enviou cookie" || ok "sem cookie na rota pública"

echo "== 4. Login, cookie e fixação de sessão"
J="$S/cj"; curl -s -c $J -o /dev/null -H 'Cookie: vigiraiva_sessao=fixado123456789012345678901234' -H 'Content-Type: application/json' -d '{"email":"admin@exemplo.com","senha":"senha12345"}' -D "$S/h4" $B/api/auth/login
grep -i "^Set-Cookie" "$S/h4" | tr -d '\r' | sed 's/^/        /'
grep -i "^Set-Cookie" "$S/h4" | grep -qi httponly && ok "cookie HttpOnly" || ruim "cookie sem HttpOnly"
grep -i "^Set-Cookie" "$S/h4" | grep -qi "samesite=strict" && ok "cookie SameSite=Strict" || ruim "cookie sem SameSite"
grep -i "^Set-Cookie" "$S/h4" | grep -q "fixado123" && ruim "aceitou id de sessão fixado" || ok "id de sessão novo após login (sem fixação)"
T=$(curl -s -b $J $B/api/auth/eu | grep -oE '"csrf_token":"[^"]+"' | cut -d'"' -f4)
chk "credencial errada" 401 "$(code -H 'Content-Type: application/json' -d '{"email":"admin@exemplo.com","senha":"errada"}' $B/api/auth/login)"
chk "e-mail inexistente" 401 "$(code -H 'Content-Type: application/json' -d '{"email":"ninguem@exemplo.com","senha":"errada"}' $B/api/auth/login)"
t1=$(curl -s -o /dev/null -w '%{time_total}' -H 'Content-Type: application/json' -d '{"email":"admin@exemplo.com","senha":"x"}' $B/api/auth/login)
t2=$(curl -s -o /dev/null -w '%{time_total}' -H 'Content-Type: application/json' -d '{"email":"nao@exemplo.com","senha":"x"}' $B/api/auth/login)
echo "        tempo falha (e-mail existe / não existe): ${t1}s / ${t2}s"
echo "        tentativa de força bruta: 8 senhas erradas seguidas..."
for i in $(seq 1 8); do c=$(code -H 'Content-Type: application/json' -d "{\"email\":\"admin@exemplo.com\",\"senha\":\"tentativa$i\"}" $B/api/auth/login); done
c=$(code -H 'Content-Type: application/json' -d '{"email":"admin@exemplo.com","senha":"senha12345"}' $B/api/auth/login)
[ "$c" = 429 ] && ok "senha certa recusada com 429 depois de 8 falhas (bloqueio ativo)" || ruim "sem bloqueio após 8 falhas ($c)"

echo "== 5. CSRF"
chk "POST sem token" 403 "$(code -b $J -X POST -H 'Content-Type: application/json' -d '{"nome":"x"}' $B/api/matilhas)"
chk "POST com token errado" 403 "$(code -b $J -X POST -H 'X-CSRF-Token: abc' -H 'Content-Type: application/json' -d '{"nome":"x"}' $B/api/matilhas)"
chk "logout sem token" 403 "$(code -b $J -X POST $B/api/auth/logout)"

echo "== 6. Injeção de SQL nos filtros"
for q in "busca=%27%20OR%201%3D1--" "busca=1%27%3B%20DROP%20TABLE%20usuario--" "bairro_id=1%20OR%201%3D1" "pagina=-1" "por_pagina=999999" "status_id[]=1)%20OR%20(1=1" "tipo=avistamento%27--"; do
  for rota in registros animais; do c=$(curl -s -b $J -o "$S/r" -w '%{http_code}' "$B/api/$rota?$q"); grep -qiE "SQLSTATE|syntax error|PDOException" "$S/r" && ruim "/$rota?$q expôs erro SQL" || ok "/$rota?$q -> $c sem erro SQL"; done
done
chk "tabela usuario continua existindo" 200 "$(code -b $J $B/api/usuarios)"

echo "== 7. Controle de acesso por perfil"
curl -s -b $J -X POST -H "X-CSRF-Token: $T" -H 'Content-Type: application/json' -d '{"nome":"Agente","email":"agente@exemplo.com","senha":"senha12345","perfil":"agente"}' -o /dev/null $B/api/usuarios
JA="$S/cja"; curl -s -c $JA -o /dev/null -H 'Content-Type: application/json' -d '{"email":"agente@exemplo.com","senha":"senha12345"}' $B/api/auth/login
TA=$(curl -s -b $JA $B/api/auth/eu | grep -oE '"csrf_token":"[^"]+"' | cut -d'"' -f4)
AID=$(curl -s -b $JA $B/api/auth/eu | grep -oE '"id":[0-9]+' | head -1 | cut -d: -f2)
chk "agente lista usuários" 403 "$(code -b $JA $B/api/usuarios)"
chk "agente cria usuário admin" 403 "$(code -b $JA -X POST -H "X-CSRF-Token: $TA" -H 'Content-Type: application/json' -d '{"nome":"X","email":"x@exemplo.com","senha":"senha12345","perfil":"admin"}' $B/api/usuarios)"
chk "agente se promove a admin" 403 "$(code -b $JA -X PUT -H "X-CSRF-Token: $TA" -H 'Content-Type: application/json' -d '{"perfil":"admin"}' $B/api/usuarios/$AID)"
chk "agente cria status" 403 "$(code -b $JA -X POST -H "X-CSRF-Token: $TA" -H 'Content-Type: application/json' -d '{"nome":"X"}' $B/api/status)"
curl -s -b $JA $B/api/auth/eu | grep -q '"perfil":"agente"' && ok "perfil do agente continua agente" || ruim "perfil do agente mudou"
chk "sessão do agente após logout" 401 "$(curl -s -b $JA -c $JA -o /dev/null -X POST -H "X-CSRF-Token: $TA" $B/api/auth/logout; code -b $JA $B/api/auth/eu)"

echo "== 8. Formulário público: campos extras, robô, upload malicioso"
php $EXTS -r '$i=imagecreatetruecolor(400,300);imagejpeg($i,$argv[1]);' "$S/ok.jpg"
printf "<?php echo 1; ?>" > "$S/shell.jpg"
{ cat "$S/ok.jpg"; printf '<?php system($_GET["c"]); ?>'; } > "$S/poliglota.jpg"
printf '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>' > "$S/x.svg"
DT=$(date -d '-1 hour' '+%Y-%m-%dT%H:%M')
pub(){ curl -s -o "$S/r" -w '%{http_code}' -F tipo=avistamento -F latitude=-26.177 -F longitude=-50.39 -F data_hora_ocorrencia=$DT -F porte=medio -F agressivo=0 -F condicao=saudavel -F em_grupo=0 -F preenchido_em_ms=5000 "$@" $B/api/publico/registros; }
chk "PHP disfarçado de .jpg" 422 "$(pub -F "fotos[]=@$S/shell.jpg;type=image/jpeg")"
chk "SVG com script" 422 "$(pub -F "fotos[]=@$S/x.svg;type=image/jpeg")"
c=$(pub -F "fotos[]=@$S/poliglota.jpg;type=image/jpeg" -F "referencia==HYPERLINK(\"http://mal.exemplo\",\"clique\")" -F status_id=2 -F origem=interno -F validado_em=2020-01-01); echo "        JPEG com PHP colado no fim: $c"
grep -rl "system(" "$S/fotos" >/dev/null 2>&1 && ruim "código PHP sobreviveu dentro da foto gravada" || ok "foto regravada pelo GD: código PHP removido"
ls "$S/fotos" | grep -vqiE '\.jpe?g$' && ruim "arquivo com extensão inesperada gravado" || ok "só .jpg gravados: $(ls "$S/fotos" | tr '\n' ' ')"
chk "robô (enviou rápido demais) recebe protocolo falso" 201 "$(pub -F preenchido_em_ms=100 -F "fotos[]=@$S/ok.jpg;type=image/jpeg" ; )"
c=$(pub -F site=http://spam -F "fotos[]=@$S/ok.jpg;type=image/jpeg"); echo "        honeypot preenchido: $c (deve parecer sucesso mas não gravar)"
chk "coordenada fora de Canoinhas" 422 "$(curl -s -o /dev/null -w '%{http_code}' -F tipo=avistamento -F latitude=-23.5 -F longitude=-46.6 -F data_hora_ocorrencia=$DT -F porte=medio -F agressivo=0 -F condicao=saudavel -F em_grupo=0 -F preenchido_em_ms=5000 -F "fotos[]=@$S/ok.jpg;type=image/jpeg" $B/api/publico/registros)"
REG=$(curl -s -b $J "$B/api/registros?por_pagina=50")
echo "$REG" | grep -oE '"(status_nome|origem)":"[^"]+"' | sort | uniq -c | sed 's/^/        /'
echo "$REG" | grep -q '"origem":"interno"' && ruim "cidadão conseguiu marcar origem=interno" || ok "origem forçada continua 'publico'"

echo "== 9. Injeção de fórmula no CSV"
J2="$J"
T2=$(curl -s -b $J2 $B/api/auth/eu | grep -oE '"csrf_token":"[^"]+"' | cut -d'"' -f4)
for id in $(echo "$REG" | grep -oE '"id":[0-9]+,"protocolo"' | grep -oE '[0-9]+'); do curl -s -o /dev/null -b $J2 -X PATCH -H "X-CSRF-Token: $T2" -H 'Content-Type: application/json' -d '{"status_id":2}' $B/api/registros/$id/status; done
curl -s -b $J2 -X POST -H "X-CSRF-Token: $T2" -H 'Content-Type: application/json' -d '{"campos":["protocolo","referencia","latitude"],"formato":"csv"}' -o "$S/rel.csv" $B/api/relatorios
sed 's/^/        /' "$S/rel.csv" | head -5
grep -qE '(^|;)"?=HYPERLINK' "$S/rel.csv" && ruim "CSV contém fórmula executável (=HYPERLINK...)" || ok "fórmulas neutralizadas no CSV"

echo "== 10. Vazamento de erros"
chk "JSON malformado" 400 "$(code -b $J2 -X POST -H "X-CSRF-Token: $T2" -H 'Content-Type: application/json' -d '{quebrado' $B/api/matilhas)"
curl -s -b $J2 -X POST -H "X-CSRF-Token: $T2" -H 'Content-Type: application/json' -d '{quebrado' $B/api/matilhas | grep -qiE '\.php|stack|#0 ' && ruim "erro expõe caminho/pilha" || ok "erro sem caminho de arquivo"
chk "id não numérico" 404 "$(code -b $J2 "$B/api/registros/abc")"

echo "== log do servidor (avisos PHP):"
grep -iE 'deprecat|warning|notice|fatal' "$S/server.log" | head -5; echo "  (fim)"

echo
if [ "$FALHAS" -eq 0 ]; then echo "Resultado: todos os testes passaram."; exit 0; fi
echo "Resultado: $FALHAS teste(s) falharam."; exit 1
