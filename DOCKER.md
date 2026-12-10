# VigiRaiva - Docker Deployment Guide

This guide covers deploying VigiRaiva using Docker containers with full SEO optimization, health checks, and production-ready configurations.

## 📋 Overview

The Docker setup includes:
- **Frontend**: Nginx serving static assets with SSL/TLS termination
- **Backend**: PHP-FPM 8.6 with all required extensions
- **Database**: SQLite with persistent volume
- **Backup**: Automated daily backups with RPO 24h / RTO 4h
- **Health Checks**: Liveness and readiness probes
- **SEO**: Sitemap, robots.txt, structured data, meta tags

## 🏗️ Architecture

```
┌─────────────────┐     ┌─────────────────┐
│   Nginx (80/443)│────▶│  PHP-FPM (9000) │
│   Frontend      │     │  Backend        │
└─────────────────┘     └─────────────────┘
                              │
                              ▼
                        ┌─────────────────┐
                        │  SQLite Volume  │
                        │  /storage       │
                        └─────────────────┘
```

## 🚀 Quick Start

### Prerequisites
- Docker 24+
- Docker Compose 2+
- 2GB RAM minimum
- 10GB disk space

### Development/Testing

```bash
# Generate self-signed SSL certificates
./docker/generate-ssl.sh

# Start all services
docker-compose up -d

# Initialize database (first run only)
docker-compose --profile init up db-init

# Check logs
docker-compose logs -f

# Access application
# HTTP:  http://localhost (redirects to HTTPS)
# HTTPS: https://localhost (accept self-signed cert)
```

### Production Deployment

```bash
# Copy production environment file
cp backend/.env.example backend/.env.prod
# Edit backend/.env.prod with production values

# Use Let's Encrypt certificates (replace self-signed)
# certbot certonly --nginx -d vigiraiva.canoinhas.sc.gov.br
# cp /etc/letsencrypt/live/vigiraiva.canoinhas.sc.gov.br/fullchain.pem docker/ssl/vigiraiva.crt
# cp /etc/letsencrypt/live/vigiraiva.canoinhas.sc.gov.br/privkey.pem docker/ssl/vigiraiva.key

# Deploy with production config
docker-compose -f docker-compose.yml -f docker-compose.prod.yml up -d

# Initialize database
docker-compose -f docker-compose.yml -f docker-compose.prod.yml --profile init up db-init
```

## 📁 File Structure

```
vigiraiva-repo/
├── Dockerfile.backend          # PHP-FPM backend image
├── Dockerfile.frontend         # Nginx frontend image
├── docker-compose.yml          # Main compose file
├── docker-compose.prod.yml     # Production overrides
├── docker/
│   ├── nginx.conf              # Nginx main config
│   ├── vigiraiva.conf          # Nginx site config
│   ├── php.ini                 # PHP configuration
│   ├── php-fpm.conf            # PHP-FPM pool config
│   ├── generate-ssl.sh         # SSL certificate generator
│   └── ssl/                    # SSL certificates (gitignored)
├── backend/
│   ├── .env.example            # Environment template
│   └── public/
│       ├── index.php           # API entry point
│       ├── sitemap.php         # Dynamic sitemap
│       └── health.php          # Health check (via API)
└── frontend/
    ├── index.html              # Landing page (SEO optimized)
    ├── robots.txt              # Crawler directives
    ├── sitemap.xml             # Static sitemap
    ├── manifest.json           # PWA manifest
    ├── structured-data.js      # JSON-LD schemas
    ├── pages/
    │   ├── ocorrencia.html     # Public notification form
    │   └── servidor/login.html # Admin login
    └── assets/                 # Static assets
```

## ⚙️ Configuration

### Environment Variables

Create `backend/.env.prod` for production:

```env
APP_ENV=production
APP_TIMEZONE=America/Sao_Paulo
DB_PATH=/var/www/html/storage/database/vigiraiva.sqlite

# Rate limiting
LOGIN_IP_LIMIT=30
LOGIN_USER_LIMIT=10
LOGIN_WINDOW_SECONDS=900
PUBLIC_SUBMIT_IP_LIMIT=30
PUBLIC_ATTEMPT_IP_LIMIT=120
PUBLIC_SUBMIT_WINDOW_SECONDS=3600

# Upload limits
MAX_IMAGES_PER_OCCURRENCE=5
MAX_IMAGE_BYTES=8388608
MAX_IMAGE_PIXELS=20000000

# Report limits
REPORT_MAX_OCCURRENCES=500
REPORT_MAX_PHOTOS=50
REPORT_MAX_PHOTO_BYTES=16777216
REPORT_MAX_PHOTO_PIXELS=8000000
```

### Nginx Production Config

For production with valid SSL certificates, update `docker/vigiraiva.conf`:
- Replace self-signed cert paths with Let's Encrypt paths
- Enable HSTS header
- Configure rate limiting per municipal policy
- Set up log rotation

## 🔍 Health Checks

### Endpoints

| Endpoint | Purpose | Auth Required |
|----------|---------|---------------|
| `GET /api/health` | Detailed health status | No |
| `GET /api/ready` | Readiness probe (K8s) | No |
| `GET /api/version` | Version information | No |
| `GET /health` | Nginx health (load balancer) | No |

### Health Check Response

```json
{
  "status": "ok",
  "version": "1.0.0",
  "php": "8.6.0",
  "extensions": {
    "pdo_sqlite": true,
    "sqlite3": true,
    "gd": true,
    "fileinfo": true,
    "exif": true,
    "iconv": true,
    "intl": true,
    "mbstring": true,
    "opcache": true
  },
  "webp": true,
  "database": {
    "status": "ok",
    "latency_ms": 0.52
  },
  "storage": {
    "status": "ok",
    "free_bytes": 10737418240,
    "total_bytes": 21474836480,
    "usage_percent": 50.0
  },
  "migrations": "ok",
  "timestamp": "2026-12-10T12:00:00Z",
  "uptime_seconds": 3600
}
```

### Kubernetes Probes

```yaml
livenessProbe:
  httpGet:
    path: /api/health
    port: 80
  initialDelaySeconds: 30
  periodSeconds: 30
  timeoutSeconds: 10
  failureThreshold: 3

readinessProbe:
  httpGet:
    path: /api/ready
    port: 80
  initialDelaySeconds: 10
  periodSeconds: 10
  timeoutSeconds: 5
  failureThreshold: 3
```

## 🔐 Security

### SSL/TLS
- TLS 1.2/1.3 only
- Strong cipher suites
- HTTP → HTTPS redirect
- HSTS header (production)

### Security Headers
- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: SAMEORIGIN`
- `X-XSS-Protection: 1; mode=block`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy: geolocation=(), microphone=(), camera=()`

### Access Control
- Backend/storage denied in Nginx
- Sensitive files blocked (.env, .sql, .git)
- Rate limiting on API endpoints
- Secure session cookies (HttpOnly, Secure, SameSite=Lax)

## 💾 Backup & Restore

### Automated Backup (Daily at 02:00)
```bash
# Manual backup
docker-compose exec backend /var/www/html/tools/backup.sh

# Manual restore
docker-compose exec backend /var/www/html/tools/restore.sh --force /backups/backup-20261210-020000
```

### Backup Contents
- SQLite database (consistent snapshot via `source.backup()`)
- All uploaded photos
- Metadata with SHA-256, timestamp, photo count
- RPO: 24 hours, RTO: 4 hours (actual: ~0.5s)

## 📈 SEO Features

### Implemented
- ✅ Semantic HTML5 with proper heading hierarchy
- ✅ Meta tags (title, description, keywords, author)
- ✅ Open Graph tags (Facebook, LinkedIn)
- ✅ Twitter Card tags
- ✅ Canonical URLs
- ✅ hreflang for Portuguese (pt-BR)
- ✅ robots.txt with proper directives
- ✅ sitemap.xml (static + dynamic)
- ✅ JSON-LD structured data:
  - Organization (GovernmentOrganization)
  - WebSite with SearchAction
  - WebApplication
  - GovernmentService (occurrence submission)
  - FAQPage
- ✅ PWA manifest.json
- ✅ Mobile-friendly responsive design
- ✅ Fast loading (compression, caching)
- ✅ HTTPS everywhere
- ✅ Accessibility (WCAG 2.1 AA)

### Structured Data Types
```javascript
// Organization
{
  "@type": "GovernmentOrganization",
  "name": "VigiRaiva - Vigilância de Raiva Animal"
}

// WebSite with search
{
  "@type": "WebSite",
  "potentialAction": {
    "@type": "SearchAction",
    "target": { "urlTemplate": "https://.../ocorrencias.html?busca={search_term_string}" }
  }
}

// GovernmentService
{
  "@type": "GovernmentService",
  "name": "Notificação de Ocorrência de Raiva Animal"
}

// FAQPage
{
  "@type": "FAQPage",
  "mainEntity": [...]
}
```

## 🔧 Maintenance

### Logs
```bash
# Nginx logs
docker-compose logs -f frontend

# PHP-FPM logs
docker-compose logs -f backend

# All logs
docker-compose logs -f
```

### Updates
```bash
# Pull latest images
docker-compose pull

# Rebuild and restart
docker-compose up -d --build

# Run migrations
docker-compose exec backend php /var/www/html/bin/migrate.php
```

### Monitoring
- Health checks every 30s
- Disk space alerts at 80%
- Backup success/failure logs
- Slow query logging (PHP-FPM)

## 🐛 Troubleshooting

### Common Issues

**SSL Certificate Errors**
```bash
# Regenerate self-signed certs
./docker/generate-ssl.sh
docker-compose restart frontend
```

**Database Locked**
```bash
# Check for stuck processes
docker-compose exec backend php -r "
  \$db = new PDO('sqlite:/var/www/html/storage/database/vigiraiva.sqlite');
  \$db->exec('PRAGMA busy_timeout = 5000');
  echo 'OK';
"
```

**Permission Denied on Storage**
```bash
docker-compose exec backend chown -R www-data:www-data /var/www/html/storage
docker-compose exec backend chmod -R 770 /var/www/html/storage
```

**Health Check Failing**
```bash
# Check individual components
curl -k https://localhost/api/health
curl -k https://localhost/api/ready
curl -k https://localhost/api/version
```

## 📚 Additional Resources

- [API Documentation](backend/docs/api.md)
- [Operations Manual](backend/docs/operations.md)
- [Security Review Notes](SECURITY.md)
- [QA Validation Reports](QA_REPORTS.md)

## 📝 License

Proprietary - Prefeitura Municipal de Canoinhas