<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
$full_date = date("Y-m-d H:i");







$items = $dbase->queryToWhile_2("SELECT reciept_voucher.id,reciept_voucher.total_amount FROM `reciept_voucher` WHERE reciept_voucher.id<>'' AND reciept_voucher.total_amount<>'' AND reciept_voucher.amount='' GROUP BY reciept_voucher.id  ");

  
foreach (array_filter($items) as $item_key => $item_val) {

    $id = $item_val['id'];
    echo $total_amount = $item_val['total_amount']; 
    echo "----";
    
    echo $original_amount=$total_amount/1.05; echo "<br>";
    
    $VAT = $total_amount - $original_amount;
    
    $query="UPDATE `reciept_voucher`  SET `amount`='$original_amount',`vat_percentage`='5',`vat_amount`='$VAT' WHERE `id`='$id' ";echo "<br>";
    // $dbase->execute($query);
    

}






