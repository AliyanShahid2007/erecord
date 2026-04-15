<?php
/**
 * E Record System - Auto Cron Jobs
 * Handles:
 *  1. Subscription expiry notifications (5, 3, 1 days before)
 *  2. Late fee (PKR 200) after 10th of month
 * 
 * Run via: php /home/user/webapp/cron/auto_jobs.php
 * Or via URL: /cron/run.php?key=erecord_cron_2024
 */

// Security key check if run via web
if (php_sapi_name() !== 'cli') {
    $key = $_GET['key'] ?? '';
    if ($key !== 'erecord_cron_2024') {
        http_response_code(403);
        die('Forbidden');
    }
}

require_once __DIR__ . '/../config/database.php';

$pdo = getPDO();
$today = date('Y-m-d');
$now = date('Y-m-d H:i:s');
$log = [];

echo "=== E Record Cron Jobs [$now] ===\n";

// ============================================================
// JOB 1: Subscription Expiry Notifications
// ============================================================
echo "\n[1] Checking subscription expiry notifications...\n";

$coachings = $pdo->query("SELECT * FROM coachings WHERE status='active' AND subscription_expires IS NOT NULL")->fetchAll();

foreach ($coachings as $c) {
    $cid = $c['id'];
    $exp = $c['subscription_expires'];
    $days_left = (int)ceil((strtotime($exp) - strtotime($today)) / 86400);

    $notifs_to_send = [];

    if ($days_left <= 5 && $days_left > 3 && !$c['sub_notif_5_sent']) {
        $notifs_to_send[] = ['days' => 5, 'col' => 'sub_notif_5_sent'];
    }
    if ($days_left <= 3 && $days_left > 1 && !$c['sub_notif_3_sent']) {
        $notifs_to_send[] = ['days' => 3, 'col' => 'sub_notif_3_sent'];
    }
    if ($days_left <= 1 && $days_left >= 0 && !$c['sub_notif_1_sent']) {
        $notifs_to_send[] = ['days' => $days_left, 'col' => 'sub_notif_1_sent'];
    }
    // Reset flags if renewed (expiry is far future)
    if ($days_left > 6) {
        $pdo->prepare("UPDATE coachings SET sub_notif_5_sent=0, sub_notif_3_sent=0, sub_notif_1_sent=0 WHERE id=?")
            ->execute([$cid]);
    }

    foreach ($notifs_to_send as $n) {
        $days_text = $n['days'] <= 0 ? 'TODAY' : 'in ' . $n['days'] . ' day' . ($n['days'] > 1 ? 's' : '');
        $urgency = $n['days'] <= 1 ? '🚨 URGENT: ' : ($n['days'] <= 3 ? '⚠️ ' : '');
        $title = $urgency . "Subscription Expiring " . strtoupper($days_text);
        $message = "Dear " . $c['name'] . ",\n\nYour E Record System subscription will expire on " . date('d M Y', strtotime($exp)) . " (" . ($n['days'] <= 0 ? 'Today!' : 'in ' . $n['days'] . ' day' . ($n['days'] > 1 ? 's' : '')) . ").\n\nPlease contact support to renew your subscription and avoid service interruption.\n\nExpiry Date: " . date('d M Y', strtotime($exp)) . "\nPlan: " . strtoupper($c['subscription_plan']);

        // Insert into system_notifications
        $pdo->prepare("INSERT INTO system_notifications (coaching_id, type, title, message, days_remaining) VALUES (?,?,?,?,?)")
            ->execute([$cid, 'subscription_expiry', $title, $message, $n['days']]);

        // Also insert into coaching_admin notifications so they see it in their dashboard
        $pdo->prepare("INSERT INTO notifications (coaching_id, title, message, type, target_audience, created_by) VALUES (?,?,?,'alert','coaching_admin',0)")
            ->execute([$cid, $title, $message]);

        // Mark as sent
        $pdo->prepare("UPDATE coachings SET {$n['col']}=1 WHERE id=?")->execute([$cid]);

        echo "  ✓ Sent '{$n['days']}-day' notification to coaching #{$cid} ({$c['name']})\n";
        $log[] = "Subscription notif: {$c['name']} - {$days_text}";
    }
}

// ============================================================
// JOB 2: Auto Late Fee - PKR 200 after 10th of month
// ============================================================
echo "\n[2] Applying late fees (after 10th of month)...\n";

$day_of_month = (int)date('d');
$current_month = date('F');
$current_year = (int)date('Y');

// Only apply if today is after the 10th
if ($day_of_month > 10) {
    // Find all pending/partial fees for current month that don't have late fee yet
    $pending_fees = $pdo->prepare("
        SELECT f.*, s.name as student_name, s.email as student_email, s.coaching_id
        FROM fees f 
        JOIN students s ON s.id=f.student_id
        WHERE f.month=? AND f.year=? 
          AND f.status IN('pending','partial','overdue') 
          AND f.late_fee_applied=0
          AND f.paid_amount < f.amount
    ");
    $pending_fees->execute([$current_month, $current_year]);
    $late_fees_applied = 0;

    foreach ($pending_fees->fetchAll() as $fee) {
        // Apply PKR 200 late fee
        $pdo->prepare("UPDATE fees SET late_fee=200.00, late_fee_applied=1, status='overdue', remarks=CONCAT(COALESCE(remarks,''),' | Late fee PKR 200 applied on ".date('d M Y')."') WHERE id=?")
            ->execute([$fee['id']]);

        // Send notification to student
        $title = "Late Fee Applied - " . $fee['month'] . " " . $fee['year'];
        $message = "Dear " . $fee['student_name'] . ",\n\nA late fee of PKR 200 has been added to your fee for " . $fee['month'] . " " . $fee['year'] . " because payment was not received by the 10th of the month.\n\nOriginal Amount: PKR " . number_format($fee['amount'], 2) . "\nLate Fee: PKR 200.00\nTotal Due: PKR " . number_format($fee['amount'] + 200, 2) . "\n\nPlease pay as soon as possible.";

        // Notify student
        $pdo->prepare("INSERT INTO notifications (coaching_id, title, message, type, target_audience) VALUES (?,?,?,'fee_due','student')")
            ->execute([$fee['coaching_id'], $title, $message]);

        // Also notify parents
        $pdo->prepare("INSERT INTO notifications (coaching_id, title, message, type, target_audience) VALUES (?,?,?,'fee_due','parent')")
            ->execute([$fee['coaching_id'], $title, $message]);

        $late_fees_applied++;
        echo "  ✓ Applied PKR 200 late fee to {$fee['student_name']} (Fee ID: {$fee['id']})\n";
    }

    if ($late_fees_applied === 0) {
        echo "  No pending fees to apply late fee to.\n";
    } else {
        echo "  Total late fees applied: $late_fees_applied\n";
    }
} else {
    echo "  Skipped — today is the {$day_of_month}th (late fee applies after 10th)\n";
}

// ============================================================
// Summary
// ============================================================
echo "\n=== Cron completed at " . date('H:i:s') . " ===\n";
if (!empty($log)) {
    echo "Actions taken:\n";
    foreach ($log as $l) echo "  - $l\n";
}
