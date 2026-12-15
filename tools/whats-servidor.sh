#!/usr/bin/env bash
# Servidor do WhatsApp do Play Space (Evolution API v2), numa VPS Ubuntu 24.04 nova.
#
# Na VPS, como root, cole:
#   curl -fsSL https://raw.githubusercontent.com/playsp223/playspace/main/tools/whats-servidor.sh -o whats.sh && bash whats.sh
#
# Instala o Docker e sobe 4 programas: a Evolution API (fala com o WhatsApp), o Postgres (guarda as
# conversas, para o histórico), o Redis (memória rápida) e o Caddy (o cadeado HTTPS do endereço).
# A chave (apikey) é criada aqui mesmo, na VPS, e só aparece na tela no fim: ela não fica no GitHub.
# Pode rodar de novo quando quiser: mantém a mesma chave e as conversas, e só atualiza o que mudou.
#
# Antes (ou logo depois), na HostGator: Editor de Zona → + Registro A → Nome "whats" → IP desta VPS.

set -euo pipefail

DOMINIO="${DOMINIO:-whats.playspace2.com.br}"
EVO_IMAGEM="${EVO_IMAGEM:-evoapicloud/evolution-api:v2.3.8}"
PASTA="${PASTA:-/opt/playspace-whats}"

ok()  { printf '\n\033[1;32m✔ %s\033[0m\n' "$*"; }
msg() { printf '\n\033[1;34m→ %s\033[0m\n' "$*"; }
erro() { printf '\n\033[1;31m✖ %s\033[0m\n' "$*" >&2; exit 1; }

[ "$(id -u)" = 0 ] || erro "Rode como root (entre como root no terminal da VPS)."
export DEBIAN_FRONTEND=noninteractive

msg "1/5 Preparando a máquina"
if [ -z "${SEM_SWAP:-}" ] && ! swapon --show 2>/dev/null | grep -q .; then
  fallocate -l 2G /swapfile 2>/dev/null || dd if=/dev/zero of=/swapfile bs=1M count=2048 status=none
  chmod 600 /swapfile && mkswap /swapfile >/dev/null && swapon /swapfile
  grep -q '^/swapfile ' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi
command -v curl >/dev/null && command -v openssl >/dev/null || { apt-get update -qq && apt-get install -y -qq curl openssl >/dev/null; }

msg "2/5 Instalando o Docker"
if ! command -v docker >/dev/null || ! docker compose version >/dev/null 2>&1; then
  curl -fsSL https://get.docker.com | sh >/dev/null
fi
systemctl enable --now docker >/dev/null 2>&1 || true
docker info >/dev/null 2>&1 || erro "O Docker não abriu. Me mande uma foto desta tela."
if command -v ufw >/dev/null && ufw status 2>/dev/null | grep -q 'Status: active'; then ufw allow 80/tcp >/dev/null; ufw allow 443/tcp >/dev/null; fi

msg "3/5 Criando a chave e as configurações"
mkdir -p "$PASTA" && chmod 700 "$PASTA" && cd "$PASTA"
if [ -f segredos ]; then . ./segredos; fi
if [ -z "${CHAVE:-}" ]; then CHAVE="$(openssl rand -hex 12 | sed -E 's/(.{6})(.{6})(.{6})(.{6})/\1-\2-\3-\4/')"; fi
if [ -z "${PGSENHA:-}" ]; then PGSENHA="$(openssl rand -hex 20)"; fi
umask 077
printf 'CHAVE=%s\nPGSENHA=%s\n' "$CHAVE" "$PGSENHA" > segredos
printf 'Endereço do servidor: https://%s\nChave (apikey): %s\n' "$DOMINIO" "$CHAVE" > CHAVE.txt

cat > evolution.env <<EOF
SERVER_NAME=evolution
SERVER_TYPE=http
SERVER_PORT=8080
SERVER_URL=https://$DOMINIO
TELEMETRY_ENABLED=false
CORS_ORIGIN=*
CORS_METHODS=GET,POST,PUT,DELETE
CORS_CREDENTIALS=true
LOG_LEVEL=ERROR,WARN,INFO
LOG_COLOR=false
LOG_BAILEYS=error
DEL_INSTANCE=false
LANGUAGE=pt-BR
AUTHENTICATION_API_KEY=$CHAVE
AUTHENTICATION_EXPOSE_IN_FETCH_INSTANCES=true
DATABASE_PROVIDER=postgresql
DATABASE_CONNECTION_URI=postgresql://evolution:$PGSENHA@postgres:5432/evolution?schema=evolution_api
DATABASE_CONNECTION_CLIENT_NAME=playspace
DATABASE_SAVE_DATA_INSTANCE=true
DATABASE_SAVE_DATA_NEW_MESSAGE=true
DATABASE_SAVE_MESSAGE_UPDATE=true
DATABASE_SAVE_DATA_CONTACTS=true
DATABASE_SAVE_DATA_CHATS=true
DATABASE_SAVE_DATA_LABELS=true
DATABASE_SAVE_DATA_HISTORIC=true
DATABASE_SAVE_IS_ON_WHATSAPP=true
DATABASE_SAVE_IS_ON_WHATSAPP_DAYS=7
DATABASE_DELETE_MESSAGE=true
CACHE_REDIS_ENABLED=true
CACHE_REDIS_URI=redis://redis:6379/6
CACHE_REDIS_TTL=604800
CACHE_REDIS_PREFIX_KEY=evolution
CACHE_REDIS_SAVE_INSTANCES=false
CACHE_LOCAL_ENABLED=false
RABBITMQ_ENABLED=false
SQS_ENABLED=false
WEBSOCKET_ENABLED=false
PUSHER_ENABLED=false
KAFKA_ENABLED=false
S3_ENABLED=false
WEBHOOK_GLOBAL_ENABLED=false
TYPEBOT_ENABLED=false
CHATWOOT_ENABLED=false
OPENAI_ENABLED=false
DIFY_ENABLED=false
CONFIG_SESSION_PHONE_CLIENT=Play Space
CONFIG_SESSION_PHONE_NAME=Chrome
QRCODE_LIMIT=30
QRCODE_COLOR='#000000'
EOF

cat > Caddyfile <<EOF
$DOMINIO {
	encode gzip
	reverse_proxy evolution:8080
}
EOF

cat > docker-compose.yml <<EOF
name: playspace-whats
services:
  evolution:
    image: $EVO_IMAGEM
    restart: always
    env_file: evolution.env
    ports:
      - "127.0.0.1:8080:8080"
    volumes:
      - evolution_instances:/evolution/instances
    depends_on:
      postgres:
        condition: service_healthy
      redis:
        condition: service_started
  postgres:
    image: postgres:15
    restart: always
    environment:
      POSTGRES_DB: evolution
      POSTGRES_USER: evolution
      POSTGRES_PASSWORD: $PGSENHA
    volumes:
      - postgres_data:/var/lib/postgresql/data
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U evolution -d evolution"]
      interval: 5s
      timeout: 5s
      retries: 30
  redis:
    image: redis:7
    restart: always
    command: redis-server --appendonly yes
    volumes:
      - redis_data:/data
  caddy:
    image: caddy:2
    restart: always
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./Caddyfile:/etc/caddy/Caddyfile:ro
      - caddy_data:/data
      - caddy_config:/config
    depends_on:
      - evolution
volumes:
  evolution_instances:
  postgres_data:
  redis_data:
  caddy_data:
  caddy_config:
EOF

msg "4/5 Baixando e ligando (pode levar uns 3 minutos)"
docker compose pull -q
docker compose up -d --remove-orphans

printf 'Esperando o servidor do WhatsApp responder'
pronto=""
for _ in $(seq 1 90); do
  if curl -fs -m 3 http://127.0.0.1:8080/ >/dev/null 2>&1; then pronto=1; break; fi
  printf '.'; sleep 2
done
echo
[ -n "$pronto" ] || { docker compose logs --tail 40 evolution; erro "O servidor do WhatsApp não respondeu. Me mande uma foto desta tela."; }
curl -fs -m 5 -H "apikey: $CHAVE" http://127.0.0.1:8080/instance/fetchInstances >/dev/null || erro "O servidor abriu, mas não aceitou a chave. Me mande uma foto desta tela."
ok "Servidor do WhatsApp ligado"

msg "5/5 Conferindo o endereço $DOMINIO"
MEU_IP="$(curl -4fs -m 5 https://api.ipify.org 2>/dev/null || hostname -I | awk '{print $1}')"
DNS_IP="$(getent ahostsv4 "$DOMINIO" 2>/dev/null | awk 'NR==1{print $1}')"
https_ok=""
if [ -n "$DNS_IP" ] && [ "$DNS_IP" = "$MEU_IP" ]; then
  printf 'Pedindo o cadeado HTTPS'
  for _ in $(seq 1 45); do
    if curl -fs -m 5 "https://$DOMINIO/" >/dev/null 2>&1; then https_ok=1; break; fi
    printf '.'; sleep 4
  done
  echo
fi

echo
echo "=================================================================="
if [ -n "$https_ok" ]; then
  echo "  PRONTO! Tudo funcionando."
else
  echo "  O servidor está ligado, mas o endereço ainda não abre com cadeado."
  if [ -z "$DNS_IP" ]; then
    echo "  O $DOMINIO ainda não existe na internet."
    echo "  Crie na HostGator: Editor de Zona → + Registro A → Nome: whats → IP: $MEU_IP"
  elif [ "$DNS_IP" != "$MEU_IP" ]; then
    echo "  O $DOMINIO aponta para $DNS_IP, mas este servidor é $MEU_IP."
    echo "  Corrija na HostGator: Editor de Zona → registro A \"whats\" → $MEU_IP"
  else
    echo "  O cadeado ainda está sendo emitido. Espere uns minutos."
  fi
  echo "  O cadeado sai sozinho depois, sem rodar nada de novo."
fi
echo
echo "  No Play Space: Insta → Contas → WhatsApp, preencha:"
echo
echo "    Endereço do servidor:  https://$DOMINIO"
echo "    Chave (apikey):        $CHAVE"
echo
echo "  e toque em \"Salvar e conferir\"."
echo "  Para ver de novo:  cat $PASTA/CHAVE.txt"
echo "=================================================================="
