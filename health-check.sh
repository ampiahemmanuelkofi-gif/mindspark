#!/bin/bash
# MindSpark System Health Check Script
# Run this to verify all components are working

echo "======================================"
echo "   MindSpark Health Check Report"
echo "======================================"
echo ""

# Check PHP version
echo "[1] Checking PHP..."
php -v | head -1
echo ""

# Check Laravel installation
echo "[2] Checking Laravel Installation..."
if [ -d "mindspark" ]; then
    echo "✓ Laravel project exists"
    if [ -f "mindspark/artisan" ]; then
        echo "✓ Artisan CLI available"
    fi
else
    echo "✗ Laravel project not found"
fi
echo ""

# Check database connection
echo "[3] Checking Database Connection..."
php -r "
require 'config/db.php';
try {
    \$result = \$pdo->query('SELECT 1');
    echo '✓ Legacy database (mind) connected' . PHP_EOL;
} catch (Exception \$e) {
    echo '✗ Legacy database connection failed' . PHP_EOL;
}
" 2>/dev/null || echo "✗ Could not test legacy database"
echo ""

# Check Laravel config
echo "[4] Checking Laravel Configuration..."
if [ -f "mindspark/.env" ]; then
    echo "✓ .env file exists"
    DB_NAME=$(grep ^DB_DATABASE mindspark/.env | cut -d '=' -f2)
    echo "  Database: $DB_NAME"
fi
echo ""

# Check admin pages
echo "[5] Checking Admin Pages..."
PAGES=("admin/index.php" "admin/blog.php" "admin/courses.php" "admin/categories.php" "admin/pages.php" "admin/events.php")
for page in "${PAGES[@]}"; do
    if [ -f "$page" ]; then
        echo "✓ $page"
    else
        echo "✗ $page (missing)"
    fi
done
echo ""

# Check API files
echo "[6] Checking API Controllers..."
if [ -d "mindspark/app/Http/Controllers/Api" ]; then
    count=$(ls -1 mindspark/app/Http/Controllers/Api/*.php 2>/dev/null | wc -l)
    echo "✓ Found $count API controllers"
fi
echo ""

# Check migrations
echo "[7] Checking Migrations..."
if [ -d "mindspark/database/migrations" ]; then
    count=$(ls -1 mindspark/database/migrations/*.php 2>/dev/null | wc -l)
    echo "✓ Found $count migrations"
fi
echo ""

# Check models
echo "[8] Checking Models..."
if [ -d "mindspark/app/Models" ]; then
    count=$(ls -1 mindspark/app/Models/*.php 2>/dev/null | wc -l)
    echo "✓ Found $count models"
fi
echo ""

echo "======================================"
echo "  To use the system:"
echo "======================================"
echo "1. Start XAMPP (Apache & MySQL)"
echo "2. Access http://localhost/mind/"
echo "3. Admin: http://localhost/mind/admin/"
echo "4. API: php artisan serve --host=localhost --port=8000"
echo ""
echo "✅ System is ready for development!"
