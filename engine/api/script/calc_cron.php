<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
$full_date = date("Y-m-d H:i");

if ($_GET['mode'] == 'sharing-net') {
    $items = $dbase->queryToWhile_2("SELECT deal.id FROM `deal` WHERE deal.id<>'' GROUP BY deal.id ");
    foreach (array_filter($items) as $item_key => $item_val) {
        $dealID = $item_val['id'];
        
        $dbase->updateAccountsCalc($dealID, 'sharing-net');
    }
}
if ($_GET['mode'] == 'deal-completion') {
    $items = $dbase->queryToWhile_2("SELECT deal.id FROM `deal` WHERE deal.id<>'' GROUP BY deal.id ");
    foreach (array_filter($items) as $item_key => $item_val) {
        $dealID = $item_val['id'];
        $dbase->checkDealCompletion($dealID);
    }
}
if ($_GET['mode'] == 'customer-completion') {
    $items = $dbase->queryToWhile_2("SELECT customer.id FROM `customer` WHERE customer.id<>'' GROUP BY customer.id ");
    foreach (array_filter($items) as $item_key => $item_val) {
        $customerID = $item_val['id'];
        $dbase->checkCustomerCompletion($customerID);
    }
}
