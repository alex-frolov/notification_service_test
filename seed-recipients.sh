#!/bin/bash
set -euo pipefail

# Seed 10 recipients with phone and email for testing

DB_CONTAINER="notification_postgres"
DB_USER="notification_user"
DB_NAME="notification_db"

echo "Inserting 10 test recipients..."

docker exec -i "$DB_CONTAINER" psql -U "$DB_USER" -d "$DB_NAME" <<SQL
INSERT INTO recipients (name, email, phone, created_at, updated_at) VALUES
  ('Alice Johnson',  'alice@example.com',    '+1-555-0101', NOW(), NOW()),
  ('Bob Smith',      'bob@example.com',      '+1-555-0102', NOW(), NOW()),
  ('Charlie Brown',  'charlie@example.com',  '+1-555-0103', NOW(), NOW()),
  ('Diana Prince',   'diana@example.com',    '+1-555-0104', NOW(), NOW()),
  ('Eve Davis',      'eve@example.com',      '+1-555-0105', NOW(), NOW()),
  ('Frank Miller',   'frank@example.com',    '+1-555-0106', NOW(), NOW()),
  ('Grace Lee',      'grace@example.com',    '+1-555-0107', NOW(), NOW()),
  ('Henry Wilson',   'henry@example.com',    '+1-555-0108', NOW(), NOW()),
  ('Ivy Martinez',   'ivy@example.com',      '+1-555-0109', NOW(), NOW()),
  ('Jack Anderson',  'jack@example.com',     '+1-555-0110', NOW(), NOW())
ON CONFLICT (email) DO NOTHING;
SQL

echo "Done. 10 recipients seeded."
