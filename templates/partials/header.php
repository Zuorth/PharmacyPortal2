<?php
/**
 * Shared page header: <head>, navigation and the one-time flash message.
 * Each template sets $pageTitle (and optionally $pageIntro) before including this file.
 */
if (!function_exists('e')) {
    /** Escape any value for safe HTML output. */
    function e($value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}
$currentAction = $_GET['action'] ?? 'home';
$navItems = [
    'home'             => 'Home',
    'addUser'          => 'Add User',
    'addPrescription'  => 'Add Prescription',
    'viewPrescription' => 'Prescriptions',
    'patientHistory'   => 'Patient History',
    'viewInventory'    => 'Inventory',
    'lowStock'         => 'Low Stock',
    'processSale'      => 'Process Sale',
];
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($pageTitle ?? 'Pharmacy Portal 2.0') ?> | Pharmacy Portal 2.0</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <header class="topbar">
        <a class="brand" href="index.php"><span class="logo" aria-hidden="true">Rx</span> Pharmacy Portal 2.0</a>
        <nav>
            <?php foreach ($navItems as $navAction => $label): ?>
                <a href="index.php<?= $navAction === 'home' ? '' : '?action=' . e($navAction) ?>"
                   class="<?= $currentAction === $navAction ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    </header>
    <main class="container">
        <h1><?= e($pageTitle ?? 'Pharmacy Portal 2.0') ?></h1>
        <?php if (!empty($pageIntro)): ?><p class="intro"><?= e($pageIntro) ?></p><?php endif; ?>
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>
