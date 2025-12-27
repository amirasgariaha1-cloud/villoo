<?php
// find_duplicates.php
$config = file_get_contents('config.php');
$functions = file_get_contents('functions.php');

preg_match_all('/function\s+(\w+)\s*\(/', $config, $config_funcs);
preg_match_all('/function\s+(\w+)\s*\(/', $functions, $func_funcs);

$duplicates = array_intersect($config_funcs[1], $func_funcs[1]);

echo "توابع تکراری:\n";
foreach ($duplicates as $func) {
    echo "- $func\n";
}
?>