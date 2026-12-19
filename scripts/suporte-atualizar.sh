#!/usr/bin/env bash
#
# IDDigital Suporte — instalador/atualizador do portal a partir do GitHub
#
# Uso:
#   suporte-atualizar --verificar   Só consulta o GitHub e regista a última versão (não altera o portal)
#   suporte-atualizar               Instala/atualiza para a última versão publicada (pede confirmação)
#   suporte-atualizar --sim         Igual, sem pedir confirmação
#   suporte-atualizar --versao vX.Y.Z   Instala uma versão específica (também serve para voltar atrás)
#
# Só são instaladas versões publicadas como tag vX.Y.Z — commits soltos no main nunca chegam ao servidor.
# Nunca são tocados: inc/config.local.php, a pasta dados/ (base de dados e sessões) e assets/entrar-local/ (imagens próprias da página de entrada).
#
set -euo pipefail

REPO_URL="https://github.com/naoavr/assistencia-iddigital.pt.git"
REPO_DIR="/opt/iddigital-suporte"
DESTINO="/var/www/tecnico"
DONO="suporteportal"
GRUPO="www-data"
BACKUPS="/var/backups/iddigital-suporte"
PHP_FPM="php8.2-fpm"

modo="atualizar"
confirmar=1
versao_pedida=""

while [[ $# -gt 0 ]]; do
    case "$1" in
        --verificar) modo="verificar" ;;
        --sim)       confirmar=0 ;;
        --versao)    shift; versao_pedida="${1:-}" ;;
        -h|--help)   sed -n '2,14p' "$0"; exit 0 ;;
        *) echo "Opção desconhecida: $1" >&2; exit 2 ;;
    esac
    shift
done

erro() { echo "ERRO: $*" >&2; exit 1; }
info() { echo "==> $*"; }

[[ $EUID -eq 0 ]] || erro "corre como root."
for c in git rsync tar; do
    command -v "$c" >/dev/null || erro "falta o comando '$c' (apt install -y $c)."
done

# ---------------------------------------------------------------- repositório
if [[ ! -d "$REPO_DIR/.git" ]]; then
    info "A clonar $REPO_URL para $REPO_DIR"
    git clone --quiet "$REPO_URL" "$REPO_DIR"
fi
git -C "$REPO_DIR" fetch --quiet --tags --prune --prune-tags origin

ultima="$(git -C "$REPO_DIR" tag -l 'v[0-9]*' --sort=-v:refname | head -n1)"
[[ -n "$ultima" ]] || erro "não há versões publicadas (tags vX.Y.Z) no repositório."

alvo="${versao_pedida:-$ultima}"
git -C "$REPO_DIR" rev-parse -q --verify "refs/tags/$alvo" >/dev/null || erro "a versão $alvo não existe."

atual="0"
if [[ -f "$DESTINO/inc/versao.php" ]]; then
    atual="$(sed -n "s/.*VERSAO = '\([^']*\)'.*/\1/p" "$DESTINO/inc/versao.php" | head -n1)"
    atual="${atual:-0}"
fi

echo "Versão instalada: ${atual}"
echo "Última publicada: ${ultima#v}"

# ---------------------------------------------------------------- só verificar
if [[ "$modo" == "verificar" ]]; then
    if [[ -d "$DESTINO/dados" ]]; then
        printf '%s\n' "${ultima#v}" > "$DESTINO/dados/versao-remota.txt"
        chown "$DONO:$DONO" "$DESTINO/dados/versao-remota.txt" 2>/dev/null || true
        chmod 600 "$DESTINO/dados/versao-remota.txt"
    fi
    exit 0
fi

# ---------------------------------------------------------------- atualizar
if [[ -z "$versao_pedida" && "${alvo#v}" == "$atual" ]]; then
    info "Já estás na última versão."
    exit 0
fi

id "$DONO" >/dev/null 2>&1 || erro "o utilizador $DONO não existe (ver README, secção do portal)."

echo
echo "Vai instalar ${alvo} em ${DESTINO}."
if [[ "$atual" != "0" ]] && git -C "$REPO_DIR" rev-parse -q --verify "refs/tags/v$atual" >/dev/null; then
    alteracoes_servidor="$(git -C "$REPO_DIR" diff --stat "v$atual" "$alvo" -- servidor/ || true)"
    if [[ -n "$alteracoes_servidor" ]]; then
        echo
        echo "ATENÇÃO: esta versão traz alterações à configuração do servidor (nginx/systemd/MeshCentral)."
        echo "Essas NÃO são aplicadas automaticamente — revê-as e aplica à mão:"
        echo "$alteracoes_servidor"
        echo "Ver: git -C $REPO_DIR diff v$atual $alvo -- servidor/"
    fi
fi

if [[ $confirmar -eq 1 ]]; then
    read -r -p "Continuar? [s/N] " resp
    [[ "$resp" =~ ^[sS]$ ]] || { echo "Cancelado."; exit 0; }
fi

# Cópia de segurança do portal atual (inclui dados/ e config.local.php)
if [[ -d "$DESTINO" ]]; then
    mkdir -p "$BACKUPS"
    chmod 700 "$BACKUPS"
    copia="$BACKUPS/tecnico-v${atual}-$(date +%Y%m%d-%H%M%S).tar.gz"
    info "Cópia de segurança: $copia"
    tar -czf "$copia" -C "$(dirname "$DESTINO")" "$(basename "$DESTINO")"
    # manter só as 10 cópias mais recentes
    ls -1t "$BACKUPS"/tecnico-*.tar.gz 2>/dev/null | tail -n +11 | xargs -r rm -f
fi

info "A preparar $alvo"
git -C "$REPO_DIR" -c advice.detachedHead=false checkout --quiet --force "$alvo"

info "A copiar ficheiros para $DESTINO"
mkdir -p "$DESTINO"
rsync -a --checksum --delete \
    --exclude '/dados/' \
    --exclude '/inc/config.local.php' \
    --exclude '/assets/entrar-local/' \
    "$REPO_DIR/portal/" "$DESTINO/"

mkdir -p "$DESTINO/dados"

primeira_instalacao=0
if [[ ! -f "$DESTINO/inc/config.local.php" ]]; then
    cp "$DESTINO/inc/config.local.exemplo.php" "$DESTINO/inc/config.local.php"
    primeira_instalacao=1
fi

info "A acertar permissões"
chown -R "$DONO:$GRUPO" "$DESTINO"
find "$DESTINO" -type d -exec chmod 750 {} +
find "$DESTINO" -type f -exec chmod 640 {} +
chown -R "$DONO:$DONO" "$DESTINO/dados"
chmod 700 "$DESTINO/dados"
chown "$DONO:$DONO" "$DESTINO/inc/config.local.php"
chmod 600 "$DESTINO/inc/config.local.php"

# Registar a versão remota (limpa o aviso de atualização no portal)
printf '%s\n' "${ultima#v}" > "$DESTINO/dados/versao-remota.txt"
chown "$DONO:$DONO" "$DESTINO/dados/versao-remota.txt"
chmod 600 "$DESTINO/dados/versao-remota.txt"

# Limpar a cache OPcache
if systemctl is-active --quiet "$PHP_FPM" 2>/dev/null; then
    systemctl reload "$PHP_FPM"
fi

# Atualizar o próprio atualizador (troca atómica: não afeta esta execução)
if [[ -f "$REPO_DIR/scripts/suporte-atualizar.sh" ]]; then
    tmp="$(mktemp /usr/local/sbin/.suporte-atualizar.XXXXXX)"
    cp "$REPO_DIR/scripts/suporte-atualizar.sh" "$tmp"
    chmod 755 "$tmp"
    mv -f "$tmp" /usr/local/sbin/suporte-atualizar
fi

info "Instalado: ${alvo}"
if [[ $primeira_instalacao -eq 1 ]]; then
    echo
    echo "PRIMEIRA INSTALAÇÃO: edita $DESTINO/inc/config.local.php"
    echo "(ADMIN_PASS_HASH e MESH_PASS) antes de entrar no portal."
fi
