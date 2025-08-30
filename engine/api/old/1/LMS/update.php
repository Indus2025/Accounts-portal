<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;

include "db/mBase.php";
$mbase = new mBase();
$mcon = $mbase->con;

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail');
$full_date = date("Y-m-d H:i");

$whole_array = [];

$data = json_decode(file_get_contents("php://input"));

if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $mbase->countQuery("SELECT `id` FROM `access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $mbase->queryto_fetch_api("SELECT user.emp_id,user.type,user.userID,user.rank,user.name,user.dp,user.job FROM `access_log` LEFT JOIN `user` ON user.userID = access_log.userID  WHERE access_log.token='$key' ");
         $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $emp_id = $api_row['emp_id'];

            $emp_row = $dbase->queryto_fetch_api("SELECT `userID`,`dp`,`id` FROM `user` WHERE `emp_id`='$emp_id' ");
            
            $ac_us_id = $emp_row['userID'];
            $dp = $emp_row['dp'];
            $agentID = $emp_row['id'];
        

                
                
                if(isset($data->send)){
                $send = json_decode($data->send); 
                if(isset($send->mode)){    
                    $mode=mysqli_real_escape_string($tcon,$send->mode);
                    
                    if($mode=='submit-cdf'){
                    
                    $name=mysqli_real_escape_string($tcon,$send->name);
                    $email=mysqli_real_escape_string($tcon,$send->email);
                    $phone=mysqli_real_escape_string($tcon,$send->phone);
                    $leadID=mysqli_real_escape_string($tcon,$send->leadID);
                    $location=mysqli_real_escape_string($tcon,$send->location);
                    $property_type=mysqli_real_escape_string($tcon,$send->property_type);
                    $comment=mysqli_real_escape_string($tcon,$send->comment);
                    $category=mysqli_real_escape_string($tcon,$send->category);
                    $price=mysqli_real_escape_string($tcon,$send->price);
                    $commission_percentage=mysqli_real_escape_string($tcon,$send->commission_percentage);
                    $commission_amount=mysqli_real_escape_string($tcon,$send->commission_amount);
                    
                    
                    $cdf_check=$dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `cdf_request` WHERE `leadID`='$id' ");
    
                    if($cdf_check['count']==0){
                    
                    if(isset($send->internal_loop)){
                    
                    $internal_loop=$send->internal_loop;
                    
                    $cdfID = $dbase->execute_return_id("INSERT INTO `cdf_request` (`agent`, `leadID`, `name`, `phone`, `email`, `location`, `property_type`, 
                    `category`, `purchase_price`, `commission_percentage`, `commission_amount`, `comment`, `created_date`, `modified_date`, `status`)
                    VALUES ('$agentID','$leadID','$name','$phone','$email','$location','$property_type','$category','$price','$commission_percentage','$commission_amount','$comment','$full_date','$full_date','NEW')");
                    
                    
                     $internal_loop=$send->internal_loop;
                    
                    
                    
                    foreach(array_filter($internal_loop) as $int_key => $int_val ){
                        
                        $int_percentage = $int_val->percentage;
                        $int_amount = $int_val->amount;
                        $int_name = $int_val->name;
                        $comment='';
                        
                        $dbase->execute("INSERT INTO `cdf_internal_share`( `cdfID`, `agent`, `percentage`, `amount`, `comment`) VALUES ('$cdfID','$int_name','$int_percentage','$int_amount','$comment')");
                        
                        
                    }
                    
                    
                    if(isset($send->external_loop)){
                        
                        $external_loop=$send->external_loop;
                        foreach(array_filter($external_loop) as $ext_key=>$ext_val ){
                        
                        $ext_percentage = $ext_val->percentage;
                        $ext_amount = $ext_val->amount;
                        $ext_name = $ext_val->name;
                        $comment='';
                        
                        $dbase->execute("INSERT INTO `cdf_external_share`( `cdfID`, `user`, `percentage`, `amount`, `comment`) VALUES ('$cdfID','$ext_name','$ext_percentage','$ext_amount','$comment')");
                        
                        
                    }
                    
                    
                    
                    $response = array('CU'=>$api_row, 'status' => 'success');
        
                    
                        
                    }
                    
                    }
                    }
                        
                    }
                    
                }
                }
                
                
                
                
                
                
                
                
            }
        }
    


echo json_encode($response);
