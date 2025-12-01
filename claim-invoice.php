<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: landing.php'); exit(); }

require_once __DIR__ . '/db.php';

$claimId = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($claimId <= 0) { die('Invalid claim ID.'); }

// Fetch claim with claimant and approver
$sql = "
  SELECT c.id, c.user_id, c.category, c.policy_name, c.claim_amount, c.description,
         c.status, c.created_at, c.approved_by, c.approved_at,
         u.firstname AS u_fn, u.lastname AS u_ln,
         a.firstname AS a_fn, a.lastname AS a_ln
  FROM claims c
  LEFT JOIN user u ON u.id = c.user_id
  LEFT JOIN user a ON a.id = c.approved_by
  WHERE c.id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $claimId);
$stmt->execute();
$res = $stmt->get_result();
$claim = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$claim) { die('Claim not found.'); }

$claimant = trim(($claim['u_fn'] ?? '') . ' ' . ($claim['u_ln'] ?? ''));
$approver  = trim(($claim['a_fn'] ?? '') . ' ' . ($claim['a_ln'] ?? ''));

$now = date('Y-m-d H:i:s');
$invoiceNo = 'CLM-' . str_pad((string)$claim['id'], 6, '0', STR_PAD_LEFT);
$amountFmt = '₱' . number_format((float)$claim['claim_amount'], 2);

$download = isset($_GET['download']) ? (int)$_GET['download'] : 0;
if ($download) {
  header('Content-Type: text/html; charset=UTF-8');
  header('Content-Disposition: attachment; filename="claim-invoice-' . $invoiceNo . '.html"');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Claim Invoice #<?php echo htmlspecialchars($invoiceNo); ?></title>
<style>
  body { font-family: Arial, sans-serif; background:#f6f7fb; margin:0; padding:20px; }
  .invoice { max-width: 900px; margin:0 auto; background:#fff; border-radius:10px; box-shadow:0 4px 14px rgba(0,0,0,.08); overflow:hidden; }
  .header { display:flex; justify-content:space-between; align-items:flex-start; padding:24px; background:#161a2d; color:#fff; }
  .brand { font-size:22px; font-weight:700; letter-spacing:.5px; }
  .meta { text-align:right; font-size:13px; line-height:1.5; }
  .section { padding:20px 24px; }
  .grid { display:grid; grid-template-columns: 1fr 1fr; gap:16px; }
  .card { background:#fafbff; border:1px solid #eef0f6; border-radius:8px; padding:14px; }
  h3 { margin:0 0 8px; font-size:14px; color:#0f172a; }
  table { width:100%; border-collapse:collapse; margin-top:10px; }
  th, td { padding:10px; border-bottom:1px solid #eee; font-size:14px; }
  th { background:#f8fafc; text-align:left; color:#334155; }
  .right { text-align:right; }
  .tot { font-weight:700; color:#111827; }
  .actions { padding:16px 24px; display:flex; gap:10px; justify-content:flex-end; }
  .btn { background:#0ea5e9; color:#fff; padding:8px 12px; border-radius:6px; text-decoration:none; font-size:14px; }
  .btn.secondary { background:#111827; }
</style>
</head>
<body>
<div class="invoice">
  <div class="header">
    <div class="brand">INSURANCE INVOICE</div>
    <div class="meta">
      <div><strong>Invoice #:</strong> <?php echo htmlspecialchars($invoiceNo); ?></div>
      <div><strong>Date Issued:</strong> <?php echo htmlspecialchars($now); ?></div>
      <div><strong>Claim ID:</strong> <?php echo htmlspecialchars($claim['id']); ?></div>
      <div><strong>Status:</strong> <?php echo htmlspecialchars($claim['status']); ?></div>
      <?php if (!empty($claim['approved_at'])): ?>
        <div><strong>Approved At:</strong> <?php echo htmlspecialchars($claim['approved_at']); ?></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="section grid">
    <div class="card">
      <h3>Claimant</h3>
      <div><?php echo htmlspecialchars($claimant ?: '—'); ?></div>
      <div><small>User ID: <?php echo htmlspecialchars($claim['user_id']); ?></small></div>
    </div>
    <div class="card">
      <h3>Approver</h3>
      <div><?php echo htmlspecialchars($approver ?: '—'); ?></div>
      <?php if (!empty($claim['approved_by'])): ?>
        <div><small>Agent/User ID: <?php echo htmlspecialchars($claim['approved_by']); ?></small></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="section">
    <table>
      <thead>
        <tr>
          <th>Description</th>
          <th class="right">Amount</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>Insurance Claim Payout<div class="muted">Category: <?php echo htmlspecialchars($claim['category']); ?> • Policy: <?php echo htmlspecialchars($claim['policy_name']); ?></div></td>
          <td class="right"><?php echo htmlspecialchars($amountFmt); ?></td>
        </tr>
        <tr>
          <td class="right tot">Total</td>
          <td class="right tot"><?php echo htmlspecialchars($amountFmt); ?></td>
        </tr>
      </tbody>
    </table>
  </div>

  <div class="section" style="font-size:12px; color:#475569;">
    <div><strong>Notes:</strong> This document confirms the approval of your claim. No tax applied.</div>
    <div style="margin-top:6px;"><strong>Company:</strong> INSURANCE INVOICE • Phillipines ,Cebu • 09453590382</div>
  </div>

  <div class="actions">
    <a class="btn" href="claim-invoice.php?id=<?php echo urlencode($claimId); ?>&download=1">Download</a>
    <a class="btn secondary" href="javascript:window.print()">Print</a>
  </div>
</div>
</body>
</html>
