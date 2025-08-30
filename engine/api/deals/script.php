<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");

$items = $dbase->queryToWhile_2("SELECT `dated`,`id` FROM `listing_cost`  ");


foreach (array_filter($items) as $item_key => $item_val) {

    echo $id = $item_val['id'];
    echo $dated = $item_val['dated'];
    echo "---";
    echo $new_dated = $dbase->dateAnyFormat($dated, 'Y-m-d');
    echo "<br>";



    // $dbase->execute("UPDATE `listing_cost` SET `dated`='$new_dated'  WHERE `id`='$id' ");
}
