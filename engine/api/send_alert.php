<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include "../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
include "../db/dEmail.php";
$dEmail = new dEmail();
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$full_date = date("Y-m-d H:i");
$response = array('status' => 'fail', 'message' => 'Something went wrong Please try again');
require_once '../plugins/lib-swift/swift_required.php';
$email='';



$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT CONCAT(user.first_name,' ',user.last_name) AS `fullname` ,user.userID,user.rank,user.first_name,user.last_name,user.dp FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $cName = $api_row['fullname'];

        if (isset($data->send)) {
            $send = json_decode($data->send);
            if (isset($send->mode)) {

                $mode = $send->mode;
             
                if ($mode == 'send_email') {
                    if (isset($send->dealID)) {
                        
                        $dealID = mysqli_real_escape_string($tcon, $send->dealID);
                        $cong = mysqli_real_escape_string($tcon, $send->cong);
                        $aml = mysqli_real_escape_string($tcon, $send->aml);
                        
                        
                        
                        $deal_agent_dummy = $dbase->queryToWhile_2("SELECT user.email,user.dp,user.gender,user.first_name,user.last_name,deal_agent.dealID,deal_agent.agentID,deal_agent.created_date,deal_agent.modified_date,deal_agent.modified_by FROM `deal_agent` LEFT JOIN `user` ON user.userID=deal_agent.agentID WHERE deal_agent.dealID ='$dealID'  ");
                        $deal_data = $dbase->queryto_fetch_api("SELECT deal.first_party,deal.second_party,deal.ref_number,deal.category,deal.property_type,deal.location,deal.building_name,deal.project,deal.unit_number FROM `deal` WHERE deal.id ='$dealID'  ");
                        
                        $project = $deal_data['project'];
                        $location = $deal_data['location'];
                        $building_name = $deal_data['building_name'];
                        $property_type = ucfirst($deal_data['property_type']);
                        $category = ucfirst($deal_data['category']);
                        $unit_number= $deal_data['unit_number'];
                        $refNumber= $deal_data['ref_number'];
                        $first_party = $deal_data['first_party'];
                        $second_party = $deal_data['second_party'];
                        
                        
                        $to_aml_email = $send->to_aml_email;
                        $to_cong_email = $send->to_cong_email;
                        
        
                        foreach(array_filter($to_cong_email) as $kedum1 => $valdum1 ){
                        
                        
                        $email1=$valdum1;
                        $send_to_data1 = $dbase->queryto_fetch_api("SELECT user.first_name,user.last_name FROM `user` WHERE user.email ='$email1'  ");
                        $agentName1 = $send_to_data1['first_name'].' '.$send_to_data1['last_name'];
                        
                        if($cong==true){
                        $body1 = '<div style="font-family:Arial,sans-serif;text-align:center;margin-bottom:10px"><table width="100%" style="max-width:1000px;margin:auto;border:1px solid #ddd;border-collapse:collapse"><tr><td style="background-color:#fff;color:#000;padding:0;text-align:center"><img src="https://storage.indus-office.com/pics/ac-needs/congo.jpg" alt="Congratulations" style="max-width:100%;height:auto"></td></tr><tr><td style="padding:20px;text-align:left"><h2 style="font-size:24px;color:#333;margin-bottom:10px">Dear '.$agentName1.' ,</h2><p style="font-size:16px;color:#333;margin-bottom:15px">We are excited to recognize your outstanding achievement in successfully closing this deal:</p><p style="font-weight:700;font-size:18px;color:#615332;margin-bottom:0"><b >'.$project.'</b></p><p style="font-weight:700;font-size:18px;color:#615332;margin-bottom:10px" >Type :<b class="text-capitalize">'.$property_type.'</b></p><p style="font-weight:700;font-size:18px;color:#615332;margin-bottom:10px" >Category :<b class="text-capitalize">'.ucfirst($category).'</b></p><p style="font-weight:700;font-size:18px;color:#615332;margin-bottom:10px" >Project :<b class="text-capitalize">'.ucfirst($project).'</b></p><p style="font-size:16px;color:#555;margin-bottom:20px">Your dedication and hard work are truly inspiring. Together, lets continue to reach new heights and create even more success stories! We believe that with your talent and commitment, the future holds even greater achievements. Remember, every deal closed is a step towards building a brighter future for our clients and our team.</p></td></tr><tr><td style="background-color:#f9f9f9;padding:0;text-align:center;font-size:14px;color:#888"><img src="https://storage.indus-office.com/pics/ac-needs/sign.jpg" alt="Company Signature" style="max-width:100%;height:auto"></td></tr></table></div>';
                        
                        $emailhtml1 = $dEmail->getEmailTemplateGeneral('Congratulations', $body1);
                        // $email='mhdasifit@gmail.com';
                        $dEmail->sendMail('Congratulations', $emailhtml1, $email);
                        $dbase->execute("INSERT INTO `sent_history` (`type`,`send_to`, `dated`, `dealID`,`sent_by`) VALUES ('congratulation','$email','$full_date','$dealID','$cUser') ");
                        
                        }
                        }
                        
                        foreach(array_filter($to_aml_email) as $kedum => $valdum ){
                        
                        $email=$valdum;
                        // $email='mhdasifit@gmail.com';
                        $send_to_data = $dbase->queryto_fetch_api("SELECT user.first_name,user.last_name FROM `user` WHERE user.email ='$email'  ");
                        $agentName = $send_to_data['first_name'].' '.$send_to_data['last_name'];
                        
                        if($aml==true){
                            
                        
                      if(isset($send->docs_required)){
                         
                          
                      $docs_required = $send->docs_required;
                      
                      
                        $missing_array_all='';
                        foreach(array_filter($docs_required) as $miss_key_cus => $miss_val_cus_ ){
                            $miss_val_cus = str_replace("_", " ", $miss_val_cus_);
                            $missing_array_all.="<li>".ucfirst($miss_val_cus)."</li>";
                        }
                      
                            
                            
                        $body2 = '<div style="font-family:Arial,sans-serif;line-height:1.5;color:#333"><table width="100%" style="max-width:1000px;margin:auto;border:1px solid #ddd"><tr><td style="background-color:rgba(126,126,126,.48);color:#000;padding:20px;text-align:center;margin-bottom:25px"><h3 style="margin:0;font-family:Arial,sans-serif">Missing Documents Notification</h3></td></tr><tr><td style="padding:20px;font-size:18px"><p class="mb-3">Dear <strong>'.$agentName.'</strong>,</p><p class="mb-2">Congratulations on successfully closing the deal! We appreciate your hard work and commitment.</p><p>We noticed that the following documents are missing in your compliance report<br><br>Reference No:<strong>'.$refNumber.'</strong><br>Transaction Type:<strong class="text-capitalize">'.$category.'</strong><br>Unit Number:<strong>'.$unit_number.'</strong><br>Building:<strong>'.$building_name.'</strong><br>Property type:<strong>'.$property_type.'</strong></p><ul style="margin-left:20px;color:#400000;margin-top:20px">'.$missing_array_all.'</ul><br><p class="mb-2">In order to avoid any delays, kindly upload the requested documents using the link provided below at your earliest convenience:</p><p class="mb-2"><a href="" style="color:#06c;text-decoration:underline" target="_blank">Upload Documents</a></p><p class="mb-4">Your cooperation in this matter is greatly appreciated.</p><p><b>Best regards,</b><br>Indus Real Estate</p></td></tr><tr><td style="background-color:#f9f9f9;padding:0;text-align:center;font-size:14px;color:#888"><img src="https://storage.indus-office.com/pics/ac-needs/sign.jpg" alt="Company Sign" style="width:100%;height:auto"><br></td></tr></table></div>';
                        // $email='mhdasifit@gmail.com';
                        
                        $emailhtml2 = $dEmail->getEmailTemplateGeneral('Missing Deal Documents', $body2);
                        $dEmail->sendMail('Missing Deal Documents', $emailhtml2, $email);
                        $dbase->execute("INSERT INTO `sent_history` (`type`,`send_to`, `dated`, `dealID`,`sent_by`) VALUES ('aml','$email','$full_date','$dealID','$cUser') ");
                        
                        
                      }
                         
                      }
                        
                        }
                        
                        
                        $response = array('message' => '', 'status' => 'success');
                    }
                }



                if ($mode =='sent_whatsapp') {
                
                    if(isset($send->dealID)){
                    
                    $dealID = mysqli_real_escape_string($tcon, $send->dealID);
                    $dbase->execute("INSERT INTO `sent_history` ( `type`, `send_to`, `dated`, `dealID`,`sent_by`) VALUES ('whatsapp','','$full_date','$dealID','$cUser')");
                     
                    $response = array('message' => '', 'status' => 'success');
                    }


                }

                
            }
        }
    }
}
echo json_encode($response);
