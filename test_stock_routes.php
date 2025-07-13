<?php
/**
 * Test Script for Stock Routes
 * 
 * This script helps verify if the stock routes are accessible
 */

echo "=== Stock Routes Test ===\n\n";

echo "1. Check if stockApi.php is being loaded:\n";
echo "   - File exists: " . (file_exists('routes/apis/stockApi.php') ? 'YES' : 'NO') . "\n";
echo "   - File is readable: " . (is_readable('routes/apis/stockApi.php') ? 'YES' : 'NO') . "\n\n";

echo "2. Check if StockController exists:\n";
echo "   - File exists: " . (file_exists('app/Http/Controllers/stock/StockController.php') ? 'YES' : 'NO') . "\n";
echo "   - File is readable: " . (is_readable('app/Http/Controllers/stock/StockController.php') ? 'YES' : 'NO') . "\n\n";

echo "3. Expected Stock Routes:\n";
echo "   - GET /api/stock/store-schedules/{id}\n";
echo "   - GET /api/stock/un-verified-categories/{id}\n";
echo "   - GET /api/stock/un-verified-products/{schedule_id}/{category_id}\n";
echo "   - POST /api/stock/stock-verification\n";
echo "   - GET /api/stock/stock-verification-summary/{id}\n";
echo "   - GET /api/stock/stock-verification-details/{id}\n";
echo "   - GET /api/stock/stock-verification-approval/{id}\n";
echo "   - POST /api/stock/approve-stock-verification\n";
echo "   - GET /api/stock/product-batches/{id}\n\n";

echo "4. Troubleshooting Steps:\n";
echo "   a. Clear route cache: php artisan route:clear\n";
echo "   b. Clear config cache: php artisan config:clear\n";
echo "   c. Clear application cache: php artisan cache:clear\n";
echo "   d. Check if stockApi.php is included in routes/api.php\n";
echo "   e. Verify middleware is not blocking routes\n\n";

echo "5. Test Commands:\n";
echo "   - List all routes: php artisan route:list\n";
echo "   - List stock routes: php artisan route:list | grep stock\n";
echo "   - List API routes: php artisan route:list | grep api\n\n";

echo "6. Manual Route Test:\n";
echo "   Try accessing: GET /api/stock/store-schedules/1\n";
echo "   Expected: JSON response with stock schedules\n\n";

echo "7. File Content Check:\n";
echo "   - routes/api.php should include: include __DIR__ . '/apis/stockApi.php';\n";
echo "   - routes/apis/stockApi.php should have Route::prefix('stock')->middleware('auth:sanctum')\n\n";

echo "=== Common Issues ===\n";
echo "1. Route caching - Run: php artisan route:clear\n";
echo "2. File permissions - Ensure files are readable\n";
echo "3. Middleware blocking - Check if auth:sanctum is working\n";
echo "4. Namespace issues - Ensure controllers are in correct namespace\n";
echo "5. File inclusion - Ensure stockApi.php is properly included\n\n"; 