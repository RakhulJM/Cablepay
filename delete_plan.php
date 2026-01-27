<?php
require 'auth.php';
require_login();
require 'db.php';

$id = intval($_GET['id'] ?? 0);
$message = '';

if ($id) {
  try {
    $pdo->beginTransaction();

    // Check for customers using this plan
    $custCount = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE plan_id = ?");
    $custCount->execute([$id]);
    if ($custCount->fetchColumn() > 0) {
      throw new RuntimeException('Plan is assigned to existing customers. Reassign or delete those customers first.');
    }

    // Block deletion if any paid payments reference this plan (preserve history integrity)
    $paidCount = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE plan_id = ? AND status = 'paid'");
    $paidCount->execute([$id]);
    if ($paidCount->fetchColumn() > 0) {
      throw new RuntimeException('Plan has recorded payments. Delete associated payments or archive the plan instead.');
    }

    // Remove non-paid payments linked to this plan
    $pendingDelete = $pdo->prepare("DELETE FROM payments WHERE plan_id = ? AND status != 'paid'");
    $pendingDelete->execute([$id]);

    $stmt = $pdo->prepare("DELETE FROM plans WHERE id=? LIMIT 1");
    $stmt->execute([$id]);

    $pdo->commit();
    header('Location: plans.php?deleted=1');
    exit;
  } catch (Throwable $e) {
    if ($pdo->inTransaction()) {
      $pdo->rollBack();
    }
    $message = $e->getMessage() ?: 'Unable to delete plan.';
  }
} else {
  $message = 'Invalid plan selected.';
}

if ($message) {
  header('Location: plans.php?error=' . urlencode($message));
} else {
  header('Location: plans.php');
}
exit;
?>
