#!/bin/bash

echo "=== Gamification System Verification ==="
echo ""

# Check if observers exist
echo "1. Checking observers..."
if [ -f "app/Observers/UserProductObserver.php" ]; then
    echo "   ✅ UserProductObserver exists"
else
    echo "   ❌ UserProductObserver missing"
fi

if [ -f "app/Observers/OrderObserver.php" ]; then
    echo "   ✅ OrderObserver exists"
else
    echo "   ❌ OrderObserver missing"
fi

if [ -f "app/Observers/ReviewObserver.php" ]; then
    echo "   ✅ ReviewObserver exists"
else
    echo "   ❌ ReviewObserver missing"
fi

if [ -f "app/Observers/FavoriteObserver.php" ]; then
    echo "   ✅ FavoriteObserver exists"
else
    echo "   ❌ FavoriteObserver missing"
fi

echo ""
echo "2. Checking observer registration..."
if grep -q "UserProduct::observe" "app/Providers/AppServiceProvider.php"; then
    echo "   ✅ UserProduct observer registered"
else
    echo "   ❌ UserProduct observer not registered"
fi

if grep -q "Order::observe" "app/Providers/AppServiceProvider.php"; then
    echo "   ✅ Order observer registered"
else
    echo "   ❌ Order observer not registered"
fi

if grep -q "Review::observe" "app/Providers/AppServiceProvider.php"; then
    echo "   ✅ Review observer registered"
else
    echo "   ❌ Review observer not registered"
fi

if grep -q "Favorite::observe" "app/Providers/AppServiceProvider.php"; then
    echo "   ✅ Favorite observer registered"
else
    echo "   ❌ Favorite observer not registered"
fi

echo ""
echo "3. Checking GamificationController caching..."
if grep -q "Cache::get" "app/Http/Controllers/GamificationController.php"; then
    echo "   ✅ Caching implemented in userMetrics()"
else
    echo "   ❌ Caching not found in userMetrics()"
fi

if grep -q "Cache::put" "app/Http/Controllers/GamificationController.php"; then
    echo "   ✅ Cache storage implemented"
else
    echo "   ❌ Cache storage not found"
fi

echo ""
echo "4. Checking test endpoint..."
if grep -q "test/gamification" "routes/api.php"; then
    echo "   ✅ Test endpoint registered"
else
    echo "   ❌ Test endpoint not registered"
fi

echo ""
echo "5. Checking deterministic quest selection..."
if grep -q "hash_hmac" "app/Http/Controllers/GamificationController.php"; then
    echo "   ✅ Improved deterministic algorithm implemented"
else
    echo "   ⚠️  Using original crc32 algorithm"
fi

echo ""
echo "6. Checking achievement notifications..."
if grep -q "Notification::" "app/Http/Controllers/GamificationController.php"; then
    echo "   ✅ Achievement notifications implemented"
else
    echo "   ❌ Achievement notifications not found"
fi

echo ""
echo "=== Verification Complete ==="
echo ""
echo "Files ready for commit:"
echo "  - app/Observers/* (4 new files)"
echo "  - app/Http/Controllers/GamificationController.php"
echo "  - app/Http/Controllers/TestGamificationController.php"
echo "  - app/Providers/AppServiceProvider.php"
echo "  - routes/api.php"
echo "  - Documentation files (3 new files)"