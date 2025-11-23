#!/bin/bash

echo "🧪 Testing the exact curl scenario you provided..."
echo

# Test 1: Check if conversation 12 exists
echo "1. Testing conversation 12..."
curl -s "http://127.0.0.1:8001/debug/conversation/12" \
  -H "Accept: application/json" \
  -b "laravel-session=test" | jq .

echo

# Test 2: Test the exact message request (but with a simpler session)
echo "2. Testing message to conversation 12..."
curl -s -X POST "http://127.0.0.1:8001/debug/message/12" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-Requested-With: XMLHttpRequest" \
  -b "laravel-session=test" \
  --data-raw '{"content":"4 + 4","use_rag":true}' | jq .

echo
echo "🧪 Test complete!"
echo
echo "If you see responses above, the backend is working."
echo "The issue might be in the frontend or session handling."