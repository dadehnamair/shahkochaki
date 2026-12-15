#!/bin/sh
set -e

# پیکربندی msmtp برای mail() از روی متغیرهای محیطی
cat > /etc/msmtprc <<CONF
defaults
auth           ${SMTP_AUTH:-on}
tls            ${SMTP_TLS:-on}
tls_trust_file /etc/ssl/certs/ca-certificates.crt
logfile        /dev/stderr

account default
host           ${SMTP_HOST:-localhost}
port           ${SMTP_PORT:-587}
from           ${MAIL_FROM:-no-reply@localhost}
user           ${SMTP_USER:-}
password       ${SMTP_PASSWORD:-}
CONF
chmod 644 /etc/msmtprc
chown www-data:www-data /etc/msmtprc

exec docker-php-entrypoint "$@"
