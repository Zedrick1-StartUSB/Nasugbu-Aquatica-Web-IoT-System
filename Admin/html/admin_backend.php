<?php
require_once '../../global/auth.php';
if (empty($_SESSION['username']) || strtolower((string) ($_SESSION['role'] ?? '')) !== 'admin') {
    http_response_code(empty($_SESSION['username']) ? 401 : 403);
    exit('You do not have permission to manage accounts.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || (!isset($_POST['delete_account']) && !isset($_POST['reset_account_password']))) {
    http_response_code(405);
    exit('Unsupported request.');
}

$returnTo = (string) ($_POST['return_to'] ?? 'homepage.php');
if (!in_array($returnTo, ['homepage.php', 'inventory.php', 'device.php'], true)) {
    $returnTo = 'homepage.php';
}

if (empty($_SESSION['accounts_csrf']) || !hash_equals($_SESSION['accounts_csrf'], (string) ($_POST['csrf_token'] ?? ''))) {
    header('Location: ' . $returnTo . '?account_error=csrf#accountsModal');
    exit;
}

$accountId = filter_var($_POST['account_id'] ?? null, FILTER_VALIDATE_INT);
if ($accountId === false || $accountId === null || $accountId < 1) {
    header('Location: ' . $returnTo . '?account_error=invalid#accountsModal');
    exit;
}

require_once '../../api/config.php';
$dbConnection = $database->getConnection();

if (isset($_POST['reset_account_password'])) {
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    if ($newPassword === '' || $newPassword !== $confirmPassword) {
        header('Location: ' . $returnTo . '?account_error=password#accountsModal');
        exit;
    }

    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $resetStatement = $dbConnection->prepare('UPDATE users SET password = ? WHERE id = ?');
    if ($resetStatement->execute([$passwordHash, $accountId]) && $resetStatement->rowCount() === 1) {
        header('Location: ' . $returnTo . '?account_password_reset=1#accountsModal');
        exit;
    }

    header('Location: ' . $returnTo . '?account_error=password#accountsModal');
    exit;
}

$dbConnection->beginTransaction();
$adminAccountsResult = $dbConnection->query("SELECT id FROM users WHERE LOWER(role) = 'admin' FOR UPDATE");
$adminCount = count($adminAccountsResult->fetchAll());

$selectedAccountStatement = $dbConnection->prepare('SELECT role FROM users WHERE id = ? FOR UPDATE');
$selectedAccountStatement->execute([$accountId]);
$selectedAccount = $selectedAccountStatement->fetch();
if ($selectedAccount === false) {
    $dbConnection->rollBack();
    header('Location: ' . $returnTo . '?account_error=invalid#accountsModal');
    exit;
}
if (strtolower((string) $selectedAccount['role']) === 'admin' && $adminCount <= 1) {
    $dbConnection->rollBack();
    header('Location: ' . $returnTo . '?account_error=last_admin#accountsModal');
    exit;
}

$deleteStatement = $dbConnection->prepare('DELETE FROM users WHERE id = ?');
if ($deleteStatement->execute([$accountId]) && $deleteStatement->rowCount() === 1) {
    $dbConnection->commit();
    header('Location: ' . $returnTo . '?account_deleted=1#accountsModal');
    exit;
}

$dbConnection->rollBack();
header('Location: ' . $returnTo . '?account_error=delete#accountsModal');
exit;
