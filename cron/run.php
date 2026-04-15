<?php
/**
 * Cron Web Trigger - E Record System
 * Run via URL: /cron/run.php?key=erecord_cron_2024
 * Or via cron: php /home/user/webapp/cron/run.php
 * 
 * This triggers auto_jobs.php which handles:
 *  1. Subscription expiry notifications (5, 3, 1 days)
 *  2. Late fee (PKR 200) after 10th of month
 */

// Security: require key for web access, allow CLI always
if (php_sapi_name() !== 'cli') {
    $key = $_GET['key'] ?? '';
    if ($key !== 'erecord_cron_2024') {
        http_response_code(403);
        header('Content-Type: application/json');
        die(json_encode(['error' => 'Forbidden. Provide ?key=erecord_cron_2024']));
    }
    header('Content-Type: text/plain; charset=UTF-8');
}

// Run auto jobs
ob_start();
require_once __DIR__ . '/auto_jobs.php';
$output = ob_get_clean();

echo $output;

if (php_sapi_name() !== 'cli') {
    echo "\n\n[Web trigger completed at " . date('d M Y H:i:s') . "]\n";
    echo "To schedule: add to crontab: */30 * * * * php /home/user/webapp/cron/auto_jobs.php\n";
}
