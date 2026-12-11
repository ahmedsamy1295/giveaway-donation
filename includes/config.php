<?php
/**
 * Application configuration.
 * Default XAMPP MySQL credentials: user "root", empty password.
 */
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'giveaway_donation');
define('DB_USER', 'root');
define('DB_PASS', '');

define('SITE_NAME', 'GiveHope');
define('CURRENCY', '$');

/**
 * Base URL path of the project (folder name inside htdocs).
 * Auto-detected so the project works even if the folder is renamed.
 */
$__root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$__doc  = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
define('BASE_URL', rtrim(str_replace($__doc, '', $__root), '/'));

/**
 * DEMO DONATION MODE
 * No payment gateway is configured. Donations are therefore DEMO donations:
 * no money is charged, and the UI says so clearly.
 *   true  -> demo donations are confirmed instantly (progress bars update at once)
 *   false -> donations stay "pending" until an admin confirms them (manual workflow)
 */
define('DONATION_AUTO_CONFIRM', true);
define('MIN_DONATION', 1);
define('MAX_DONATION', 100000);

date_default_timezone_set('Africa/Cairo');
