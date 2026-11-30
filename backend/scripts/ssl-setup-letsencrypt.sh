#!/bin/bash
#
# Let's Encrypt SSL setup for app.itap.qa + in.itap.qa
# Run with: sudo bash ssl-setup-letsencrypt.sh
#
# Optional: Set email for Let's Encrypt notifications
#   export ADMIN_EMAIL=you@example.com
#   sudo -E bash ssl-setup-letsencrypt.sh
#

set -e

DOMAINS="app.itap.qa in.itap.qa"
WEBROOT="/home/itap-backend/htdocs/app.itap.qa/public"
NGINX_CONF="/etc/nginx/sites-enabled/app.itap.qa.conf"
LETSENCRYPT_LIVE="/etc/letsencrypt/live/app.itap.qa"
SSL_DIR="/etc/nginx/ssl-certificates"

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

log_info()  { echo -e "${GREEN}[INFO]${NC} $1"; }
log_warn()  { echo -e "${YELLOW}[WARN]${NC} $1"; }
log_error() { echo -e "${RED}[ERROR]${NC} $1"; }

# Check root
if [[ $EUID -ne 0 ]]; then
   log_error "This script must be run as root (use sudo)"
   exit 1
fi

# Check webroot exists
if [[ ! -d "$WEBROOT" ]]; then
   log_error "Webroot not found: $WEBROOT"
   exit 1
fi

# Ensure acme-challenge directory exists
mkdir -p "$WEBROOT/.well-known/acme-challenge"
chmod 755 "$WEBROOT/.well-known/acme-challenge"

log_info "Obtaining Let's Encrypt certificate for: $DOMAINS"
# Set ADMIN_EMAIL before running, or certbot will prompt: export ADMIN_EMAIL=you@example.com
EMAIL="${ADMIN_EMAIL:-admin@itap.qa}"
certbot certonly --webroot \
  -w "$WEBROOT" \
  -d app.itap.qa \
  -d in.itap.qa \
  --non-interactive \
  --agree-tos \
  --email "$EMAIL" \
  --expand

if [[ ! -f "$LETSENCRYPT_LIVE/fullchain.pem" ]]; then
   log_error "Certificate not found at $LETSENCRYPT_LIVE"
   exit 1
fi

log_info "Updating Nginx to use Let's Encrypt certificate..."

# Create symlinks so nginx uses Let's Encrypt certs (auto-updates on renew)
mkdir -p "$SSL_DIR"
ln -sf "$LETSENCRYPT_LIVE/fullchain.pem" "$SSL_DIR/app.itap.qa.crt"
ln -sf "$LETSENCRYPT_LIVE/privkey.pem" "$SSL_DIR/app.itap.qa.key"

# Update nginx config if it still points to old paths (symlinks work either way)
log_info "Testing Nginx configuration..."
nginx -t

log_info "Reloading Nginx..."
systemctl reload nginx

log_info "SSL certificate installed successfully!"
log_info "Domains covered: $DOMAINS"

# Setup auto-renewal hook
HOOK_DIR="/etc/letsencrypt/renewal-hooks/deploy"
mkdir -p "$HOOK_DIR"
cat > "$HOOK_DIR/reload-nginx.sh" << 'HOOK'
#!/bin/bash
# Auto-reload nginx after cert renewal
systemctl reload nginx
HOOK
chmod +x "$HOOK_DIR/reload-nginx.sh"
log_info "Auto-renewal hook installed at $HOOK_DIR/reload-nginx.sh"

# Ensure certbot renewal timer is active
systemctl enable certbot.timer 2>/dev/null || true
systemctl start certbot.timer 2>/dev/null || true

log_info "Certbot will auto-renew. Test renewal with: sudo certbot renew --dry-run"
