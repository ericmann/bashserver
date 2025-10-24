#!/bin/bash
#
# Generate self-signed SSL certificates for HTTPS testing
#

if [ -f cert.pem ] && [ -f key.pem ]; then
    echo "Certificates already exist. Remove cert.pem and key.pem to regenerate."
    exit 0
fi

echo "Generating self-signed SSL certificate..."

openssl req -x509 -newkey rsa:4096 \
    -keyout key.pem \
    -out cert.pem \
    -days 365 \
    -nodes \
    -subj "/C=US/ST=State/L=City/O=BashServer/CN=localhost"

chmod 600 key.pem
chmod 644 cert.pem

echo "✓ Certificate generated successfully"
echo "  - cert.pem (certificate)"
echo "  - key.pem (private key)"
