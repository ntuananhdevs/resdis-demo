#!/bin/bash

echo "=== Laravel Octane Performance Benchmark ==="
echo ""

# Warm up cache
echo "Warming up cache..."
curl -s http://localhost:8000/api/users/1 > /dev/null

echo ""
echo "=== Testing API Response Time ==="
echo ""

# Test 10 requests
echo "Running 10 requests..."
for i in {1..10}; do
    curl -w "Request $i: %{time_total}s\n" -o /dev/null -s http://localhost:8000/api/users/1
done

echo ""
echo "=== Apache Bench Test (100 requests, 10 concurrent) ==="
ab -n 100 -c 10 -q http://localhost:8000/api/users/1
