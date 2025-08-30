<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;


$full_date = date("Y-m-d H:i");


$loop = $dbase->queryToWhile_2("SELECT email,COUNT(*) AS `count`  FROM `listing_cost` GROUP BY `email` ");

foreach (array_filter($loop) as $agk => $ag_val) {
        echo  $email=mysqli_real_escape_string($tcon,$ag_val['email']); echo "---";
        
        $user_data = $dbase->queryto_fetch_api("SELECT `userID`,`first_name` FROM `user` WHERE `email`='$email' ");
        echo $userID = $user_data['userID']; echo "---";
            echo $ag_val['count']; echo "---";
        echo $name = $user_data['first_name']; echo "<br>";
        
        // $dbase->execute("UPDATE `listing_cost` SET `userID`='$userID' WHERE `email`='$email' ");
    
}
    

            
            
