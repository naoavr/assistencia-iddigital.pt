# IDDigital Suporte

Assistência remota pontual para Windows, com MeshCentral e um portal do técnico em PHP + SQLite, numa única VM Debian 12.

```
Cliente (Windows)                    VM suporte (Debian 12)
IDDigital Suporte.exe  ──443──►  nginx ─┬─► suporte.iddigital.pt → MeshCentral (127.0.0.1:4430)
                                        └─► tecnico.iddigital.pt → portal PHP-FPM + SQLite
                                                                    └─ meshctrl.js (Node) → MeshCentral
```

## Conteúdo

| Pasta | Destino na VM |
|---|---|
| `portal/` | `/var/www/tecnico/` (servido a partir da raiz, instalado e atualizado pelo `suporte-atualizar`) |
| `scripts/suporte-atualizar.sh` | `/usr/local/sbin/suporte-atualizar` |
| `servidor/meshcentral/config.json` | `/opt/meshcentral/meshcentral-data/config.json` |
| `servidor/systemd/meshcentral.service` | `/etc/systemd/system/` |
| `servidor/systemd/suporte-verificar.{service,timer}` | `/etc/systemd/system/` |
| `servidor/nginx/*.conf` | `/etc/nginx/sites-available/` + links em `sites-enabled/` |
| `servidor/php-fpm/suporte-portal.conf` | `/etc/php/8.2/fpm/pool.d/` |
| `pagina-publica/suporte/` | `iddigital.pt/suporte/` (alojamento atual, pelo ISPmanager) |

As credenciais ficam em `portal/inc/config.local.php`, que **não está no repositório** e nunca é substituído pelas atualizações.

---

## Instalação

Os comandos marcados com **⚠️ ALTERA** mudam o sistema. Os restantes são só de leitura.

### 0. DNS

Registos A (e AAAA, se tiveres IPv6) para o IP da VM:

- `suporte.iddigital.pt`
- `tecnico.iddigital.pt`

### 1. Ver o estado (só leitura)

```bash
cat /etc/debian_version
node -v 2>/dev/null || echo "sem node"
php -v 2>/dev/null | head -1 || echo "sem php"
ss -tlnp | grep -E ':80 |:443 |:4430 '
systemctl is-active meshcentral nginx php8.2-fpm 2>/dev/null
```

### 2. ⚠️ ALTERA: pacotes e repositório

```bash
apt update
apt install -y curl ca-certificates git rsync nginx certbot php8.2-fpm php8.2-sqlite3 php8.2-mbstring
# Node.js LTS (se ainda não estiver instalado)
curl -fsSL https://deb.nodesource.com/setup_lts.x | bash -
apt install -y nodejs

git clone https://github.com/naoavr/assistencia-iddigital.pt.git /opt/iddigital-suporte
cd /opt/iddigital-suporte
```

Os passos seguintes usam caminhos relativos a `/opt/iddigital-suporte`.

### 3. ⚠️ ALTERA: MeshCentral

```bash
useradd -r -m -d /opt/meshcentral -s /usr/sbin/nologin meshcentral
cd /opt/meshcentral
sudo -u meshcentral npm install meshcentral
sudo -u meshcentral mkdir -p meshcentral-data meshcentral-files meshcentral-backups meshcentral-recordings
cd /opt/iddigital-suporte

cp servidor/meshcentral/config.json /opt/meshcentral/meshcentral-data/config.json
cp servidor/systemd/meshcentral.service /etc/systemd/system/

chown -R meshcentral:meshcentral /opt/meshcentral
chmod 750 /opt/meshcentral
chmod 700 /opt/meshcentral/meshcentral-data
chmod -R g+rX /opt/meshcentral/node_modules
systemctl daemon-reload
```

Se o MeshCentral já estava instalado e a correr, para-o antes com `systemctl stop meshcentral`.

Ainda não arranques o serviço: primeiro o nginx e o certificado.

### 4. ⚠️ ALTERA: nginx e certificado

```bash
mkdir -p /var/www/letsencrypt
cp servidor/nginx/00-acme.conf /etc/nginx/sites-available/
ln -sf /etc/nginx/sites-available/00-acme.conf /etc/nginx/sites-enabled/
nginx -t && systemctl reload nginx

certbot certonly --webroot -w /var/www/letsencrypt \
  -d suporte.iddigital.pt -d tecnico.iddigital.pt \
  --email O_TEU_EMAIL --agree-tos --no-eff-email \
  --deploy-hook "systemctl reload nginx"
```

Com o certificado emitido:

```bash
cp servidor/nginx/suporte.iddigital.pt.conf servidor/nginx/tecnico.iddigital.pt.conf /etc/nginx/sites-available/
ln -sf /etc/nginx/sites-available/suporte.iddigital.pt.conf /etc/nginx/sites-enabled/
ln -sf /etc/nginx/sites-available/tecnico.iddigital.pt.conf /etc/nginx/sites-enabled/
nginx -t && systemctl reload nginx
```

### 5. ⚠️ ALTERA: arrancar o MeshCentral

```bash
systemctl enable --now meshcentral
```

Verificar (só leitura):

```bash
systemctl status meshcentral --no-pager
journalctl -u meshcentral -n 50 --no-pager
ss -tlnp | grep 4430     # deve mostrar 127.0.0.1:4430
```

Abre `https://suporte.iddigital.pt` e **cria logo a tua conta: a primeira conta criada fica como administrador.**

### 6. Configuração no MeshCentral (pela interface web)

1. **Grupo de dispositivos:** cria um grupo chamado exatamente `Assistência Pontual`, do tipo "gerir com agente de software".
2. **Consentimento**, nas definições do grupo: ativa o pedido de consentimento ao utilizador para ambiente de trabalho, terminal e ficheiros, e a barra de privacidade. É isto que faz o cliente ter de **aceitar** a ligação.
3. **Utilizador para o portal:** cria o utilizador `portal` com uma password forte e sem 2FA, e dá-lhe acesso ao grupo `Assistência Pontual` só com permissão de ver dispositivos.
4. **Executável para o cliente:** no grupo, em "Adicionar agente", escolhe Windows e depois **MeshCentral Assistant**. Descarrega-o e guarda-o como `iddigital-suporte.exe`.

### 7. ⚠️ ALTERA: portal do técnico

Utilizador e pool PHP-FPM:

```bash
useradd -r -M -d /var/www/tecnico -s /usr/sbin/nologin suporteportal
usermod -aG meshcentral suporteportal

touch /var/log/suporte-portal-php.log
chown suporteportal:suporteportal /var/log/suporte-portal-php.log

cp servidor/php-fpm/suporte-portal.conf /etc/php/8.2/fpm/pool.d/
php-fpm8.2 -t && systemctl reload php8.2-fpm
```

Atualizador e primeira instalação do portal:

```bash
install -m 755 scripts/suporte-atualizar.sh /usr/local/sbin/suporte-atualizar
suporte-atualizar --sim
```

Na primeira instalação é criado `/var/www/tecnico/inc/config.local.php` a partir do exemplo.

Gerar o hash da password do portal (só leitura):

```bash
php -r 'echo password_hash("A_TUA_PASSWORD", PASSWORD_DEFAULT), PHP_EOL;'
```

**⚠️ ALTERA:** edita `/var/www/tecnico/inc/config.local.php` e preenche:

- `ADMIN_PASS_HASH`: o hash gerado acima;
- `MESH_PASS`: a password do utilizador `portal` do MeshCentral.

Testar o meshctrl como o utilizador do portal (só leitura):

```bash
sudo -u suporteportal /usr/bin/node /opt/meshcentral/node_modules/meshcentral/meshctrl.js \
  listdevices --group "Assistência Pontual" --json \
  --url wss://suporte.iddigital.pt --loginuser portal --loginpass 'PASSWORD_DO_PORTAL'
```

Deve devolver JSON (`[]` se ainda não houver PCs).

### Imagens da página de entrada (opcional)

A página de entrada mostra a imagem de `assets/entrar/`, uma fotografia do Unsplash de uso livre (ver `assets/entrar/CREDITOS.txt`).

Para usar imagens tuas, põe-nas em `/var/www/tecnico/assets/entrar-local/` (jpg, png ou webp; cerca de 1600 px de largura). Se essa pasta tiver imagens, são usadas só essas; com mais do que uma, mudam a cada 8 segundos. As atualizações nunca mexem nesta pasta.

### 8. ⚠️ ALTERA: verificação diária de atualizações

```bash
cp servidor/systemd/suporte-verificar.service servidor/systemd/suporte-verificar.timer /etc/systemd/system/
systemctl daemon-reload
systemctl enable --now suporte-verificar.timer
```

### 9. Página pública

Pelo ISPmanager, envia `pagina-publica/suporte/index.html`, a pasta `pagina-publica/suporte/fontes/` e o `iddigital-suporte.exe` do passo 6 para a pasta `suporte/` do site iddigital.pt. Os clientes passam a ter o endereço `https://iddigital.pt/suporte/`.

### 10. Teste de ponta a ponta

1. Num PC Windows de teste, descarrega e abre `iddigital-suporte.exe`.
2. Em `https://tecnico.iddigital.pt` o PC aparece em **Ligados agora** (até 10 segundos).
3. Escolhe ou cria o cliente e carrega em **Ligar**. Abre-se um separador com o ambiente de trabalho remoto e no PC aparece o pedido de consentimento.
4. Escreve notas na sessão em curso, carrega em **Guardar notas** e depois em **Terminar**.
5. Confirma a sessão em **Histórico** e exporta o CSV.
6. Fecha o executável no PC: deixa de aparecer em **Ligados agora**.

---

## Atualizações

Só são instaladas **versões publicadas** (tags `vX.Y.Z`). Commits soltos no `main` nunca chegam ao servidor.

- **Todos os dias**, o timer `suporte-verificar` consulta o GitHub. Se houver versão nova, aparece um aviso no topo do portal. Este passo não altera o portal.
- **Para atualizar**, na VM:

```bash
suporte-atualizar --verificar   # só leitura: mostra a versão instalada e a última publicada
suporte-atualizar               # ⚠️ ALTERA: pede confirmação, faz cópia de segurança e atualiza
```

O que o `suporte-atualizar` faz:

1. Guarda uma cópia de segurança do portal atual, com a base de dados, em `/var/backups/iddigital-suporte/`. Mantém as últimas 10.
2. Copia a nova versão de `portal/` para `/var/www/tecnico/`. **Não toca** em `inc/config.local.php` nem em `dados/`.
3. Acerta as permissões e recarrega o PHP-FPM, para limpar o OPcache.
4. Atualiza-se a si próprio.
5. Se a nova versão alterar ficheiros em `servidor/` (nginx, systemd, MeshCentral), **avisa e mostra a diferença, mas não os aplica**. Essas alterações são feitas à mão.

As alterações à base de dados são aplicadas automaticamente pelo portal, através do `PRAGMA user_version`.

**Voltar a uma versão anterior:**

```bash
suporte-atualizar --versao v1.0.1     # ⚠️ ALTERA
```

Para repor também a base de dados, usa a cópia de segurança em `/var/backups/iddigital-suporte/`.

### Publicar uma versão nova

As releases são publicadas por uma ação do GitHub (`.github/workflows/release.yml`). Para lançar uma versão:

1. Muda a versão em `portal/inc/versao.php` (`VERSAO`).
2. Acrescenta ao `CHANGELOG.md` uma secção `## X.Y.Z — data`. As notas da release saem daí.
3. Faz push para o `main`.

A ação verifica o código (sintaxe PHP, `bash -n` + shellcheck do atualizador, JSON), cria a tag `vX.Y.Z` e publica a release com o ZIP `iddigital-suporte-vX.Y.Z.zip`. Se a tag já existir, não faz nada. Também se pode correr à mão em **Actions › Release › Run workflow**.

Só as versões com tag contam: commits no `main` sem mudança de versão não são instalados.

---

## A validar no piloto

Estes pontos dependem do comportamento do MeshCentral e ainda não foram testados com um MeshCentral real:

- Formato do `listdevices --json` (campos `_id`, `name`, `conn`, `users`, `osdesc`).
- O MeshCentral Assistant aparece no grupo como dispositivo ligado.
- O link `?gotonode=…&viewmode=11` abre diretamente o ambiente de trabalho remoto.
- A marca do Assistant (`assistantCustomization`): título e nome do ficheiro.

## Firewall

Para fora, só precisam de estar abertas as portas 22 (de preferência limitada aos teus IPs), 80 e 443. A 4430 só escuta em `127.0.0.1`.

## Por fazer

- Certificado de assinatura de código (Authenticode) para o `.exe`, para o SmartScreen não o bloquear.
- Cópias de segurança regulares de `/opt/meshcentral/meshcentral-data`, `/opt/meshcentral/meshcentral-recordings` e `/var/www/tecnico/dados`.
