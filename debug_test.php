<?php
require_once 'src/Helpers/Template.php';

$t = Template::getInstance();

// Test simple for loop
$template = '{% for item in items %}{{ item.name }}{% endfor %}';
$data = ['items' => [['name' => 'Test Product']]];

echo "Input: $template\n";
echo "Data: " . json_encode($data) . "\n\n";

$ref = new ReflectionClass($t);
$method = $ref->getMethod('processForLoops');
$method->setAccessible(true);

try {
    $result = $method->invoke($t, $template, $data);
    echo "After processForLoops: $result\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}

// Test getVariableValue
echo "\n--- Testing getVariableValue ---\n";
$method2 = $ref->getMethod('getVariableValue');
$method2->setAccessible(true);

$loopData = ['item' => ['name' => 'Test Product']];
try {
    $result = $method2->invoke($t, 'item.name', $loopData);
    echo "getVariableValue('item.name'): " . var_export($result, true) . "\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
