<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
$full_date = date("Y-m-d H:i");
$cUser='as12if34';

if ($_GET['mode'] == 'community') {
    $items = $dbase->queryToWhile_2("SELECT community.id,community.title AS `name`  FROM `community` ORDER BY community.id ");
    foreach (array_filter($items) as $item_key => $item_val) {
        echo  $name = $item_val['name'];
        echo $slug = $dbase->createSlug_db($name);
        echo  $id = $item_val['id'];
        echo "<br>";
        
        $check_data = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `_datatypes` WHERE `name`='$name' AND `type`='community' ");

                    if ($check_data['count'] == 0) {
                        $idb = $dbase->execute_return_id("INSERT INTO `_datatypes` (`name`,`slug`,`type`, `created_date`, `created_by`) VALUES('$name','$slug','community','$full_date','$cUser')");
                        
}
        
    }
        
    
}




