<?php
$pageTitle = 'Pharmacy Portal 2.0';
$pageIntro = 'Manage patients, prescriptions, inventory and sales for the pharmacy.';
include __DIR__ . '/partials/header.php';
$cards = [
    ['addUser', 'Add User', 'Register a new patient or pharmacist.'],
    ['addPrescription', 'Add Prescription', 'Write a prescription for an existing patient.'],
    ['viewPrescription', 'View Prescriptions', 'Every prescription, newest first.'],
    ['patientHistory', 'Patient History', 'One patient\'s prescriptions and what has been dispensed.'],
    ['viewInventory', 'Inventory', 'Current stock for every medication (MedicationInventoryView).'],
    ['lowStock', 'Low Stock', 'Medications at or below a stock threshold you choose.'],
    ['processSale', 'Process Sale', 'Dispense a prescription: records the sale and reduces stock in one transaction.'],
];
?>
<div class="cards">
    <?php foreach ($cards as [$action, $title, $text]): ?>
        <a class="card card-link" href="index.php?action=<?= e($action) ?>">
            <h2><?= e($title) ?></h2>
            <p><?= e($text) ?></p>
        </a>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
