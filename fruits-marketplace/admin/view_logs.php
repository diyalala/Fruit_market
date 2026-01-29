<?php
require_once '../includes/init.php';
requireRole('admin');
checkPasswordExpiry();

$log_type = $_GET['type'] ?? 'audit';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 50;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

if ($log_type === 'audit') {
    $query = "SELECT al.*, u.username, u.role FROM audit_logs al LEFT JOIN users u ON al.user_id = u.id WHERE 1=1";
    $count_query = "SELECT COUNT(*) as total FROM audit_logs al WHERE 1=1";
} else {
    $query = "SELECT * FROM security_logs WHERE 1=1";
    $count_query = "SELECT COUNT(*) as total FROM security_logs WHERE 1=1";
}

$params = [];
$types = '';

if ($search) {
    if ($log_type === 'audit') {
        $query .= " AND (al.event_type LIKE ? OR u.username LIKE ? OR al.ip_address LIKE ?)";
        $count_query .= " AND (al.event_type LIKE ? OR EXISTS (SELECT 1 FROM users u WHERE u.id = al.user_id AND u.username LIKE ?) OR al.ip_address LIKE ?)";
    } else {
        $query .= " AND (event_type LIKE ? OR ip_address LIKE ? OR details LIKE ?)";
        $count_query .= " AND (event_type LIKE ? OR ip_address LIKE ? OR details LIKE ?)";
    }
    $search_term = "%$search%";
    if ($log_type === 'audit') {
        $params = array_merge($params, [$search_term, $search_term, $search_term]);
        $types .= 'sss';
    } else {
        $params = array_merge($params, [$search_term, $search_term, $search_term]);
        $types .= 'sss';
    }
}

if ($date_from) {
    $query .= " AND DATE(al.created_at) >= ?";
    $count_query .= " AND DATE(created_at) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if ($date_to) {
    $query .= " AND DATE(al.created_at) <= ?";
    $count_query .= " AND DATE(created_at) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

$query .= " ORDER BY al.created_at DESC LIMIT ? OFFSET ?";
$params_count = $params;
$params = array_merge($params, [$limit, $offset]);
$types .= 'ii';

// Get total count
$stmt = db_prepare($count_query);
if (!empty($params_count)) {
    $stmt->execute($params_count);
} else {
    $stmt->execute();
}
$total_result = $stmt->fetch();
$total_logs = $total_result['total'];
$total_pages = ceil($total_logs / $limit);

// Get logs
$stmt = db_prepare($query);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Get log statistics
$stmt = db_prepare("
    SELECT 
        COUNT(*) as total_logs,
        COUNT(DISTINCT ip_address) as unique_ips,
        COUNT(CASE WHEN event_type = 'failed_login' THEN 1 END) as failed_logins,
        COUNT(CASE WHEN event_type = 'successful_login' THEN 1 END) as successful_logins
    FROM security_logs 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
");
$stmt->execute();
$stats = $stmt->fetch();

$page_title = "System Logs";
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-container">
  <?php include '../includes/admin_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
      <h1>System Logs</h1>
      <div class="header-actions">
        <button class="btn btn-outline" onclick="exportLogs()">Export Logs</button>
      </div>
    </header>

    <!-- Log Type Tabs -->
    <div class="tabs">
      <a href="?type=audit" class="tab <?= $log_type === 'audit' ? 'active' : '' ?>">Audit Logs</a>
      <a href="?type=security" class="tab <?= $log_type === 'security' ? 'active' : '' ?>">Security Logs</a>
    </div>

    <!-- Filters -->
    <div class="filters-card">
      <form method="GET" class="filter-form">
        <input type="hidden" name="type" value="<?= $log_type ?>">

        <div class="filter-grid">
          <div class="form-group">
            <input type="text" name="search" placeholder="Search logs..." value="<?= htmlspecialchars($search) ?>">
          </div>

          <div class="form-group">
            <input type="date" name="date_from" placeholder="From Date" value="<?= htmlspecialchars($date_from) ?>">
          </div>

          <div class="form-group">
            <input type="date" name="date_to" placeholder="To Date" value="<?= htmlspecialchars($date_to) ?>">
          </div>

          <div class="form-group">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="view_logs.php?type=<?= $log_type ?>" class="btn btn-outline">Reset</a>
          </div>
        </div>
      </form>
    </div>

    <!-- Log Statistics -->
    <div class="stats-grid compact">
      <div class="stat-card">
        <div class="stat-icon">📊</div>
        <div class="stat-info">
          <h3>Total Logs</h3>
          <p class="stat-number"><?= number_format($total_logs) ?></p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">🔒</div>
        <div class="stat-info">
          <h3>Failed Logins (7d)</h3>
          <p class="stat-number"><?= $stats['failed_logins'] ?? 0 ?></p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">✅</div>
        <div class="stat-info">
          <h3>Successful Logins (7d)</h3>
          <p class="stat-number"><?= $stats['successful_logins'] ?? 0 ?></p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon">🌐</div>
        <div class="stat-info">
          <h3>Unique IPs (7d)</h3>
          <p class="stat-number"><?= $stats['unique_ips'] ?? 0 ?></p>
        </div>
      </div>
    </div>

    <!-- Logs Table -->
    <div class="table-card">
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <?php if ($log_type === 'audit'): ?>
            <tr>
              <th>ID</th>
              <th>Timestamp</th>
              <th>User</th>
              <th>Event Type</th>
              <th>IP Address</th>
              <th>Details</th>
              <th>Actions</th>
            </tr>
            <?php else: ?>
            <tr>
              <th>ID</th>
              <th>Timestamp</th>
              <th>Event Type</th>
              <th>User</th>
              <th>IP Address</th>
              <th>Details</th>
            </tr>
            <?php endif; ?>
          </thead>
          <tbody>
            <?php foreach ($logs as $log): ?>
            <tr>
              <td><?= $log['id'] ?></td>
              <td>
                <div class="timestamp">
                  <?= date('Y-m-d', strtotime($log['created_at'])) ?>
                  <small><?= date('H:i:s', strtotime($log['created_at'])) ?></small>
                </div>
              </td>

              <?php if ($log_type === 'audit'): ?>
              <td>
                <?php if ($log['user_id']): ?>
                <div class="user-cell small">
                  <span class="role-badge role-<?= $log['role'] ?? 'unknown' ?>">
                    <?= $log['username'] ?? 'User ' . $log['user_id'] ?>
                  </span>
                </div>
                <?php else: ?>
                <span class="text-muted">System</span>
                <?php endif; ?>
              </td>
              <td>
                <span class="event-badge"><?= htmlspecialchars($log['event_type']) ?></span>
              </td>
              <td>
                <code><?= htmlspecialchars($log['ip_address']) ?></code>
              </td>
              <td>
                <?php 
                                    $metadata = json_decode($log['metadata'] ?? '{}', true);
                                    echo htmlspecialchars(substr(json_encode($metadata), 0, 100));
                                    if (strlen($log['metadata'] ?? '') > 100) echo '...';
                                    ?>
              </td>
              <td>
                <button onclick="viewLogDetails(<?= $log['id'] ?>, 'audit')"
                  class="btn btn-small btn-outline">View</button>
              </td>
              <?php else: ?>
              <td>
                <span class="event-badge event-<?= $log['event_type'] ?>">
                  <?= htmlspecialchars(str_replace('_', ' ', $log['event_type'])) ?>
                </span>
              </td>
              <td>
                <?php if ($log['user_id']): ?>
                <div class="user-cell small">
                  <?php 
                                            $stmt = db_prepare("SELECT username FROM users WHERE id = ?");
                                            $stmt->execute([$log['user_id']]);
                                            $user = $stmt->fetch();
                                            ?>
                  <?= $user ? htmlspecialchars($user['username']) : 'User ' . $log['user_id'] ?>
                </div>
                <?php else: ?>
                <span class="text-muted">N/A</span>
                <?php endif; ?>
              </td>
              <td>
                <code><?= htmlspecialchars($log['ip_address']) ?></code>
              </td>
              <td>
                <?= htmlspecialchars(substr($log['details'], 0, 100)) ?>
                <?php if (strlen($log['details']) > 100): ?>...<?php endif; ?>
              </td>
              <?php endif; ?>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <?php if ($total_pages > 1): ?>
      <div class="pagination">
        <?php if ($page > 1): ?>
        <a href="?type=<?= $log_type ?>&page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>"
          class="page-link">Previous</a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <?php if ($i == 1 || $i == $total_pages || ($i >= $page-2 && $i <= $page+2)): ?>
        <a href="?type=<?= $log_type ?>&page=<?= $i ?>&search=<?= urlencode($search) ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>"
          class="page-link <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php elseif ($i == $page-3 || $i == $page+3): ?>
        <span class="page-dots">...</span>
        <?php endif; ?>
        <?php endfor; ?>

        <?php if ($page < $total_pages): ?>
        <a href="?type=<?= $log_type ?>&page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>"
          class="page-link">Next</a>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Log Maintenance -->
    <div class="card">
      <div class="card-header">
        <h3>Log Maintenance</h3>
      </div>
      <div class="card-body">
        <div class="maintenance-actions">
          <form method="POST" action="cleanup_logs.php" class="inline-form">
            <?= csrfField() ?>
            <input type="hidden" name="days" value="30">
            <button type="submit" class="btn btn-outline" onclick="return confirm('Delete logs older than 30 days?')">
              Clean Old Logs (30+ days)
            </button>
          </form>

          <form method="POST" action="export_logs.php" class="inline-form">
            <?= csrfField() ?>
            <input type="hidden" name="type" value="<?= $log_type ?>">
            <button type="submit" class="btn btn-outline">
              Export as CSV
            </button>
          </form>

          <button class="btn btn-danger" onclick="clearAllLogs()">
            Clear All Logs
          </button>
        </div>
      </div>
    </div>
  </main>
</div>

<!-- Log Details Modal -->
<div id="logDetailsModal" class="modal">
  <div class="modal-content large">
    <div class="modal-header">
      <h3>Log Details</h3>
      <button class="modal-close" onclick="closeLogModal()">&times;</button>
    </div>
    <div class="modal-body">
      <div id="logDetailsContent">
        Loading...
      </div>
    </div>
  </div>
</div>

<script>
function viewLogDetails(logId, logType) {
  fetch(`ajax/get_log_details.php?id=${logId}&type=${logType}`)
    .then(response => response.json())
    .then(data => {
      let html = '';

      if (logType === 'audit') {
        html = `
                    <div class="log-details">
                        <div class="detail-row">
                            <strong>Event ID:</strong> ${data.id}
                        </div>
                        <div class="detail-row">
                            <strong>Timestamp:</strong> ${data.created_at}
                        </div>
                        <div class="detail-row">
                            <strong>User:</strong> ${data.username || 'System'}
                        </div>
                        <div class="detail-row">
                            <strong>Event Type:</strong> <span class="event-badge">${data.event_type}</span>
                        </div>
                        <div class="detail-row">
                            <strong>IP Address:</strong> <code>${data.ip_address}</code>
                        </div>
                        <div class="detail-row">
                            <strong>User Agent:</strong> <small>${data.user_agent || 'N/A'}</small>
                        </div>
                        <div class="detail-row">
                            <strong>Metadata:</strong>
                            <pre>${JSON.stringify(JSON.parse(data.metadata || '{}'), null, 2)}</pre>
                        </div>
                    </div>
                `;
      } else {
        html = `
                    <div class="log-details">
                        <div class="detail-row">
                            <strong>Event ID:</strong> ${data.id}
                        </div>
                        <div class="detail-row">
                            <strong>Timestamp:</strong> ${data.created_at}
                        </div>
                        <div class="detail-row">
                            <strong>Event Type:</strong> <span class="event-badge event-${data.event_type}">${data.event_type.replace('_', ' ')}</span>
                        </div>
                        <div class="detail-row">
                            <strong>User:</strong> ${data.user_id || 'N/A'}
                        </div>
                        <div class="detail-row">
                            <strong>IP Address:</strong> <code>${data.ip_address}</code>
                        </div>
                        <div class="detail-row">
                            <strong>Details:</strong> ${data.details}
                        </div>
                    </div>
                `;
      }

      document.getElementById('logDetailsContent').innerHTML = html;
      document.getElementById('logDetailsModal').style.display = 'block';
    })
    .catch(error => {
      document.getElementById('logDetailsContent').innerHTML = 'Error loading log details';
    });
}

function closeLogModal() {
  document.getElementById('logDetailsModal').style.display = 'none';
}

function exportLogs() {
  window.location.href = `export_logs.php?type=${'<?= $log_type ?>'}&format=csv`;
}

function clearAllLogs() {
  if (confirm('Are you sure you want to clear all logs? This action cannot be undone.')) {
    fetch('clear_logs.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `csrf_token=${window.csrfToken}`
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          alert('Logs cleared successfully');
          location.reload();
        } else {
          alert('Failed to clear logs');
        }
      });
  }
}

// Close modal when clicking outside
window.onclick = function(event) {
  const modal = document.getElementById('logDetailsModal');
  if (event.target == modal) {
    closeLogModal();
  }
}
</script>
<?php include '../includes/footer.php'; ?>