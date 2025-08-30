<?php
include "../../db/dBase.php";
include "../../db/dEmail.php";
$dbase = new dBase();
$dEmail = new dEmail();
require_once '../../plugins/lib-swift/swift_required.php';
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
$dated = date("Y-m-d H:i");
$response = array('status' => 'fail');

$data = json_decode(file_get_contents("php://input"));

if (isset($data->send)) {
    $filter = json_decode($data->send);
    
    if (isset($filter->mode)) {
    $mode=mysqli_real_escape_string($tcon,$filter->mode);
    if($mode=='check_user_email_forgot'){
    if (isset($filter->email)) {
        $email = mysqli_real_escape_string($tcon, $filter->email);
        $email_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,  user.email, user.userID, user.id, user.dp,user.phone FROM `user` LEFT JOIN `user_login` ON user.userID=user_login.userID WHERE user.email='$email' AND user.status<>'DEA' ");
        $exist = 'not';
        if ($email_check['count'] == 1) {
            $exist = 'exist';
            $otp= rand(100000, 999999);
            $userID= $email_check['userID'];
            $user_email= $email_check['email'];
            $body = '<table align="left" width="100%" cellpadding="5"><tr><td>Your One-Time Password (OTP) to reset your password:</td></tr><tr><td><h1>' . $otp . '</h1></td></tr><tr><td>This OTP is valid for the next 10 minutes. For your security, please do not share this code with anyone. If you did not request this OTP, please contact our support team immediately.</td></tr></table>';
            $emailhtml = $dEmail->getEmailTemplate('Password Reset', $body);
            $email='websupport@indusre.ae';
            $dEmail->sendMail('Forgot Password', $emailhtml, $user_email);
            $encr_opt=$otp*366;
            $check_otp_tab=$dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `otp` WHERE `type`='forgot_password' AND `userID`='$userID' ");
            if($check_otp_tab['count']==0){
            $dbase->execute("INSERT INTO `otp`( `type`, `otp`, `userID`, `created_date`) VALUES ('forgot_password','$otp','$userID','$dated')");
            }elseif($check_otp_tab['count']==1){
            $dbase->execute("UPDATE `otp` SET `created_date`='$dated',`otp`='$otp' WHERE `userID` = '$userID' AND `type`='forgot_password' ");    
            }
            
        }
        $response = array('exist' => $exist, 'user_data' => $email_check, 'status' => 'success','enc'=>$encr_opt);
    }
    }
    
    
    if($mode=='reset_password'){
     
    $userID= mysqli_real_escape_string($tcon, $filter->userID);
    $password_raw= mysqli_real_escape_string($tcon, $filter->password);
    $password=md5($password_raw);
     
    $dbase->execute("UPDATE `user_login` SET `password`='$password',`raw_password`='$password_raw' WHERE `userID`='$userID' ");
    $dbase->execute("DELETE FROM `otp` WHERE `userID`='$userID' AND `type`='forgot_password' ");
    
    $response = array('status' => 'success');
        
    }
    
    
    
    
    
    
    
    }
}
echo json_encode(array_filter($response));
