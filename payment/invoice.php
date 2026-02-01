<?php
session_start();
require_once "../config/db.php";
require_once "../lib/fpdf/fpdf.php";

if (!isset($_SESSION['user_id'])) {
    die("Unauthorized");
}

if (!isset($_GET['request_id'])) {
    die("Invalid request");
}

$user_id = $_SESSION['user_id'];
$request_id = intval($_GET['request_id']);

/* Fetch user */
$stmt = $conn->prepare("SELECT name, email FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

/* Fetch request */
$stmt = $conn->prepare("
    SELECT br.quantity, br.price, bg.group_name
    FROM blood_requests br
    JOIN blood_groups bg ON br.blood_group_id = bg.id
    WHERE br.id=? AND br.user_id=?
");
$stmt->bind_param("ii", $request_id, $user_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();

/* Fetch payment */
$stmt = $conn->prepare("
    SELECT payment_id, amount, created_at
    FROM payments
    WHERE request_id=?
    ORDER BY created_at DESC
    LIMIT 1
");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$payment = $stmt->get_result()->fetch_assoc();

/* Generate PDF */
$pdf = new FPDF();
$pdf->AddPage();

$pdf->SetFont("Arial","B",16);
$pdf->Cell(0,10,"Blood Bank Invoice",0,1,"C");

$pdf->Ln(5);
$pdf->SetFont("Arial","",12);
$pdf->Cell(0,8,"Invoice No: BB-" . $request_id,0,1);
$pdf->Cell(0,8,"Date: " . date("d M Y", strtotime($payment['created_at'])),0,1);

$pdf->Ln(5);
$pdf->SetFont("Arial","B",12);
$pdf->Cell(0,8,"Customer Details",0,1);

$pdf->SetFont("Arial","",12);
$pdf->Cell(0,8,"Name: " . $user['name'],0,1);
$pdf->Cell(0,8,"Email: " . $user['email'],0,1);

$pdf->Ln(5);
$pdf->SetFont("Arial","B",12);
$pdf->Cell(0,8,"Order Details",0,1);

$pdf->SetFont("Arial","",12);
$pdf->Cell(0,8,"Blood Group: " . $request['group_name'],0,1);
$pdf->Cell(0,8,"Quantity: " . $request['quantity'] . " units",0,1);
$pdf->Cell(0,8,"Total Amount: Rs " . number_format($payment['amount'],2),0,1);

$pdf->Ln(5);
$pdf->SetFont("Arial","B",12);
$pdf->Cell(0,8,"Payment Info",0,1);

$pdf->SetFont("Arial","",12);
$pdf->Cell(0,8,"Payment ID: " . $payment['payment_id'],0,1);
$pdf->Cell(0,8,"Status: Paid",0,1);

$pdf->Ln(10);
$pdf->Cell(0,8,"Thank you for using Blood Bank System!",0,1,"C");

$pdf->Output("D","invoice_BB_" . $request_id . ".pdf");
exit;
