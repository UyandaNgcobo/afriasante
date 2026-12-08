<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

$pageTitle = 'Invoices';

// Handle delete (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    dbExecute("DELETE FROM invoices WHERE id=?", [(int)($_POST['id'] ?? 0)]);
    setFlash('success','Invoice deleted.');
    header('Location: ' . SITE_URL . '/admin/invoices.php'); exit;
}

// Create new invoice
$createMode = isset($_GET['new']);
$prefill = ['client_name'=>$_GET['client']??'','client_email'=>$_GET['email']??''];
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== 'delete') {
    $clientName  = clean($_POST['client_name']  ?? '');
    $clientEmail = clean($_POST['client_email'] ?? '');
    if ($clientEmail !== '' && !sanitiseEmail($clientEmail)) $errors[] = 'Enter a valid client email or leave it blank.';
    $clientPhone = clean($_POST['client_phone'] ?? '');
    $company     = clean($_POST['company']      ?? '');
    $notes       = clean($_POST['notes']        ?? '');
    $dueDate  = clean($_POST['due_date']  ?? '');
    $dueDate  = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate) && strtotime($dueDate)) ? $dueDate : null;   // empty date must be NULL, not ''

    $items = [];
    foreach ((array)($_POST['item_desc'] ?? []) as $i => $desc) {
        if (is_string($desc) && trim($desc)) {
            $items[] = [
                'desc'  => clean($desc),
                'qty'   => max(1, min(100000, (int)($_POST['item_qty'][$i] ?? 1))),
                'price' => max(0, min(99999999, (float)($_POST['item_price'][$i] ?? 0))),
            ];
        }
    }

    if (!$clientName) $errors[] = 'Client name is required.';
    if (!$items)      $errors[] = 'Add at least one line item.';

    if (!$errors) {
        $total   = array_sum(array_map(fn($it) => $it['qty'] * $it['price'], $items));
        $ref     = 'INV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $id = dbInsert(
            "INSERT INTO invoices (ref, client_name, client_email, client_phone, company, items_json, total, notes, due_date, status, created_at)
             VALUES (?,?,?,?,?,?,?,?,?,'draft',NOW())",
            [$ref, $clientName, $clientEmail, $clientPhone, $company, json_encode($items), $total, $notes, $dueDate]
        );
        if ($id) {
            setFlash('success', "Invoice $ref created successfully.");
            header('Location: ' . SITE_URL . '/admin/invoices.php'); exit;
        }
        $errors[] = 'Failed to save invoice.';
    }
    $createMode = true;
}

$invoices = dbFetchAll("SELECT * FROM invoices ORDER BY created_at DESC");

require_once 'admin-header.php';
?>

<?php renderFlash(); ?>

<?php if ($createMode): ?>
<!-- ── Create Invoice Form ───────────────── -->
<div class="d-flex justify-content-between align-items-center mb-4">
  <h5 class="mb-0">Create Invoice</h5>
  <a href="<?= SITE_URL ?>/admin/invoices.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
</div>

<?php if ($errors): ?>
  <div class="alert alert-danger mb-4"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="POST">
<?= csrf_field() ?>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="admin-card mb-4">
      <div class="admin-card-header"><h6 class="mb-0">Client Information</h6></div>
      <div class="admin-card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Client Name <span class="text-danger">*</span></label>
            <input type="text" name="client_name" class="form-control" value="<?= e($_POST['client_name'] ?? $prefill['client_name']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Email</label>
            <input type="email" name="client_email" class="form-control" value="<?= e($_POST['client_email'] ?? $prefill['client_email']) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Phone</label>
            <input type="tel" name="client_phone" class="form-control" value="<?= e($_POST['client_phone'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Company / Brand</label>
            <input type="text" name="company" class="form-control" value="<?= e($_POST['company'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Due Date</label>
            <input type="date" name="due_date" class="form-control" value="<?= e($_POST['due_date'] ?? date('Y-m-d', strtotime('+14 days'))) ?>">
          </div>
        </div>
      </div>
    </div>

    <div class="admin-card mb-4">
      <div class="admin-card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Line Items</h6>
        <button type="button" id="addLine" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus me-1"></i> Add Line</button>
      </div>
      <div class="admin-card-body p-0">
        <div class="table-responsive">
          <table class="table mb-0" id="lineTable">
            <thead><tr>
              <th>Description</th><th style="width:80px;">Qty</th><th style="width:140px;">Unit Price (R)</th><th style="width:120px;">Total</th><th style="width:40px;"></th>
            </tr></thead>
            <tbody id="lineItems">
              <?php
                $savedItems = isset($_POST['item_desc']) ? $_POST['item_desc'] : [['','1','']];
                $savedQty   = $_POST['item_qty']   ?? ['1'];
                $savedPrice = $_POST['item_price'] ?? [''];
                foreach ($savedItems as $i => $desc):
              ?>
              <tr class="line-row">
                <td><input type="text" name="item_desc[]" class="form-control form-control-sm" value="<?= e($desc) ?>" placeholder="e.g. Instagram Campaign Post" required></td>
                <td><input type="number" name="item_qty[]" class="form-control form-control-sm line-qty" value="<?= e($savedQty[$i] ?? 1) ?>" min="1"></td>
                <td><input type="number" name="item_price[]" class="form-control form-control-sm line-price" value="<?= e($savedPrice[$i] ?? '') ?>" step="0.01" min="0"></td>
                <td class="line-total" style="font-weight:600;font-size:.85rem;padding-top:1rem;">R 0.00</td>
                <td><button type="button" class="btn btn-sm btn-outline-danger remove-line"><i class="bi bi-trash"></i></button></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="3" class="text-end" style="font-weight:700;padding:.75rem 1rem;">TOTAL (VAT Excl.)</td>
                <td style="font-weight:700;color:var(--primary);" id="grandTotal">R 0.00</td>
                <td></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>

    <div class="admin-card mb-4">
      <div class="admin-card-header"><h6 class="mb-0">Notes / Terms</h6></div>
      <div class="admin-card-body">
        <textarea name="notes" class="form-control" rows="3" placeholder="Payment terms, additional info…"><?= e($_POST['notes'] ?? 'Payment is due by the due date shown above. Please use the invoice reference as your payment reference.') ?></textarea>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="admin-card mb-4" style="background:var(--light-rose);border:2px solid var(--primary);">
      <div class="admin-card-body text-center">
        <i class="bi bi-receipt" style="font-size:2.5rem;color:var(--primary);"></i>
        <h6 class="mt-2">Invoice Summary</h6>
        <div style="font-family:var(--ff-utility);font-size:2rem;color:var(--primary);" id="summaryTotal">R 0.00</div>
        <p class="text-muted small">VAT excluded</p>
      </div>
    </div>
    <button type="submit" class="btn btn-primary-brand w-100 btn-lg"><i class="bi bi-save me-2"></i> Save Invoice</button>
    <a href="<?= SITE_URL ?>/admin/invoices.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
  </div>
</div>
</form>

<script nonce="<?= cspNonce() ?>">
function calcTotals() {
    let grand = 0;
    document.querySelectorAll('.line-row').forEach(row => {
        const qty = parseFloat(row.querySelector('.line-qty').value) || 0;
        const prc = parseFloat(row.querySelector('.line-price').value) || 0;
        const tot = qty * prc;
        grand += tot;
        row.querySelector('.line-total').textContent = 'R ' + tot.toFixed(2);
    });
    document.getElementById('grandTotal').textContent = 'R ' + grand.toFixed(2);
    document.getElementById('summaryTotal').textContent = 'R ' + grand.toFixed(2);
}

document.addEventListener('input', e => { if (e.target.classList.contains('line-qty')||e.target.classList.contains('line-price')) calcTotals(); });
document.addEventListener('click', e => {
    if (e.target.closest('.remove-line')) {
        if (document.querySelectorAll('.line-row').length > 1) { e.target.closest('.line-row').remove(); calcTotals(); }
    }
});
document.getElementById('addLine').addEventListener('click', () => {
    const row = `<tr class="line-row">
        <td><input type="text" name="item_desc[]" class="form-control form-control-sm" placeholder="Description" required></td>
        <td><input type="number" name="item_qty[]" class="form-control form-control-sm line-qty" value="1" min="1"></td>
        <td><input type="number" name="item_price[]" class="form-control form-control-sm line-price" step="0.01" min="0"></td>
        <td class="line-total" style="font-weight:600;font-size:.85rem;padding-top:1rem;">R 0.00</td>
        <td><button type="button" class="btn btn-sm btn-outline-danger remove-line"><i class="bi bi-trash"></i></button></td>
    </tr>`;
    document.getElementById('lineItems').insertAdjacentHTML('beforeend', row);
});
calcTotals();
</script>

<?php else: ?>
<!-- ── Invoices List ─────────────────────── -->
<div class="d-flex justify-content-between align-items-center mb-4">
  <h5 class="mb-0">Invoices</h5>
  <a href="?new=1" class="btn btn-primary-brand"><i class="bi bi-plus-circle me-1"></i> Create Invoice</a>
</div>

<div class="admin-card">
  <div class="admin-card-body p-0">
    <?php if ($invoices): ?>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead><tr><th>Ref</th><th>Client</th><th>Company</th><th>Total</th><th>Due Date</th><th>Status</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($invoices as $q): ?>
          <tr>
            <td><strong><?= e($q['ref']) ?></strong><?php if (!empty($q['quotation_ref'])): ?><div style="font-size:.72rem;color:var(--muted);">from <?= e($q['quotation_ref']) ?></div><?php endif; ?></td>
            <td>
              <div><?= e($q['client_name']) ?></div>
              <?php if ($q['client_email']): ?><div style="font-size:.75rem;color:var(--muted);"><?= e($q['client_email']) ?></div><?php endif; ?>
            </td>
            <td style="font-size:.82rem;"><?= e($q['company'] ?: '—') ?></td>
            <td style="font-weight:700;color:var(--primary);">R <?= number_format($q['total'],2) ?></td>
            <td style="font-size:.82rem;"><?= $q['due_date'] ? date('d M Y', strtotime($q['due_date'])) : '—' ?></td>
            <td><?= statusBadge($q['status']) ?></td>
            <td style="font-size:.78rem;color:var(--muted);"><?= date('d M Y', strtotime($q['created_at'])) ?></td>
            <td class="text-end">
              <a href="invoice-view.php?id=<?= $q['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
              <?= actionForm('', ['action'=>'delete','id'=>$q['id']], '<i class="bi bi-trash"></i>', 'btn btn-sm btn-outline-danger', 'Delete invoice ' . $q['ref'] . '?', 'Delete') ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <div class="text-center py-5 text-muted">
        <i class="bi bi-receipt" style="font-size:2.5rem;"></i>
        <p class="mt-3 mb-0">No invoices yet. <a href="?new=1">Create the first one.</a></p>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php require_once 'admin-footer.php'; ?>
