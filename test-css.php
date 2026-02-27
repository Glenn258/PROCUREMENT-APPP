<?php
// Debug CSS path loading
echo "<h3>CSS Path Debug</h3>";
echo "SCRIPT_NAME: " . $_SERVER['SCRIPT_NAME'] . "<br>";
echo "PHP_SELF: " . $_SERVER['PHP_SELF'] . "<br>";

$scriptName = $_SERVER['SCRIPT_NAME'];
$pathParts = explode('/', trim($scriptName, '/'));
$depth = count($pathParts) - 1;

echo "Path parts: " . print_r($pathParts, true) . "<br>";
echo "Depth: " . $depth . "<br>";

$basePath = '';
if ($depth > 1) {
    $basePath = str_repeat('../', $depth - 1);
}

echo "Base path: '" . $basePath . "'<br>";
echo "CSS path: '" . $basePath . "assets/css/style.css'<br>";

// Test if CSS file exists
$cssPath = $basePath . "assets/css/style.css";
echo "CSS file exists: " . (file_exists($cssPath) ? 'YES' : 'NO') . "<br>";

// Try different paths
echo "<br><h4>Testing different paths:</h4>";
$testPaths = [
    'assets/css/style.css',
    '../assets/css/style.css',
    '../../assets/css/style.css',
    '/procurement-appp/assets/css/style.css'
];

foreach ($testPaths as $path) {
    echo "Path: $path - Exists: " . (file_exists($path) ? 'YES' : 'NO') . "<br>";
}
?>

<link href="assets/css/style.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<style>
body { font-family: Arial; padding: 20px; }
h3 { color: #333; }
</style>
