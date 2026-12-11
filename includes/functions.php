<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/* ---------- Output / URL helpers ---------- */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function money($n): string { return CURRENCY . number_format((float)$n, 2); }
function money0($n): string { return CURRENCY . number_format((float)$n, 0); }
function img(?string $u): string { return $u ?: 'https://picsum.photos/seed/default/800/520'; }

/* ---------- Flash messages ---------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function flash_render(): string
{
    if (empty($_SESSION['flash'])) return '';
    $out = '';
    foreach ($_SESSION['flash'] as $f) {
        $t = in_array($f['type'], ['success', 'danger', 'warning', 'info'], true) ? $f['type'] : 'info';
        $out .= '<div class="alert alert-' . $t . ' alert-dismissible fade show shadow-sm" role="alert">'
              . e($f['msg']) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">'; }
function csrf_verify(): void
{
    $t = $_POST['csrf_token'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419);
        flash('danger', 'Security token expired. Please try again.');
        back();
    }
}
/** Redirect to the previous page on this site (same host only), else the fallback. */
function back(string $fallback = 'index.php'): never
{
    $ref = parse_url($_SERVER['HTTP_REFERER'] ?? '');
    $myHost = explode(':', $_SERVER['HTTP_HOST'] ?? '')[0];
    if ($ref && !empty($ref['host']) && $ref['host'] === $myHost) {
        $path = ($ref['path'] ?? '/') . (isset($ref['query']) ? '?' . $ref['query'] : '');
        header('Location: ' . $path);
        exit;
    }
    redirect($fallback);
}
function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('index.php'); }
    csrf_verify();
}

/* ---------- Auth ---------- */
function is_logged_in(): bool { return !empty($_SESSION['user']); }
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function is_admin(): bool { return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'admin'; }

function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['intended'] = ltrim(preg_replace('#^' . preg_quote(BASE_URL, '#') . '#', '', $_SERVER['REQUEST_URI']), '/');
        flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
}
function require_admin(): void
{
    if (!is_logged_in()) { require_login(); }
    if (!is_admin()) {
        http_response_code(403);
        flash('danger', 'Access denied. Administrator area.');
        redirect('index.php');
    }
}
function login_user(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['full_name'], 'email' => $u['email'], 'role' => $u['role']];
}

/* ---------- Validation / sanitising ---------- */
function post(string $k, string $d = ''): string { return trim((string)($_POST[$k] ?? $d)); }
function valid_email(string $e): bool { return (bool)filter_var($e, FILTER_VALIDATE_EMAIL) && strlen($e) <= 150; }
function valid_url_or_empty(string $u): bool { return $u === '' || (bool)filter_var($u, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $u); }

/* ---------- Domain queries ---------- */
/** Campaign list with confirmed raised amount and donor count. */
function campaigns_with_progress(string $where = '1=1', array $params = [], string $order = 'c.created_at DESC', ?int $limit = null): array
{
    $sql = "SELECT c.*, COALESCE(SUM(CASE WHEN d.status='confirmed' THEN d.amount END),0) AS raised,
                   COUNT(DISTINCT CASE WHEN d.status='confirmed' THEN d.user_id END) AS donors
            FROM campaigns c LEFT JOIN donations d ON d.campaign_id = c.id
            WHERE $where GROUP BY c.id ORDER BY $order" . ($limit ? " LIMIT " . (int)$limit : '');
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}
function campaign_percent(array $c): int
{
    return $c['target_amount'] > 0 ? (int)min(100, floor($c['raised'] / $c['target_amount'] * 100)) : 0;
}
function giveaways_with_counts(string $where = '1=1', array $params = [], string $order = 'g.deadline ASC', ?int $limit = null): array
{
    $sql = "SELECT g.*, COUNT(e.id) AS entries_count,
                   (SELECT u.full_name FROM giveaway_entries we JOIN users u ON u.id = we.user_id WHERE we.id = g.winner_entry_id) AS winner_name
            FROM giveaways g LEFT JOIN giveaway_entries e ON e.giveaway_id = g.id
            WHERE $where GROUP BY g.id ORDER BY $order" . ($limit ? " LIMIT " . (int)$limit : '');
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}
function giveaway_is_open(array $g): bool { return $g['status'] === 'active' && strtotime($g['deadline']) > time(); }

function site_stats(): array
{
    $p = db();
    return [
        'total_donated'    => (float)$p->query("SELECT COALESCE(SUM(amount),0) FROM donations WHERE status='confirmed'")->fetchColumn(),
        'donors'           => (int)$p->query("SELECT COUNT(DISTINCT user_id) FROM donations WHERE status='confirmed'")->fetchColumn(),
        'active_campaigns' => (int)$p->query("SELECT COUNT(*) FROM campaigns WHERE status='active'")->fetchColumn(),
        'active_giveaways' => (int)$p->query("SELECT COUNT(*) FROM giveaways WHERE status='active' AND deadline > NOW()")->fetchColumn(),
        'users'            => (int)$p->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'entries'          => (int)$p->query("SELECT COUNT(*) FROM giveaway_entries")->fetchColumn(),
        'pending'          => (int)$p->query("SELECT COUNT(*) FROM donations WHERE status='pending'")->fetchColumn(),
        'unread'           => (int)$p->query("SELECT COUNT(*) FROM contact_messages WHERE is_read=0")->fetchColumn(),
    ];
}
