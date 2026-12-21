<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Auth;

$repo = repo();
Auth::requireAdmin($repo);

$actionType = trim((string)($_GET['action_type'] ?? ''));
$logs = $repo->listAuditLogs(['action_type' => $actionType]);

render('admin/audit', [
    'title'      => 'Admin Audit Log',
    'logs'       => $logs,
    'actionType' => $actionType,
]);
