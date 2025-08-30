<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con; 

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = ['status' => 'fail', 'message' => 'Something went wrong. Please try again.'];

// $data = json_decode(file_get_contents("php://input"));

$data=$_POST;

if(isset($data['API_KEY'])){

echo $API_KEY=$data['API_KEY'];




if($API_KEY='ad58AA56328CBcas'){


if(isset($data['employee_id'])){
$employee_id= mysqli_real_escape_string($tcon,$data['employee_id']);
if($employee_id!=''){
    
$user_data = $dbase->queryto_fetch_api("SELECT `id`,CONCAT(`first_name`,' ',`last_name`) AS `name`,`biometric_id`,`company` FROM `user` WHERE `biometric_id`='$employee_id' ");

$check_in= mysqli_real_escape_string($tcon,$data['check_in']);
$check_out= mysqli_real_escape_string($tcon,$data['check_out']);
$date= mysqli_real_escape_string($tcon,$data['dated']);
$geo_location= mysqli_real_escape_string($tcon,$data['geo_location']);

$name_=$user_data['name'];
$name = mysqli_real_escape_string($tcon,$name_);

$company_=$user_data['company'];
$company = mysqli_real_escape_string($tcon,$company_);
if($company==''){
   $company='indus'; 
}

$dbase->execute("INSERT INTO `att`(`employee_id`, `check_in`, `check_out`, `dated`,`geo_location`,`name`,`company`,`type`) VALUES ('$employee_id','$check_in','$check_out','$date','$geo_location','$name','$company','$device')");


$response=array('status'=>'success');
}
}

}
    
}

echo json_encode($response);
