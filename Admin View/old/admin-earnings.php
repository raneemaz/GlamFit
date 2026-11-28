<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . "/../glamfit_connection.php";

if (!isset($_SESSION['admin_id'])) {
  header("Location: admin-login.php");
  exit();
}

$admin_id = (int)$_SESSION['admin_id'];

$stmt_admin = mysqli_prepare($con, "SELECT * FROM admin WHERE admin_id = ?");
mysqli_stmt_bind_param($stmt_admin, "i", $admin_id);
mysqli_stmt_execute($stmt_admin);
$admin_res = mysqli_stmt_get_result($stmt_admin);
$admin = mysqli_fetch_assoc($admin_res);
mysqli_stmt_close($stmt_admin);

if (!$admin) {
  session_destroy();
  header("Location: admin-login.php");
  exit();
}

$selected_month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$selected_year  = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

if ($selected_month < 1) $selected_month = 1;
if ($selected_month > 12) $selected_month = 12;
if ($selected_year < 2000) $selected_year = (int)date('Y');
if ($selected_year > 2100) $selected_year = (int)date('Y');

$range_start = sprintf('%04d-%02d-01 00:00:00', $selected_year, $selected_month);
$range_end   = date('Y-m-d H:i:s', strtotime(substr($range_start, 0, 10) . ' +1 month'));
$month_name  = date('F', strtotime($range_start));

function gfSum(mysqli $con, string $sql, string $types, array $params): float {
  $stmt = mysqli_prepare($con, $sql);
  if (!$stmt) return 0.0;
  mysqli_stmt_bind_param($stmt, $types, ...$params);
  mysqli_stmt_execute($stmt);
  $res = mysqli_stmt_get_result($stmt);
  $row = $res ? mysqli_fetch_assoc($res) : null;
  mysqli_stmt_close($stmt);
  return $row && isset($row['total']) ? (float)$row['total'] : 0.0;
}

$bookings_revenue = gfSum(
  $con,
  "SELECT COALESCE(SUM(c.price),0) AS total
   FROM bookings b
   JOIN class c ON c.class_id = b.class_id
   WHERE b.status = 'paid'
     AND b.created_at >= ?
     AND b.created_at < ?",
  "ss",
  [$range_start, $range_end]
);

$memberships_revenue = gfSum(
  $con,
  "SELECT COALESCE(SUM(price),0) AS total
   FROM memberships
   WHERE status <> 'cancelled'
     AND starts_at >= ?
     AND starts_at < ?",
  "ss",
  [$range_start, $range_end]
);

$monthly_revenue = $bookings_revenue + $memberships_revenue;

$total_expenses = gfSum(
  $con,
  "SELECT COALESCE(SUM(amount),0) AS total
   FROM expense
   WHERE expense_date >= ?
     AND expense_date < ?",
  "ss",
  [substr($range_start, 0, 10), substr($range_end, 0, 10)]
);

$admin_earnings = $monthly_revenue * 0.20;
$instructors_earnings = $monthly_revenue * 0.40;
$net_profit = $monthly_revenue - $total_expenses - $admin_earnings - $instructors_earnings;

$expenses = [];
$stmt_exp = mysqli_prepare(
  $con,
  "SELECT expense_name, category, amount, expense_date, notes
   FROM expense
   WHERE expense_date >= ?
     AND expense_date < ?
   ORDER BY expense_date DESC, expense_id DESC"
);
mysqli_stmt_bind_param($stmt_exp, "ss", substr($range_start, 0, 10), substr($range_end, 0, 10));
mysqli_stmt_execute($stmt_exp);
$res_exp = mysqli_stmt_get_result($stmt_exp);
while ($res_exp && ($row = mysqli_fetch_assoc($res_exp))) $expenses[] = $row;
mysqli_stmt_close($stmt_exp);

function money(float $v): string { return '$' . number_format($v, 0); }

$months = [
  1=>"January",2=>"February",3=>"March",4=>"April",5=>"May",6=>"June",
  7=>"July",8=>"August",9=>"September",10=>"October",11=>"November",12=>"December"
];
$years = [];
$cy = (int)date('Y');
for ($y = $cy - 5; $y <= $cy + 1; $y++) $years[] = $y;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>GlamFit | Financial Management</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root{
      --bg-main:#050505;
      --bg-content:#090909;
      --card-bg:#111111;
      --border-soft:#242424;
      --text-main:#ffffff;
      --text-muted:#b3b3b3;
      --accent:#ff0000;
      --radius-large:28px;
      --radius-medium:20px;
    }
    *{box-sizing:border-box;margin:0;padding:0}
    html,body{height:100%}
    body{
      font-family:"Inter",system-ui,-apple-system,BlinkMacSystemFont,sans-serif;
      background:var(--bg-main);
      color:var(--text-main);
      overflow:hidden;
    }

    .layout{display:flex;height:100vh;width:100%}

    .sidebar{
      width:100px;background:#000;height:100vh;position:fixed;inset:0 auto 0 0;
      display:flex;flex-direction:column;align-items:center;padding:22px 0;
      border-right:1px solid #0f0f0f;z-index:5;
    }
    .brand{width:100%;display:flex;flex-direction:column;align-items:center;gap:2px;margin-bottom:22px;user-select:none}
    .brand .glam{font-size:26px;letter-spacing:2px;color:#cfcfcf;font-weight:300;line-height:1}
    .brand .fit{font-size:26px;letter-spacing:2px;color:var(--accent);font-weight:300;line-height:1}

    .side-icons{display:flex;flex-direction:column;align-items:center;gap:22px;margin-top:8px;flex:1}
    .side-btn{
      width:44px;height:44px;border-radius:14px;display:grid;place-items:center;color:#8c8c8c;
      border:1px solid transparent;background:transparent;cursor:pointer;transition:.2s ease;
    }
    .side-btn:hover{color:#fff;border-color:#191919;background:#0b0b0b}
    .side-btn.active{color:#fff;border-color:#1f1f1f;background:#0d0d0d;box-shadow:0 0 0 1px rgba(255,0,0,.25) inset}
    .side-dot{width:10px;height:10px;border-radius:50%;background:#333}

    .content{
      margin-left:100px;width:calc(100% - 100px);height:100vh;overflow:auto;padding:34px 44px 44px;
    }
    .content::-webkit-scrollbar{width:0;height:0}
    .content{scrollbar-width:none}

    .topbar{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;margin-bottom:18px}
    h1{font-size:42px;letter-spacing:.2px;font-weight:800;margin-top:8px}

    .top-actions{display:flex;align-items:center;gap:12px;margin-top:6px;flex-wrap:wrap;justify-content:flex-end}

    .btn-main{
      display:inline-flex;align-items:center;gap:10px;padding:10px 14px;border-radius:12px;
      background:var(--accent);color:#fff;border:none;font-weight:700;cursor:pointer;text-decoration:none;
    }
    .btn-main .arrow{width:22px;height:22px;border-radius:999px;background:rgba(0,0,0,.25);display:grid;place-items:center;font-weight:900;line-height:1}

    .filters{display:flex;gap:10px;align-items:center;background:#070707;border:1px solid #151515;border-radius:14px;padding:8px 10px}
    .select{position:relative;display:flex;align-items:center;gap:8px}
    .select select{
      appearance:none;-webkit-appearance:none;-moz-appearance:none;
      background:#0b0b0b;color:#fff;border:1px solid #1d1d1d;border-radius:12px;
      padding:10px 38px 10px 12px;outline:none;font-weight:600;cursor:pointer;min-width:140px;
    }
    .select select:focus{border-color:rgba(255,0,0,.55);box-shadow:0 0 0 3px rgba(255,0,0,.12)}
    .select .caret{position:absolute;right:12px;pointer-events:none;color:#bdbdbd;font-size:14px}

    .cards{display:grid;grid-template-columns:repeat(3, minmax(0, 1fr));gap:20px;margin-top:18px}
    .card{
      background:linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.02));
      border:1px solid #151515;border-radius:var(--radius-large);padding:26px 28px;
      box-shadow:0 18px 60px rgba(0,0,0,.45);min-height:138px;
      display:flex;flex-direction:column;justify-content:center;text-align:center;
    }
    .card .label{color:#e6e6e6;font-weight:500;font-size:18px;margin-bottom:14px}
    .card .value{font-size:46px;font-weight:800;letter-spacing:.4px}

    .cards.two{grid-template-columns:repeat(2, minmax(0, 1fr));max-width:860px;margin-top:18px}

    .section{margin-top:42px}
    .section-title{display:flex;align-items:center;gap:14px;margin-bottom:18px;flex-wrap:wrap}
    .section-title h2{font-size:40px;font-weight:900;letter-spacing:.2px}
    .section-title .dot{width:6px;height:6px;border-radius:999px;background:#5a5a5a}
    .section-title .month{font-size:22px;color:#d7d7d7;font-weight:500}

    .table-wrap{
      background:linear-gradient(180deg, rgba(255,255,255,.03), rgba(255,255,255,.015));
      border:1px solid #141414;border-radius:22px;overflow:hidden;box-shadow:0 18px 60px rgba(0,0,0,.5);
    }
    .table-scroll{overflow:auto}
    .table-scroll::-webkit-scrollbar{width:0;height:0}
    .table-scroll{scrollbar-width:none}

    table{width:100%;border-collapse:separate;border-spacing:0;min-width:860px}
    thead th{
      text-align:left;padding:18px 18px;font-size:18px;color:#f2f2f2;
      background:rgba(255,255,255,.04);border-bottom:1px solid #1a1a1a;font-weight:800;
    }
    tbody td{padding:18px 18px;border-bottom:1px solid #141414;color:#eaeaea;font-weight:500;font-size:18px}
    tbody tr:hover td{background:rgba(255,255,255,.02)}
    tbody tr:last-child td{border-bottom:none}
    .muted{color:var(--text-muted);font-weight:500}
    .amount{font-weight:800;letter-spacing:.2px}
    .empty{padding:26px 18px;color:#bdbdbd;font-weight:600}

    @media (max-width: 1200px){.cards{grid-template-columns:repeat(2, minmax(0, 1fr))}}
    @media (max-width: 860px){
      .content{padding:26px 18px 30px}
      h1{font-size:34px}
      .cards{grid-template-columns:1fr}
      .cards.two{grid-template-columns:1fr;max-width:none}
      table{min-width:720px}
    }
  </style>
</head>
<body>
  <div class="layout">
    <aside class="sidebar">
      <div class="brand">
        <div class="glam">GLAM</div>
        <div class="fit">FIT</div>
      </div>
      <div class="side-icons">
        <button class="side-btn" type="button"><span class="side-dot"></span></button>
        <button class="side-btn" type="button"><span class="side-dot"></span></button>
        <button class="side-btn" type="button"><span class="side-dot"></span></button>
        <button class="side-btn" type="button"><span class="side-dot"></span></button>
        <button class="side-btn" type="button"><span class="side-dot"></span></button>
        <button class="side-btn active" type="button"><span class="side-dot" style="background:#fff"></span></button>
      </div>
    </aside>

    <main class="content">
      <div class="topbar">
        <h1>Financial Management</h1>

        <div class="top-actions">
          <form class="filters" method="GET" id="filterForm">
            <div class="select">
              <select name="month" id="monthSelect">
                <?php foreach ($months as $mnum => $mname): ?>
                  <option value="<?= (int)$mnum ?>" <?= $mnum === $selected_month ? 'selected' : '' ?>>
                    <?= htmlspecialchars($mname) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <span class="caret">▼</span>
            </div>

            <div class="select">
              <select name="year" id="yearSelect">
                <?php foreach ($years as $y): ?>
                  <option value="<?= (int)$y ?>" <?= $y === $selected_year ? 'selected' : '' ?>>
                    <?= (int)$y ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <span class="caret">▼</span>
            </div>
          </form>

          <a class="btn-main" href="../index.php">
            Main Website
            <span class="arrow">›</span>
          </a>
        </div>
      </div>

      <section class="cards">
        <div class="card">
          <div class="label">Monthly Revenue</div>
          <div class="value"><?= money($monthly_revenue) ?></div>
        </div>

        <div class="card">
          <div class="label">Admin Earnings (20%)</div>
          <div class="value"><?= money($admin_earnings) ?></div>
        </div>

        <div class="card">
          <div class="label">Instructors Earnings (40%)</div>
          <div class="value"><?= money($instructors_earnings) ?></div>
        </div>
      </section>

      <section class="cards two">
        <div class="card">
          <div class="label">Expenses</div>
          <div class="value"><?= money($total_expenses) ?></div>
        </div>

        <div class="card">
          <div class="label">Net Profit</div>
          <div class="value"><?= money($net_profit) ?></div>
        </div>
      </section>

      <section class="section">
        <div class="section-title">
          <h2>Expenses</h2>
          <span class="dot"></span>
          <span class="month"><?= htmlspecialchars($month_name) ?></span>
        </div>

        <div class="table-wrap">
          <div class="table-scroll">
            <table>
              <thead>
                <tr>
                  <th>Expenses</th>
                  <th>Category</th>
                  <th>Amount</th>
                  <th>Date</th>
                  <th>Notes</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($expenses)): ?>
                  <tr><td class="empty" colspan="5">No expenses found for this month.</td></tr>
                <?php else: ?>
                  <?php foreach ($expenses as $e): ?>
                    <tr>
                      <td><?= htmlspecialchars((string)$e['expense_name']) ?></td>
                      <td class="muted"><?= htmlspecialchars((string)$e['category']) ?></td>
                      <td class="amount">$<?= number_format((float)$e['amount'], 0) ?></td>
                      <td class="muted"><?= htmlspecialchars((string)$e['expense_date']) ?></td>
                      <td class="muted"><?= htmlspecialchars((string)($e['notes'] ?? '')) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </main>
  </div>

  <script>
    const form = document.getElementById('filterForm');
    document.getElementById('monthSelect').addEventListener('change', () => form.submit());
    document.getElementById('yearSelect').addEventListener('change', () => form.submit());
  </script>
</body>
</html>
