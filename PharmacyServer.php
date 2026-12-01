<?php
/**
 * CIS 344 — Pharmacy Portal 2.0
 * Controller / routing layer. TODO actions completed.
 *
 * Each action follows the same pattern:
 *   GET  -> show the page or form
 *   POST -> check the CSRF token, validate input, call PharmacyDatabase,
 *           then redirect with a one-time "flash" message (Post/Redirect/Get),
 *           or redisplay the form with the error and the values typed.
 * PharmacyException messages are safe to show; any other error is logged
 * and replaced with a generic message, so no SQL or credentials leak.
 */
require_once __DIR__ . '/PharmacyDatabase.php';

class PharmacyPortal
{
    private PharmacyDatabase $db;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
            ]);
        }
        $this->db = new PharmacyDatabase();
    }

    public function handleRequest(): void
    {
        $action = $_GET['action'] ?? 'home';
        try {
            switch ($action) {
                case 'addPrescription':
                    $this->addPrescription();
                    break;
                case 'viewPrescription':
                    $this->viewPrescriptions();
                    break;
                case 'viewInventory':
                    $this->viewInventory();
                    break;
                case 'addUser':
                    $this->addUser();
                    break;
                case 'patientHistory':
                    $this->patientHistory();
                    break;
                case 'lowStock':
                    $this->lowStock();
                    break;
                case 'processSale':
                    $this->processSale();
                    break;
                default:
                    $this->home();
            }
        } catch (Throwable $error) {
            // Log the real problem for the developer; show the user a safe message.
            http_response_code(500);
            error_log('[PharmacyPortal] ' . $error->getMessage());
            $pageTitle = 'Something went wrong';
            $errorMessage = 'Unable to complete the request. Please try again, '
                . 'or check that the database scripts have been run.';
            include __DIR__ . '/templates/error.php';
        }
    }

    /** WORKING EXAMPLE: include the homepage template. */
    private function home(): void
    {
        include __DIR__ . '/templates/home.php';
    }

    /** WORKING EXAMPLE: call a DB method and pass rows to a template. */
    private function viewPrescriptions(): void
    {
        $prescriptions = $this->db->getAllPrescriptions();
        include __DIR__ . '/templates/viewPrescription.php';
    }

    /**
     * PARTIAL EXAMPLE (completed): the starter's validation is kept.
     * Integration fixes: errors are shown on the form instead of a bare
     * text page, database rejections (unknown patient/medication) are
     * caught, and a CSRF token protects the POST.
     */
    private function addPrescription(): void
    {
        $errors = [];
        $old = ['patient_username' => '', 'medication_id' => '', 'quantity' => '', 'dosage_instructions' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = array_merge($old, array_intersect_key($_POST, $old));

            $patientUserName = trim((string) ($_POST['patient_username'] ?? ''));
            $medicationId = filter_var($_POST['medication_id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
            $instructions = trim((string) ($_POST['dosage_instructions'] ?? ''));

            if (!$this->checkCsrf()) {
                $errors[] = 'Your session expired. Please submit the form again.';
            } elseif ($patientUserName === '' || $medicationId === false || $medicationId < 1
                || $quantity === false || $quantity < 1) {
                http_response_code(400);
                $errors[] = 'Provide a patient username, valid medication ID, and positive quantity.';
            } else {
                try {
                    $newId = $this->db->addPrescription($patientUserName, $medicationId, $instructions, $quantity);
                    $this->flash('success', "Prescription #{$newId} was added for {$patientUserName}.");
                    header('Location: index.php?action=viewPrescription');
                    exit;
                } catch (PharmacyException $e) {
                    http_response_code(422);
                    $errors[] = $e->getMessage();
                }
            }
        }

        $patients = $this->db->getPatients();
        $medications = $this->db->getMedications();
        include __DIR__ . '/templates/addPrescription.php';
    }

    /** Inventory from MedicationInventoryView. */
    private function viewInventory(): void
    {
        $inventory = $this->db->medicationInventory();
        include __DIR__ . '/templates/viewInventory.php';
    }

    /** GET: form. POST: validate, insert, redirect with the new user ID. */
    private function addUser(): void
    {
        $errors = [];
        $old = ['user_name' => '', 'contact_info' => '', 'user_type' => 'patient'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = array_merge($old, array_intersect_key($_POST, $old));
            $userName = trim((string) ($_POST['user_name'] ?? ''));
            $contactInfo = trim((string) ($_POST['contact_info'] ?? ''));
            $userType = (string) ($_POST['user_type'] ?? '');

            if (!$this->checkCsrf()) {
                $errors[] = 'Your session expired. Please submit the form again.';
            } elseif ($userName === '') {
                $errors[] = 'Username is required.';
            } elseif (!in_array($userType, ['patient', 'pharmacist'], true)) {
                $errors[] = 'Choose a role: patient or pharmacist.';
            } else {
                try {
                    $newId = $this->db->addUser($userName, $contactInfo, $userType);
                    $this->flash('success', "User \"{$userName}\" was created as a {$userType} (user ID {$newId}).");
                    header('Location: index.php?action=addUser');
                    exit;
                } catch (PharmacyException $e) {
                    $errors[] = $e->getMessage();
                }
            }
            if ($errors) {
                http_response_code(422);
            }
        }

        include __DIR__ . '/templates/addUser.php';
    }

    /** Validate patient_id, then show that patient's prescriptions, newest first. */
    private function patientHistory(): void
    {
        $errors = [];
        $patient = null;
        $history = [];
        $patients = $this->db->getPatients();
        $rawId = $_GET['patient_id'] ?? null;
        $patientId = null;

        if ($rawId !== null && $rawId !== '') {
            $patientId = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($patientId === false) {
                $errors[] = 'Patient ID must be a positive whole number.';
                $patientId = null;
            } else {
                $patient = $this->db->findPatientById($patientId);
                if ($patient === null) {
                    $errors[] = "No patient with ID {$patientId} exists.";
                } else {
                    $history = $this->db->getPatientPrescriptionHistory($patientId);
                }
            }
        }

        include __DIR__ . '/templates/patientHistory.php';
    }

    /** Validate threshold (default 10), then list medications at or below it. */
    private function lowStock(): void
    {
        $errors = [];
        $rawThreshold = $_GET['threshold'] ?? '10';
        $threshold = filter_var($rawThreshold, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $lowStock = [];

        if ($threshold === false) {
            $errors[] = 'Threshold must be zero or a positive whole number.';
            $threshold = null;
        } else {
            try {
                $lowStock = $this->db->getLowStockMedications($threshold);
            } catch (PharmacyException $e) {
                $errors[] = $e->getMessage();
            }
        }

        include __DIR__ . '/templates/lowStock.php';
    }

    /**
     * GET: form + recent sales. POST: validate, call ProcessSale (transaction),
     * then report success with stock before/after, or the rollback reason.
     */
    private function processSale(): void
    {
        $errors = [];
        $old = ['prescription_id' => $_GET['prescription_id'] ?? '', 'quantity_sold' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = array_merge($old, array_intersect_key($_POST, $old));
            $prescriptionId = filter_var($_POST['prescription_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quantitySold = filter_var($_POST['quantity_sold'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if (!$this->checkCsrf()) {
                $errors[] = 'Your session expired. Please submit the form again.';
            } elseif ($prescriptionId === false) {
                $errors[] = 'Prescription ID must be a positive whole number.';
            } elseif ($quantitySold === false) {
                $errors[] = 'Quantity sold must be a positive whole number.';
            } else {
                $before = $this->db->getPrescriptionSaleInfo($prescriptionId);
                try {
                    $this->db->processSale($prescriptionId, $quantitySold);
                    $after = $this->db->getPrescriptionSaleInfo($prescriptionId);
                    $amount = number_format($quantitySold * (float) $after['unitPrice'], 2);
                    $this->flash(
                        'success',
                        "Sale recorded: {$quantitySold} x {$after['medicationName']} for prescription "
                        . "#{$prescriptionId} ({$after['userName']}), total \${$amount}. "
                        . "Stock went from {$before['quantityAvailable']} to {$after['quantityAvailable']}."
                    );
                    header('Location: index.php?action=processSale');
                    exit;
                } catch (PharmacyException $e) {
                    // ProcessSale rolled back: Sales and Inventory are unchanged.
                    $message = $e->getMessage();
                    if ($before !== null && str_contains($message, 'insufficient stock')) {
                        $message .= " Requested {$quantitySold}, but only {$before['quantityAvailable']} "
                            . "{$before['medicationName']} in stock.";
                    }
                    $errors[] = $message . ' The transaction was rolled back; no sale was recorded and inventory was not changed.';
                }
            }
            if ($errors) {
                http_response_code(422);
            }
        }

        $recentSales = $this->db->getRecentSales(8);
        include __DIR__ . '/templates/processSale.php';
    }

    // ------------------------------------------------------------------
    // Helpers: flash messages and CSRF protection
    // ------------------------------------------------------------------

    /** Store a one-time message shown after the next redirect. */
    private function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    /** Hidden form field holding this session's CSRF token. */
    public static function csrfField(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return '<input type="hidden" name="csrf_token" value="'
            . htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') . '">';
    }

    /** True if the posted token matches the session's token. */
    private function checkCsrf(): bool
    {
        $sent = (string) ($_POST['csrf_token'] ?? '');
        return $sent !== '' && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $sent);
    }
}

$portal = new PharmacyPortal();
$portal->handleRequest();
