#!/bin/bash

# Resolve the directory where this script lives
BASE_DIR="$(cd "$(dirname "$0")" && pwd)"

OUTPUT_FILE="$BASE_DIR/current_combined.php"

# Clear output file
> "$OUTPUT_FILE"

# Add single PHP opening tag
echo "<?php" >> "$OUTPUT_FILE"
echo "" >> "$OUTPUT_FILE"

# Find and merge PHP files recursively
find "$BASE_DIR" \
    -path "$BASE_DIR/vendor" -prune -o \
    -path "$OUTPUT_FILE" -prune -o \
    -type f -name "*.php" \
    ! -name "$(basename "$0")" \
    -print \
| sort | while read -r file; do

    echo "" >> "$OUTPUT_FILE"
    echo "// ====================================" >> "$OUTPUT_FILE"
    echo "// File: ${file#$BASE_DIR/}" >> "$OUTPUT_FILE"
    echo "// ====================================" >> "$OUTPUT_FILE"
    echo "" >> "$OUTPUT_FILE"

    # Remove opening PHP tag if present
    sed '1{/^<?php/d}' "$file" >> "$OUTPUT_FILE"
done

echo "✅ All PHP files merged into: $OUTPUT_FILE"
