<?php
session_start();
require_once "../classes/database.php";

// Set header for PDF output
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="payment_receipt.pdf"');

// Get payment details from session
if (!isset($_SESSION['payment']) || !isset($_SESSION['user_id'])) {
    die("Invalid session data");
}

$payment_data = $_SESSION['payment'];

try {
    $db = new Database();
    $conn = $db->connect();

    // Get payment and application details
    $sql = "SELECT 
                p.*,
                a.business_name,
                a.owner_first_name,
                a.owner_last_name,
                ass.grand_total
            FROM assessment_payments p
            INNER JOIN assessments ass ON p.assessment_id = ass.assessment_id
            INNER JOIN applications a ON ass.application_id = a.application_id
            WHERE p.payment_id = :payment_id";

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':payment_id', $payment_data['payment_id'], PDO::PARAM_INT);
    $stmt->execute();
    $receipt_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$receipt_data) {
        die("Payment record not found");
    }

    // Create PDF using TCPDF
    require_once('../vendor/tcpdf/tcpdf.php');

    class MYPDF extends TCPDF {
        public function Header() {
            $this->SetFont('helvetica', 'B', 16);
            $this->Cell(0, 15, 'Business Permit Payment Receipt', 0, true, 'C');
            $this->SetFont('helvetica', '', 12);
            $this->Cell(0, 10, 'City Business Permit and Licensing Office', 0, true, 'C');
            $this->Ln(10);
        }
    }

    // Initialize PDF
    $pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

    // Set document information
    $pdf->SetCreator('Business Permit System');
    $pdf->SetAuthor('City Business Permit Office');
    $pdf->SetTitle('Payment Receipt');

    // Set margins
    $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
    $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);

    // Add a page
    $pdf->AddPage();

    // Set font
    $pdf->SetFont('helvetica', '', 12);

    // Add receipt content
    $pdf->Cell(0, 10, 'Receipt No: ' . $payment_data['payment_reference'], 0, 1);
    $pdf->Cell(0, 10, 'Date: ' . date('F d, Y'), 0, 1);
    $pdf->Cell(0, 10, 'Business Name: ' . $receipt_data['business_name'], 0, 1);
    $pdf->Cell(0, 10, 'Owner: ' . $receipt_data['owner_first_name'] . ' ' . $receipt_data['owner_last_name'], 0, 1);
    $pdf->Cell(0, 10, 'Amount Paid: ₱' . number_format($receipt_data['amount'], 2), 0, 1);
    $pdf->Cell(0, 10, 'Payment Status: Pending Verification', 0, 1);
    $pdf->Cell(0, 10, 'Transaction ID: ' . $payment_data['payment_reference'], 0, 1);

    // Add note
    $pdf->Ln(10);
    $pdf->SetFont('helvetica', 'I', 10);
    $pdf->MultiCell(0, 10, 'Note: This is a preliminary receipt. The official receipt will be issued after payment verification by the City Treasury Office.', 0, 'L');

    // Output PDF
    $pdf->Output('payment_receipt.pdf', 'I');

} catch (Exception $e) {
    die("Error generating receipt: " . $e->getMessage());
}
?>