<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
$full_date = date("Y-m-d H:i");




$items = $dbase->queryToWhile_2("SELECT reciept_voucher_item.id,reciept_voucher_item.refID,SUM(reciept_voucher_item.percentage) AS `percentage` FROM `reciept_voucher_item` WHERE reciept_voucher_item.id<>'' GROUP BY reciept_voucher_item.refID ");

$i=0;
foreach (array_filter($items) as $item_key => $item_val) {


 $id = $item_val['id']; 
$refID = $item_val['refID']; 
$invoice = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`dealID`,`percentage` FROM `invoices` WHERE `id`='$refID' ");
 $dealID= $invoice['dealID'];
 
 $percentage=$invoice['percentage'];
 if($dealID!=''){
//  echo $i=$i+1; 
//  echo "-";
//  echo "percentage=". $percentage;
 
 echo "-";     
//  echo "dealID=". $dealID;
 
 
 echo "UPDATE `reciept_voucher_item` SET `dealID`='$dealID' WHERE `id`='$id'  ";
//  $dbase->execute("UPDATE `reciept_voucher_item` SET `dealID`='$dealID' WHERE `id`='$id'  ");
 echo "<br>";  
 
}
       

   
}
