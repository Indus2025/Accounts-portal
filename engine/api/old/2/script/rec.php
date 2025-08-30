<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
// header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
echo "<pre>";
$full_date = date("Y-m-d H:i");

$loop = $dbase->queryToWhile_2("SELECT * FROM `invoice_claim`  ");
exit;
foreach (array_filter($loop) as $key => $value) {
    $id = $value['id'];
    $type = 'invoice';
    $invoiceID = $value['invoiceID'];

    $invoice_data = $dbase->queryto_fetch_api("SELECT `total_amount` FROM `invoices` WHERE `id`='$invoiceID' ");
    if (isset($invoice_data['total_amount'])) {
        $invoiced_total = $invoice_data['total_amount'];

        $user_id = $value['user_id'];
        $user_type = $value['user_type'];

        $percentage = $value['percentage'];
        $amount = $value['amount'];
        $vat_percentage = $value['vat_percentage'];
        $vat_amount = $value['vat_amount'];
        $total_amount = $value['total_amount'];
        $payment_mode = $value['payment_mode'];
        $payment_date = $value['payment_date'];
        $TT_number = $value['TT_number'];

        $bank = $value['bank'];
        $cheque_number = $value['cheque_number'];
        $cheque_date = $value['cheque_date'];
        $comment = $value['comment'];
        $created_date = $value['created_date'];
        $created_by = $value['created_by'];


        $recieptID = $dbase->execute_return_id("INSERT INTO `reciept_voucher`( `user_id`, `user_type`, `percentage`, `amount`, `vat_percentage`, `vat_amount`, `total_amount`, `payment_mode`, `payment_date`, `TT_number`, `bank`, `cheque_number`, `cheque_date`, `comment`,`created_date`,`created_by`) VALUES ('$user_id','$user_type','$percentage','$amount','$vat_percentage','$vat_amount','$total_amount','$payment_mode','$payment_date','$TT_number','$bank','$cheque_number','$cheque_date','$comment','$created_date','$created_by')");


        $dbase->execute("INSERT INTO `reciept_voucher_item`( `type`, `refID`, `percentage`,`voucher_percentage`, `amount`, `recieptID`) VALUES ('$type','$invoiceID','$percentage','$percentage','$total_amount','$recieptID')");
    }
}
