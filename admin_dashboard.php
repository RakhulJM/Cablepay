<?php
require 'db.php';
$stmt = $pdo->query("SELECT c.name, c.email, p.* FROM payments p 
                    JOIN customers c ON c.id = p.customer_id 
                    WHERE p.status='requested' 
                    ORDER BY p.created_at DESC");
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<html>
<head>
<title>Admin Payment Requests</title>
<!-- ...styles same as last admin sample... -->
</head>
<body>
<h1>Admin: Payment Approval</h1>
<?php if(count($requests)===0): ?>
    <p>No payment requests to approve.</p>
<?php else: ?>
<table>
<tr><th>Customer</th><th>Email</th><th>Amount</th><th>Date</th><th>Approve Payment</th></tr>
<?php foreach($requests as $req): ?>
<tr>
    <td><?= htmlspecialchars($req['name']) ?></td>
    <td><?= htmlspecialchars($req['email']) ?></td>
    <td>₹<?= number_format($req['amount'],2) ?></td>
    <td><?= htmlspecialchars($req['created_at']) ?></td>
    <td>
        <form method="post" action="mark_paid.php">
            <input type="hidden" name="payment_id" value="<?= $req['id'] ?>">
            <button type="submit">Mark as Paid</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
</body>
</html>
