<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
$full_date = date("Y-m-d H:i");





















$voucher_item_data= $dbase->queryToWhile_2("SELECT reciept_voucher_item.recieptID,reciept_voucher_item.dealID FROM `reciept_voucher_item` ");

foreach (array_filter($voucher_item_data) as $item_key => $item_val) {

  echo  $dealID = $item_val['dealID']; echo "-----";
    if($dealID!=''){
    
    $calc_data = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`, `commission_received` FROM `deal_accounts_calc` WHERE `dealID`='$dealID' ");
    
    echo $calc_data['count']; echo "========";
    
    
    
    $deal_row= $dbase->queryto_fetch_api("SELECT deal.commission_amount FROM `deal` WHERE deal.id='$dealID' ");
    echo $commission_amount=$deal_row['commission_amount']; echo "========";
    
    
    $voucher_item_data= $dbase->queryto_fetch_api("SELECT reciept_voucher_item.recieptID FROM `reciept_voucher_item` WHERE reciept_voucher_item.dealID='$dealID' ");
    
    $recieptID = $voucher_item_data['recieptID'];
    if(isset($recieptID) AND $recieptID!='' ){
    $voucher_data= $dbase->queryto_fetch_api("SELECT reciept_voucher.amount FROM `reciept_voucher` WHERE reciept_voucher.id='$recieptID' ");
    
   echo $rcvd_amount = $voucher_data['amount'];   
  
  echo "-----";
  
     $rcvd_perc= ($rcvd_amount/$commission_amount)*100;
    
   echo $rcvd_perc = round($rcvd_perc);
   
     $query="UPDATE `deal_accounts_calc` SET `commission_received`='$rcvd_perc' WHERE `dealID`='$dealID' ";
    $dbase->execute($query);
    }
    
    }
    echo "<br>";
    
}



exit;

$items = $dbase->queryToWhile_2("SELECT invoices.dealID,invoices.id,invoices.percentage,invoices.amount,invoices.id FROM `invoices` WHERE invoices.id<>'' AND invoices.percentage<=100 GROUP BY invoices.dealID  ");

  
foreach (array_filter($items) as $item_key => $item_val) {

    $dealID = $item_val['dealID'];
    
    $deal_row= $dbase->queryto_fetch_api("SELECT deal.commission_amount FROM `deal` WHERE deal.id='$dealID' ");
    $commission_amount=$deal_row['commission_amount'];
    
    //  "SELECT reciept_voucher_item.recieptID FROM `reciept_voucher_item` WHERE reciept_voucher_item.dealID='$dealID' ";
    
    $voucher_item_data= $dbase->queryto_fetch_api("SELECT reciept_voucher_item.recieptID FROM `reciept_voucher_item` WHERE reciept_voucher_item.dealID='$dealID' ");
    $recieptID = $voucher_item_data['recieptID'];
    if(isset($recieptID) AND $recieptID!='' ){
    $voucher_data= $dbase->queryto_fetch_api("SELECT reciept_voucher.amount FROM `reciept_voucher` WHERE reciept_voucher.id='$recieptID' ");
    
    $rcvd_amount = $voucher_data['amount'];   
  
    $rcvd_perc= ($rcvd_amount/$commission_amount)*100;
  
  
  echo "DealID : ". $dealID; echo "<br>";
  echo "Commission : ". $commission_amount; echo "<br>";
  echo "Total Rcvd : ". $rcvd_amount; echo "<br>";
  echo "Rcvd % : ".round($rcvd_perc);echo "<br>";
  echo "-------------------------------------------------------------------<br><br>";
  
  
  echo $query="UPDATE `deal_accounts_calc` SET `commission_received`='$rcvd_perc' WHERE `dealID`='$dealID' "; echo "<br>";
//   $dbase->execute($query);
  
    
}

  
  
  
  
}



