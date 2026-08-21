<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$checks = [
    'low risk label' => risk_label(12) === 'Low Risk',
    'medium risk label' => risk_label(45) === 'Suspicious',
    'high risk label' => risk_label(88) === 'High Risk',
    'HTML escaping' => e('<script>') === '&lt;script&gt;',
    'text truncation' => strlen(truncate_text(str_repeat('a', 300), 40)) <= 42,
];

$failed = false;
foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
    $failed = $failed || !$passed;
}
exit($failed ? 1 : 0);
