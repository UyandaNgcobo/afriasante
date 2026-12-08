<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$q  = dbFetchOne("SELECT * FROM invoices WHERE id=?", [$id]);
if (!$q) { setFlash('error','Invoice not found.'); header('Location: '.SITE_URL.'/admin/invoices.php'); exit; }

$items = json_decode($q['items_json'], true) ?: [];

// Update status (POST + CSRF, like every other state change)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'status') {
    $newStatus = oneOf($_POST['status'] ?? '', ['draft','sent','paid','cancelled'], '');
    if ($newStatus !== '') {
        dbExecute("UPDATE invoices SET status=? WHERE id=?", [$newStatus, $id]);
        setFlash('success','Status updated.');
    }
    header('Location: '.SITE_URL.'/admin/invoice-view.php?id='.$id); exit;
}

$pageTitle = 'Invoice ' . $q['ref'];
require_once 'admin-header.php';
?>

<?php renderFlash(); ?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h5 class="mb-0"><?= e($q['ref']) ?> <?= statusBadge($q['status']) ?></h5>
  <div class="d-flex gap-2 flex-wrap">
    <?= actionForm('', ['action'=>'status','status'=>'sent'],      'Mark Sent', 'btn btn-sm btn-outline-secondary') ?>
    <?= actionForm('', ['action'=>'status','status'=>'paid'],      'Mark Paid', 'btn btn-sm btn-outline-success') ?>
    <?= actionForm('', ['action'=>'status','status'=>'cancelled'], 'Cancel Invoice', 'btn btn-sm btn-outline-danger', 'Mark this invoice as cancelled?') ?>
    <button type="button" data-print class="btn btn-sm btn-primary-brand"><i class="bi bi-printer me-1"></i> Print / PDF</button>
    <a href="<?= SITE_URL ?>/admin/invoices.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
  </div>
</div>

<div class="admin-card" id="invoicePrint">
  <div class="admin-card-body" style="padding:2.5rem;">

    <!-- Header -->
    <div class="row mb-5">
      <div class="col-6">
        <div style="margin-bottom:.5rem;">
          <span style="font-family:var(--ff-utility);font-size:1.8rem;color:var(--primary);">AFRI</span><span style="font-family:var(--ff-utility);font-size:1.8rem;color:var(--dark);">ASANTE</span>
        </div>
        <div style="font-size:.6rem;letter-spacing:4px;color:var(--gold);text-transform:uppercase;">Celebrating African Talent</div>
        <div class="mt-3 text-muted" style="font-size:.85rem;line-height:1.6;">
          <div>info@afriasante.co.za</div>
          <div>071 980 3684</div>
          <div>www.afriasante.co.za</div>
          <div>Gauteng, South Africa</div>
        </div>
      </div>
      <div class="col-6 text-end">
        <h2 style="font-family:var(--ff-utility);font-size:2.5rem;color:var(--primary);letter-spacing:3px;">INVOICE</h2>
        <table style="margin-left:auto;font-size:.85rem;border-collapse:collapse;">
          <tr>
            <td style="padding:.3rem 1rem .3rem 0;color:var(--muted);">Reference:</td>
            <td style="font-weight:700;"><?= e($q['ref']) ?></td>
          </tr>
          <?php if (!empty($q['quotation_ref'])): ?>
          <tr>
            <td style="padding:.3rem 1rem .3rem 0;color:var(--muted);">Invoice:</td>
            <td><?= e($q['quotation_ref']) ?></td>
          </tr>
          <?php endif; ?>
          <tr>
            <td style="padding:.3rem 1rem .3rem 0;color:var(--muted);">Date Issued:</td>
            <td><?= date('d F Y', strtotime($q['created_at'])) ?></td>
          </tr>
          <?php if ($q['due_date']): ?>
          <tr>
            <td style="padding:.3rem 1rem .3rem 0;color:var(--muted);">Due Date:</td>
            <td><?= date('d F Y', strtotime($q['due_date'])) ?></td>
          </tr>
          <?php endif; ?>
          <tr>
            <td style="padding:.3rem 1rem .3rem 0;color:var(--muted);">Status:</td>
            <td><?= statusBadge($q['status']) ?></td>
          </tr>
        </table>
      </div>
    </div>

    <!-- Bill To -->
    <div class="row mb-4">
      <div class="col-6">
        <div style="background:var(--off-white);border-radius:var(--radius);padding:1.25rem;">
          <div style="font-size:.7rem;letter-spacing:2px;text-transform:uppercase;color:var(--muted);margin-bottom:.5rem;">Bill To</div>
          <div style="font-weight:700;font-size:1.05rem;"><?= e($q['client_name']) ?></div>
          <?php if ($q['company']): ?><div style="color:var(--muted);font-size:.9rem;"><?= e($q['company']) ?></div><?php endif; ?>
          <?php if ($q['client_email']): ?><div style="font-size:.85rem;margin-top:.25rem;"><?= e($q['client_email']) ?></div><?php endif; ?>
          <?php if ($q['client_phone']): ?><div style="font-size:.85rem;"><?= e($q['client_phone']) ?></div><?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Line Items Table -->
    <div class="table-responsive mb-4">
      <table class="table mb-0" style="border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;">
        <thead>
          <tr style="background:var(--dark);color:#fff;">
            <th style="padding:1rem 1.25rem;font-weight:600;font-size:.8rem;letter-spacing:1px;border:none;">#</th>
            <th style="padding:1rem 1.25rem;font-weight:600;font-size:.8rem;letter-spacing:1px;border:none;">Description</th>
            <th style="padding:1rem 1.25rem;font-weight:600;font-size:.8rem;letter-spacing:1px;border:none;text-align:center;">Qty</th>
            <th style="padding:1rem 1.25rem;font-weight:600;font-size:.8rem;letter-spacing:1px;border:none;text-align:right;">Unit Price</th>
            <th style="padding:1rem 1.25rem;font-weight:600;font-size:.8rem;letter-spacing:1px;border:none;text-align:right;">Amount</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $i => $item): ?>
          <tr style="border-bottom:1px solid var(--border);">
            <td style="padding:.9rem 1.25rem;color:var(--muted);font-size:.85rem;"><?= $i+1 ?></td>
            <td style="padding:.9rem 1.25rem;font-weight:500;"><?= e($item['desc']) ?></td>
            <td style="padding:.9rem 1.25rem;text-align:center;"><?= $item['qty'] ?></td>
            <td style="padding:.9rem 1.25rem;text-align:right;">R <?= number_format($item['price'],2) ?></td>
            <td style="padding:.9rem 1.25rem;text-align:right;font-weight:600;">R <?= number_format($item['qty']*$item['price'],2) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr style="background:var(--off-white);">
            <td colspan="4" style="padding:1rem 1.25rem;text-align:right;font-weight:700;">Subtotal (VAT Excl.)</td>
            <td style="padding:1rem 1.25rem;text-align:right;font-weight:700;">R <?= number_format($q['total'],2) ?></td>
          </tr>
          <tr style="background:var(--primary);color:#fff;">
            <td colspan="4" style="padding:1rem 1.25rem;text-align:right;font-weight:700;letter-spacing:1px;">TOTAL</td>
            <td style="padding:1rem 1.25rem;text-align:right;font-weight:700;font-size:1.1rem;">R <?= number_format($q['total'],2) ?></td>
          </tr>
        </tfoot>
      </table>
    </div>

    <!-- Notes -->
    <?php if ($q['notes']): ?>
    <div style="background:var(--light-rose);border-radius:var(--radius);padding:1.25rem;margin-bottom:2rem;">
      <div style="font-size:.75rem;font-weight:700;letter-spacing:1px;color:var(--primary);text-transform:uppercase;margin-bottom:.5rem;">Terms & Notes</div>
      <p style="font-size:.875rem;color:var(--charcoal);margin:0;line-height:1.7;"><?= nl2br(e($q['notes'])) ?></p>
    </div>
    <?php endif; ?>

    <!-- Footer -->
    <div style="border-top:2px solid var(--primary);padding-top:1.25rem;display:flex;justify-content:space-between;align-items:center;">
      <div style="font-size:.78rem;color:var(--muted);">Thank you for your business.</div>
      <div style="font-size:.78rem;color:var(--muted);">www.afriasante.co.za | info@afriasante.co.za</div>
    </div>

  </div>
</div>

<style>
@media print {
  .admin-sidebar, .admin-topbar, .d-flex.justify-content-between.mb-4,
  #toast-container, .sidebar-overlay { display:none !important; }
  .admin-main { margin-left:0 !important; }
  .admin-content { padding:0 !important; }
  #invoicePrint { box-shadow:none !important; border:none !important; }
  body { background:#fff !important; }
}
</style>

<?php require_once 'admin-footer.php'; ?>
