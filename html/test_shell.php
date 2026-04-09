<?php
header('Content-Type: text/plain');
echo "shell_exec exists: " . (function_exists('shell_exec') ? "YES" : "NO") . PHP_EOL;
echo "disabled_functions: " . ini_get('disable_functions') . PHP_EOL;