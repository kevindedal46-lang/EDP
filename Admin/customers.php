<?php

require_once __DIR__ . '/admin_data.php';

$customers = $db->query(
    "SELECT u.id, u.first_name, u.last_name, u.email, u.email_verified, u.account_status, u.created_at,
            (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS order_count
     FROM users u
     WHERE u.account_role = 'customer'
     ORDER BY u.created_at DESC, u.id DESC
     LIMIT 500"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Openbox Admin — Customers</title>
<link rel="stylesheet" href="../FrontEnd/styles.css">
<link rel="stylesheet" href="../Seller/seller_page.css">
<link rel="stylesheet" href="admin.css">
</head>
<body>
<?php adminNav('customers'); ?>
<main class="seller-page-main">
  <span class="seller-page-kicker">Admin workspace / Customers</span>
  <h1 class="seller-page-title">Customer accounts.</h1>
  <p class="seller-page-subtitle">Review customer verification and order history, or suspend and restore access.</p>
  <div class="customer-toolbar">
    <div class="ob-field customer-search-field">
      <label for="customerSearch">Search customers</label>
      <input id="customerSearch" type="search" placeholder="Search name or email" aria-label="Search customers">
    </div>
    <div class="ob-field customer-status-filter">
      <label for="customerStatusFilter">Account status</label>
      <select id="customerStatusFilter">
        <option value="all">All</option>
        <option value="active">Active</option>
        <option value="suspended">Suspended</option>
        <option value="unverified">Unverified</option>
      </select>
    </div>
  </div>
  <p class="customer-results" id="customerResults" aria-live="polite">Showing <?php echo (int) count($customers); ?> of <?php echo (int) count($customers); ?></p>
  <p class="ob-notice--error" id="customerFeedback" role="alert" hidden></p>
  <div class="ob-table-wrap">
    <table class="ob-table">
      <caption class="sr-only">Customer accounts</caption>
      <thead><tr><th scope="col">Customer</th><th scope="col">Email</th><th scope="col">Verification</th><th scope="col">Account status</th><th scope="col">Orders</th><th scope="col">Joined</th><th scope="col">Access</th></tr></thead>
      <tbody id="customerRows">
      <?php foreach ($customers as $customer): ?>
        <?php
          $fullName = trim($customer['first_name'] . ' ' . $customer['last_name']);
          $searchText = strtolower($fullName . ' ' . $customer['email']);
          $filterStatus = (int) $customer['email_verified'] === 0 ? 'unverified' : strtolower((string) $customer['account_status']);
          $nextStatus = $customer['account_status'] === 'active' ? 'suspended' : 'active';
          $actionLabel = $customer['account_status'] === 'active' ? 'Suspend' : 'Restore';
          $actionAriaLabel = $actionLabel . ' ' . $fullName;
        ?>
        <tr data-customer-row data-search="<?php echo adminHtml($searchText); ?>" data-filter-status="<?php echo adminHtml($filterStatus); ?>">
          <td><?php echo adminHtml($fullName); ?></td>
          <td><?php echo adminHtml($customer['email']); ?></td>
          <td><span class="<?php echo (int) $customer['email_verified'] ? 'ob-badge ob-badge--success' : 'ob-badge ob-badge--neutral'; ?>"><?php echo (int) $customer['email_verified'] ? 'Verified' : 'Unverified'; ?></span></td>
          <td><span class="<?php echo $customer['account_status'] === 'suspended' ? 'ob-badge ob-badge--danger' : 'ob-badge ob-badge--success'; ?>" data-account-status><?php echo adminHtml(ucfirst($customer['account_status'])); ?></span></td>
          <td><?php echo (int) $customer['order_count']; ?></td>
          <td><?php echo adminHtml(date('M j, Y', strtotime($customer['created_at']))); ?></td>
          <td><button class="ob-btn <?php echo $customer['account_status'] === 'active' ? 'ob-btn--danger' : 'ob-btn--secondary'; ?>" type="button" data-customer-id="<?php echo (int) $customer['id']; ?>" data-next-status="<?php echo adminHtml($nextStatus); ?>" data-full-name="<?php echo adminHtml($fullName); ?>" aria-label="<?php echo adminHtml($actionAriaLabel); ?>"><?php echo adminHtml($actionLabel); ?></button></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$customers): ?><tr><td colspan="7"><p class="ob-empty">No customer accounts yet.</p></td></tr><?php endif; ?>
      <?php if ($customers): ?><tr id="customerFilterEmpty" hidden><td colspan="7"><p class="ob-empty">No customers match your filters.</p></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</main>
<dialog class="ob-suspend-dialog" id="suspendDialog" aria-labelledby="suspendDialogTitle">
  <form method="dialog">
    <h2 id="suspendDialogTitle">Suspend customer</h2>
    <p id="suspendDialogName"></p>
    <div class="ob-suspend-dialog-actions">
      <button class="ob-btn ob-btn--secondary" type="button" id="suspendCancel">Cancel</button>
      <button class="ob-btn ob-btn--danger" type="button" id="suspendConfirm">Suspend</button>
    </div>
  </form>
</dialog>
<script>
(function(){
  var csrfToken = <?php echo json_encode($_SESSION['admin_csrf_token']); ?>;
  var feedback = document.getElementById('customerFeedback');
  var searchInput = document.getElementById('customerSearch');
  var statusFilter = document.getElementById('customerStatusFilter');
  var results = document.getElementById('customerResults');
  var filterEmpty = document.getElementById('customerFilterEmpty');
  var dialog = document.getElementById('suspendDialog');
  var dialogName = document.getElementById('suspendDialogName');
  var suspendTrigger = null;
  var cancelButton = document.getElementById('suspendCancel');
  var confirmButton = document.getElementById('suspendConfirm');

  function updateFilters(){
    var query = searchInput.value.trim().toLowerCase();
    var selectedStatus = statusFilter.value;
    var visibleCount = 0;
    var rowCount = 0;
    document.querySelectorAll('[data-customer-row]').forEach(function(row){
      rowCount++;
      var matchesSearch = row.dataset.search.indexOf(query) !== -1;
      var matchesStatus = selectedStatus === 'all' || row.dataset.filterStatus === selectedStatus;
      var visible = matchesSearch && matchesStatus;
      row.hidden = !visible;
      if (visible) visibleCount++;
    });
    results.textContent = 'Showing ' + visibleCount + ' of ' + rowCount;
    if (filterEmpty) filterEmpty.hidden = visibleCount !== 0 || rowCount === 0;
  }

  searchInput.addEventListener('input', updateFilters);
  statusFilter.addEventListener('change', updateFilters);
  updateFilters();

  cancelButton.addEventListener('click', function(){
    dialog.close();
  });

  dialog.addEventListener('close', function(){
    if (suspendTrigger) {
      suspendTrigger.focus();
      suspendTrigger = null;
    }
  });

  function updateCustomer(button){
    var fullName = button.dataset.fullName;
    var nextStatus = button.dataset.nextStatus;
    button.setAttribute('aria-busy','true');
    button.disabled = true;
    feedback.hidden = true;
    feedback.textContent = '';
    fetch('../BackEnd-Auth/admin-customer-action.php', {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body:JSON.stringify({csrf_token:csrfToken, user_id:button.dataset.customerId, account_status:nextStatus})
    }).then(function(response){
      return response.json().then(function(data){
        if (!response.ok || !data.ok) throw new Error(data.message || 'Unable to update customer access.');
        var row = button.closest('[data-customer-row]');
        var status = row.querySelector('[data-account-status]');
        var accountStatus = data.account_status === 'active' ? 'active' : 'suspended';
        status.textContent = accountStatus === 'active' ? 'Active' : 'Suspended';
        status.className = 'ob-badge ' + (accountStatus === 'suspended' ? 'ob-badge--danger' : 'ob-badge--success');
        button.dataset.nextStatus = accountStatus === 'active' ? 'suspended' : 'active';
        button.textContent = accountStatus === 'active' ? 'Suspend' : 'Restore';
        button.className = 'ob-btn ' + (accountStatus === 'active' ? 'ob-btn--danger' : 'ob-btn--secondary');
        button.setAttribute('aria-label', (accountStatus === 'active' ? 'Suspend ' : 'Restore ') + fullName);
        var verificationBadge = row.querySelector('.ob-badge--neutral');
        row.dataset.filterStatus = verificationBadge ? 'unverified' : accountStatus;
        updateFilters();
      });
    }).catch(function(error){
      feedback.textContent = error.message;
      feedback.hidden = false;
    }).finally(function(){
      button.removeAttribute('aria-busy');
      button.disabled = false;
    });
  }

  document.getElementById('customerRows').addEventListener('click', function(event){
    var button = event.target.closest('[data-customer-id]');
    if (!button) return;
    if (button.dataset.nextStatus === 'suspended') {
      suspendTrigger = button;
      dialogName.textContent = 'Suspend ' + button.dataset.fullName + '?';
      dialog.showModal();
      confirmButton.focus();
      return;
    }
    updateCustomer(button);
  });

  confirmButton.addEventListener('click', function(){
    if (!suspendTrigger) return;
    var button = suspendTrigger;
    dialog.close();
    updateCustomer(button);
  });
})();
</script>
</body>
</html>
