<?php
/**
 * Controller / routing layer.
 */
require_once __DIR__ . '/PharmacyDatabase.php';

// Shared helpers used by every page
session_start();

// Escape text before printing it in HTML
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// One-time message shown at the top of the next page
function flash($message, $type = 'success')
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function money($amount)
{
    return '$' . number_format((float) $amount, 2);
}

class PharmacyPortal
{
    private PharmacyDatabase $db;

    public function __construct()
    {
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
            // Starter-only error handler. Students should avoid displaying
            // sensitive DB details in production and implement user-friendly errors.
            http_response_code(500);
            error_log($error->getMessage());
            echo 'Unable to complete the request. Check the application log.';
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

    /** PARTIAL EXAMPLE: validation + routing provided; DB insert is student work. */
    private function addPrescription(): void
    {
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $patientUserName = trim((string) ($_POST['patient_username'] ?? ''));
            $medicationId = filter_var($_POST['medication_id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
            $instructions = trim((string) ($_POST['dosage_instructions'] ?? ''));

            if ($patientUserName === '' || $medicationId === false || $medicationId < 1
                || $quantity === false || $quantity < 1) {
                $errors[] = 'Provide a patient username, valid medication ID, and positive quantity.';
            }

            if (!$errors) {
                try {
                    $newId = $this->db->addPrescription($patientUserName, $medicationId, $instructions, $quantity);
                    flash("Prescription #$newId added.");
                    redirect('index.php?action=viewPrescription');
                } catch (Exception $ex) {
                    $errors[] = $ex instanceof mysqli_sql_exception ? 'Database error. Please try again.' : $ex->getMessage();
                }
            }
        }

        include __DIR__ . '/templates/addPrescription.php';
    }

    private function viewInventory(): void
    {
        $inventory = $this->db->medicationInventory();
        include __DIR__ . '/templates/viewInventory.php';
    }

    private function addUser(): void
    {
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userName = trim($_POST['user_name'] ?? '');
            $contactInfo = trim($_POST['contact_info'] ?? '');
            $userType = $_POST['user_type'] ?? '';

            try {
                $newId = $this->db->addUser($userName, $contactInfo, $userType);
                flash("User $userName created with ID $newId.");
                redirect('index.php?action=addUser');
            } catch (Exception $ex) {
                $errors[] = $ex instanceof mysqli_sql_exception ? 'Database error. Please try again.' : $ex->getMessage();
            }
        }

        include __DIR__ . '/templates/addUser.php';
    }

    private function patientHistory(): void
    {
        $errors = [];
        $history = null;

        // Only search once a patient ID was submitted
        if (isset($_GET['patient_id'])) {
            $patientId = filter_var($_GET['patient_id'], FILTER_VALIDATE_INT);

            if ($patientId === false || $patientId < 1) {
                $errors[] = 'Patient ID must be a positive whole number.';
            } else {
                $history = $this->db->getPatientPrescriptionHistory($patientId);
            }
        }

        include __DIR__ . '/templates/patientHistory.php';
    }

    private function lowStock(): void
    {
        $errors = [];
        $rows = [];

        // Default threshold is 10
        $threshold = filter_var($_GET['threshold'] ?? 10, FILTER_VALIDATE_INT);

        if ($threshold === false || $threshold < 0) {
            $errors[] = 'Threshold must be a whole number 0 or higher.';
            $threshold = null;
        } else {
            $rows = $this->db->getLowStockMedications($threshold);
        }

        include __DIR__ . '/templates/lowStock.php';
    }

    private function processSale(): void
    {
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $prescriptionId = filter_var($_POST['prescription_id'] ?? null, FILTER_VALIDATE_INT);
            $quantitySold = filter_var($_POST['quantity_sold'] ?? null, FILTER_VALIDATE_INT);

            if ($prescriptionId === false || $prescriptionId < 1 || $quantitySold === false || $quantitySold < 1) {
                $errors[] = 'Enter a valid prescription ID and a positive quantity.';
            }

            if (!$errors) {
                try {
                    $sale = $this->db->processSale($prescriptionId, $quantitySold);
                    flash('Sale #' . $sale['saleId'] . ' saved for ' . money($sale['saleAmount']) . '. Inventory updated.');
                    redirect('index.php?action=processSale');
                } catch (Exception $ex) {
                // The procedure rolled back, so nothing was saved
                $errors[] = $ex instanceof mysqli_sql_exception ? 'Database error. Please try again.' : $ex->getMessage();
            }
        }
        }

        // Inventory and recent sales for the page
        $inventory = $this->db->medicationInventory();
        $sales = $this->db->getRecentSales();
        include __DIR__ . '/templates/processSale.php';
    }
}

try {
    $portal = new PharmacyPortal();
} catch (mysqli_sql_exception $e) {
    // Real error is hidden from users
    die('Could not connect to the database. Check the settings in PharmacyDatabase.php.');
}
$portal->handleRequest();
