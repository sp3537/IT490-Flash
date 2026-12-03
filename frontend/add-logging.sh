#!/bin/bash
set -e
sudo cp "$(dirname "$0")/rmq.php" /var/www/html/rmq.php
cd /var/www/html
grep -q logEvent login.php || sudo sed -i 's|^\(\s*\)\$msg = is_array(\$response) && isset(\$response\[.message.\]) ? \$response\[.message.\] : "Invalid username or password.";|&\n\1logEvent("warning", "Failed login for user \x27" . $request["username"] . "\x27 from " . $_SERVER["REMOTE_ADDR"]);|' login.php
grep -q logEvent register.php || sudo sed -i 's|^\(\s*\)\$msg = is_array(\$response) && isset(\$response\[.message.\]) ? \$response\[.message.\] : "Registration failed.";|&\n\1logEvent("warning", "Registration failed for \x27" . $request["username"] . "\x27: " . $msg);|' register.php
grep -q logEvent action.php || sudo sed -i 's|^\(\s*\)\$response = api(\$type, \$data);|&\n\1logEvent(isSuccess($response) ? "info" : "warning", $_SESSION["username"] . " " . $type . ": " . errMsg($response, "no message"));|' action.php
grep -c logEvent login.php register.php action.php
for f in rmq.php login.php register.php action.php; do php -l $f | grep -v "No syntax" || true; done
echo patched
