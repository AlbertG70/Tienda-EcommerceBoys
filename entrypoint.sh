#!/bin/sh
set -e

DATA_DIR="/app/data"
SEED_DIR="/app/seed"

mkdir -p "$DATA_DIR"

# Sembrar archivos iniciales en el Volume solo si aún no existen
if [ -d "$SEED_DIR" ]; then
  for seed_file in "$SEED_DIR"/*; do
    [ -e "$seed_file" ] || continue
    filename=$(basename "$seed_file")
    if [ ! -f "$DATA_DIR/$filename" ]; then
      echo "Sembrando $DATA_DIR/$filename desde la imagen..."
      cp "$seed_file" "$DATA_DIR/$filename"
    fi
  done
fi

chmod -R 775 "$DATA_DIR"

exec php -S 0.0.0.0:${PORT:-8080} index.php
