<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
$full_date = date("Y-m-d H:i");

// header("Content-Type: application/json");

$filename = "pf.csv"; // CSV file name

if (!file_exists($filename)) {
    echo json_encode(["status" => "error", "message" => "CSV file not found!"]);
    exit;
}

$data = [];
$file = fopen($filename, "r");

$headers = fgetcsv($file); // Read the header row

while (($row = fgetcsv($file, 1000, ",")) !== FALSE) {
    $data[] = array_combine($headers, $row);
}

fclose($file);

foreach(array_filter($data) as $key => $value){
    
if($value['Description'] !='Transfer'){
    
 $created_at = mysqli_real_escape_string($tcon,$value['Created At']);
 echo $agent = mysqli_real_escape_string($tcon,$value['Agent']); echo "_____"; 
 echo $credits=mysqli_real_escape_string($tcon,$value['Credits']); echo "____"; 
 echo $balance=mysqli_real_escape_string($tcon,$value['Balance']); echo "____"; 
 echo $listing_type=mysqli_real_escape_string($tcon,$value['Description']); echo "____"; 
 echo $ref=mysqli_real_escape_string($tcon,$value['Reference']); echo "____"; 
 echo $type=mysqli_real_escape_string($tcon,$value['Property Type']); echo "____"; 
 echo $purpose=mysqli_real_escape_string($tcon,$value['Category']); echo "____"; 
 echo $Location=mysqli_real_escape_string($tcon,$value['Location']); echo "____"; 
 
 $check_agent=$dbase->queryto_fetch_api("SELECT `email`, `userID`, CONCAT(`first_name`, ' ', `last_name`) AS `name` FROM `user` WHERE CONCAT(`first_name`, ' ', `last_name`) LIKE '%" . $agent . "%'");
 if(isset($check_agent['userID'])){
 echo $agentID=$check_agent['userID'];    
 }
 
 
 echo "<br>";
 
}
    
}




// json_encode(["status" => "success", "data" => $data]);
?>