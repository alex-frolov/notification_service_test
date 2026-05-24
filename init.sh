#!/bin/bash
set -euo pipefail

RED='\033[0;31m'; GREEN='\033[0;32m'; YELLOW='\033[1;33m'; CYAN='\033[0;36m'; NC='\033[0m'
log()  { echo -e "${GREEN}[$(date +%H:%M:%S)]${NC} $1"; }
warn() { echo -e "${YELLOW}[$(date +%H:%M:%S)] WARN${NC} $1"; }
fail() { echo -e "${RED}[$(date +%H:%M:%S)] ERROR${NC} $1"; exit 1; }

PROJECT_DIR="$(cd "$(dirname "$0")" && pwd)"
cd "$PROJECT_DIR"

log "${CYAN}===== Notification Service — Initialization =====${NC}"

# ── Step 1: Clean & build ──────────────────────────────────────
log "Stopping existing containers (if any)..."
docker-compose down -v 2>/dev/null || true

log "Building and starting containers..."
docker-compose up --build -d 2>&1 | tail -5

# ── Step 2: Wait for services ──────────────────────────────────
log "Waiting for services to become healthy..."
TIMEOUT=120; ELAPSED=0
for svc in postgres rabbitmq redis; do
    ELAPSED=0
    while [ "$ELAPSED" -lt "$TIMEOUT" ]; do
        STATUS=$(docker inspect --format='{{.State.Health.Status}}' "notification_${svc}" 2>/dev/null || echo "starting")
        if [ "$STATUS" = "healthy" ]; then
            log "  ${svc} ............... healthy"
            break
        fi
        sleep 3; ELAPSED=$((ELAPSED + 3))
    done
    if [ "$ELAPSED" -ge "$TIMEOUT" ]; then
        fail "Timeout waiting for ${svc}"
    fi
done

# ── Step 3: Create test database ────────────────────────────────
log "Creating test database..."
docker-compose exec postgres psql -U notification_user -d postgres -c "CREATE DATABASE notification_test;" 2>/dev/null || \
    log "  notification_test already exists"

# ── Step 4: Composer install ───────────────────────────────────
log "Installing Composer dependencies..."
docker-compose run --rm app composer install --no-interaction 2>&1 | tail -3

# ── Step 5: Wait for app container ──────────────────────────────
log "Waiting for app container..."
ELAPSED=0
while [ "$ELAPSED" -lt 60 ]; do
    STATUS=$(docker inspect --format='{{.State.Health.Status}}' notification_app 2>/dev/null || echo "starting")
    if [ "$STATUS" = "healthy" ]; then break; fi
    sleep 2; ELAPSED=$((ELAPSED + 2))
done

# ── Step 6: Migrations ─────────────────────────────────────────
log "Running database migrations..."
docker-compose run --rm app php artisan migrate --force 2>&1 | tail -5

# ── Step 7: Test database migrations ───────────────────────────
log "Running test database migrations..."
docker-compose run --rm -e DB_DATABASE=notification_test app php artisan migrate --force 2>&1 | tail -5

# ── Step 8: RabbitMQ setup ─────────────────────────────────────
log "Setting up RabbitMQ topology..."
docker-compose run --rm app php artisan rabbitmq:setup-queue 2>&1 | tail -1

# ── Step 9: Start queue worker ─────────────────────────────────
log "Starting queue worker in background..."
docker exec -d notification_app php artisan queue:work --queue=notifications --tries=5 --timeout=120 2>/dev/null || \
    warn "Could not start worker (will be started manually)"
log "  Worker PID: $(docker exec notification_app pgrep -f 'queue:work' 2>/dev/null || echo 'check logs')"

# ── Step 10: Seed recipients ───────────────────────────────────
log "Seeding test recipients..."
bash "$PROJECT_DIR/seed-recipients.sh"

# ── Verify ─────────────────────────────────────────────────────
log "${CYAN}===== Verification =====${NC}"
RECIPIENT_COUNT=$(docker exec notification_postgres psql -U notification_user -d notification_db -tAc "SELECT count(*) FROM recipients" 2>/dev/null || echo 0)
log "Recipients in DB: ${RECIPIENT_COUNT}"

HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" http://localhost/ 2>/dev/null || echo "000")
log "HTTP health check: ${HTTP_CODE}"

# ── Step 11: Run tests ─────────────────────────────────────────
log "Running all tests..."
docker-compose run --rm app php artisan test 2>&1 | tail -20

log "${GREEN}===== Initialization complete =====${NC}"
echo -e "
Services:
  App:     http://localhost
  RabbitMQ Management: http://localhost:15672  (notification_user / notification_password)
  PostgreSQL:          localhost:5432 (notification_user / notification_password / notification_db)

Quick test:
  curl -X POST http://localhost/api/v1/notifications/batch \\
    -H 'Content-Type: application/json' \\
    -d '{\"recipients\":[1],\"channel\":\"SMS\",\"message\":\"Hello\"}'
"
