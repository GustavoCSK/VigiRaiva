#!/bin/bash
# Generate self-signed SSL certificates for VigiRaiva development/testing
# For production, replace with valid certificates from Let's Encrypt or your CA

set -euo pipefail

SSL_DIR="$(dirname "$0")/ssl"
mkdir -p "$SSL_DIR"

# Certificate subject
SUBJECT="/C=BR/ST=Santa Catarina/L=Canoinhas/O=VigiRaiva/OU=IT/CN=localhost"

# Generate private key
echo "Generating private key..."
openssl genrsa -out "$SSL_DIR/vigiraiva.key" 2048

# Generate certificate signing request
echo "Generating CSR..."
openssl req -new -key "$SSL_DIR/vigiraiva.key" -out "$SSL_DIR/vigiraiva.csr" -subj "$SUBJECT"

# Generate self-signed certificate (valid for 365 days)
echo "Generating self-signed certificate..."
openssl x509 -req -in "$SSL_DIR/vigiraiva.csr" -signkey "$SSL_DIR/vigiraiva.key" \
    -out "$SSL_DIR/vigiraiva.crt" -days 365 -sha256 \
    -extfile <(cat <<EOF
[req]
distinguished_name = req_distinguished_name
req_extensions = v3_req
[req_distinguished_name]
[v3_req]
subjectAltName = @alt_names
keyUsage = digitalSignature, keyEncipherment
extendedKeyUsage = serverAuth
[alt_names]
DNS.1 = localhost
DNS.2 = *.localhost
IP.1 = 127.0.0.1
IP.2 = ::1
EOF
)

# Set permissions
chmod 600 "$SSL_DIR/vigiraiva.key"
chmod 644 "$SSL_DIR/vigiraiva.crt"

echo "SSL certificates generated in $SSL_DIR:"
ls -la "$SSL_DIR"

echo ""
echo "For production, replace with valid certificates:"
echo "  - vigiraiva.crt: Full certificate chain"
echo "  - vigiraiva.key: Private key (keep secure!)"
echo ""
echo "To use Let's Encrypt with certbot:"
echo "  certbot certonly --nginx -d yourdomain.com"
echo "  Then copy /etc/letsencrypt/live/yourdomain.com/fullchain.pem to vigiraiva.crt"
echo "  And /etc/letsencrypt/live/yourdomain.com/privkey.pem to vigiraiva.key"