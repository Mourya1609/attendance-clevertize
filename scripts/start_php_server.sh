#!/bin/bash

# Start PHP built-in server for API
cd /app/backend/php_api
php -S 0.0.0.0:8000 index.php &

echo "PHP API server started on port 8000"
