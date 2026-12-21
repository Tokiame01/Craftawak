<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Auth;
use App\Core\Security;

$repo = repo();
$admin = Auth::requireAdmin($repo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();
    $memberId = (int)($_POST['member_id'] ?? 0);
    $status = trim((string)($_POST['status'] ?? ''));
    try {
        $repo->updateMemberStatus($memberId, $status, (int)$admin['id']);
        Security::flash('success', 'Member account status updated and logged.');
    } catch (\DomainException $ex) {
        Security::flash('error', $ex->getMessage());
    }
    Security::redirect('admin_members.php?' . http_build_query($_GET));
}

$filters = [
    'q'      => trim((string)($_GET['q'] ?? '')),
    'state'  => trim((string)($_GET['state'] ?? '')),
    'status' => trim((string)($_GET['status'] ?? '')),
];
$members = $repo->listMembers($filters);

render('admin/members', [
    'title'   => 'Registered Members',
    'members' => $members,
    'filters' => $filters,
]);
