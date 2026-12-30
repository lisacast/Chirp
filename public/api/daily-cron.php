<?php
// Run every 10 minutes by the hosting plan's free scheduled job (SiteGround Site Tools > Devs > Cron Jobs):
//   php /path/to/public_html/api/daily-cron.php
// Sends the daily inspiration emails, the morning summary and any alerts on time, even when nobody visits.
// Can't be opened from the web (command line only, and api/.htaccess blocks it too).
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && isset($_SERVER['REMOTE_ADDR'])) { http_response_code(404); exit; }
require_once __DIR__ . '/alerts-lib.php';
alertsTick('cron');
