<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail', 'items' => []);
$current_date = date("Y-m-d");
$full_date = date("Y-m-d H:i");


$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.type,user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];


            if (isset($data->send)) {
                $send = json_decode($data->send);
                if (isset($send->mode)) {
                    $mode = mysqli_real_escape_string($tcon, $send->mode);
                    
                    if ($mode == 'validate-cdf') {

                        if (isset($send->id)) {
                            $id = mysqli_real_escape_string($tcon, $send->id);
                            $cdf_data = $dbase->queryto_fetch_api("SELECT  `status`,`comment`,`leadID`,`property_type`,`id`,`name`,`email`,`phone`,`commission_percentage`,`commission_amount`,`purchase_price`,`comment`,`location`,`category` FROM `cdf_request` WHERE `id`='$id' ");                            
    
                            $email=mysqli_real_escape_string($tcon,$cdf_data['email']);
                            $phone=mysqli_real_escape_string($tcon,$cdf_data['phone']);
                            
                            $contact_exisiting=false;
                            $validate_contact = $dbase->queryToWhile_2("SELECT customer.customer_type,customer.id,customer.name,customer.email,customer.phone_1,customer.phone_2 FROM `customer` WHERE 
                            ( customer.email = '$email' AND customer.email <> '' ) OR ( customer.phone_1 = '$phone' AND customer.phone_1 <> '' ) OR (customer.phone_2 = '$phone' AND customer.phone_2 <> '' ) OR ( customer.email_2 = '$email' AND customer.email_2 <> '' ) ");
                            if(sizeof(array_filter($validate_contact))>0){
                            $contact_exisiting=true;    
                            }
                            $response = array('CU' => $api_row,'status' => 'success','contact_check'=>$contact_exisiting,'existing_user'=>array_filter($validate_contact));

                        }
                    }
                    
                    
                    if ($mode == 'view-cdf') {

                        if (isset($send->id)) {
                            $id = mysqli_real_escape_string($tcon, $send->id);

                            $cdf_data = $dbase->queryto_fetch_api("SELECT cdf_request.dealID,user.dp,CONCAT(user.first_name,' ',user.last_name) AS `agent_name`, cdf_request.status,cdf_request.comment,cdf_request.leadID,cdf_request.property_type,cdf_request.id,cdf_request.name,cdf_request.email,cdf_request.phone,cdf_request.commission_percentage,cdf_request.commission_amount,cdf_request.purchase_price,cdf_request.comment,cdf_request.location,cdf_request.category,cdf_request.created_date FROM `cdf_request` LEFT JOIN `user` ON user.id = cdf_request.agent WHERE cdf_request.id='$id' ");
                            $cdfID = $cdf_data['id'];
                            $total_commission = $cdf_data['commission_amount'];

                            $cdf_internal = $dbase->queryToWhile_2("SELECT CONCAT(user.first_name,' ', user.last_name) AS `name` ,cdf_internal_share.id, cdf_internal_share.cdfID, cdf_internal_share.agentID , cdf_internal_share.percentage, cdf_internal_share.amount, cdf_internal_share.comment FROM `cdf_internal_share` LEFT JOIN `user` ON user.userID = cdf_internal_share.agentID  WHERE cdf_internal_share.cdfID='$cdfID' ");
                            $cdf_external = $dbase->queryToWhile_2("SELECT `id`, `cdfID`, `name` AS `name` , `percentage`, `amount`, `comment` FROM `cdf_external_share` WHERE `cdfID`='$cdfID' ");
                            $cdf_external_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `cdf_external_share` WHERE `cdfID`='$cdfID' ");
                            $cdf_internal_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `cdf_internal_share` WHERE `cdfID`='$cdfID' ");
                            $external_sum = $cdf_external_sum['sum'];
                            $internal_sum = $cdf_internal_sum['sum'];
                            $gross_commission =  $total_commission - $external_sum;

                           
                            $response = array( 'external_sum' => $external_sum, 'gross_commission' => $gross_commission, 'internal_sum' => $internal_sum, 'CU' => $api_row, 
                            'CDF' => $cdf_data, 'status' => 'success', 'cdf_internal' => array_filter($cdf_internal), 'cdf_external' => array_filter($cdf_external));
                        }
                    }


                    if($mode=='convert-cdf'){
                        
                         if(isset($send->cdf_status) AND isset($send->cdfID) AND isset($send->first_party) AND isset($send->second_party) ){
                                    
                                     $max_id_ = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `max_id` FROM `deal` ");
                                     $max_id = $max_id_['max_id'] + 1;
                                     $date_part = $dbase->dateAnyFormat($full_date, 'Y');
                                     $ref_number_new = 'IRE-' . $date_part . '-TRN-' . $max_id;
                                     
                                     $check_ref = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal` WHERE `ref_number`='$ref_number_new' ");
                                     
                                     if ($check_ref['count'] == 0) {
                                         
                                          $first_party = mysqli_real_escape_string($tcon, $send->first_party);
                                          $second_party = mysqli_real_escape_string($tcon, $send->second_party);
                                    
                                        $cdf_status=mysqli_real_escape_string($tcon, $send->cdf_status);
                                        $cdfID=mysqli_real_escape_string($tcon, $send->cdfID);
                                        $cdf_status_comment=isset($send->cdf_status_comment)?mysqli_real_escape_string($tcon, $send->cdf_status_comment):'';
                                        
                                        // Add Deal
                                        $dealID = $dbase->execute_return_id("INSERT INTO `deal` (`sl_no`,`ref_number`,`first_party`, `second_party`, `created_by`, `created_date`, `modified_by`, `modified_date`) VALUES ('$max_id','$ref_number_new','$first_party','$second_party','$cUser','$full_date','$cUser','$full_date')");
                            
                                        // update CDF
                                        $dbase->execute("UPDATE `cdf_request` SET `status`='$cdf_status',`dealID`='$dealID' WHERE `id`='$cdfID' ");
                                        $dbase->execute("INSERT INTO `cdf_status_log`( `cdfID`, `status`, `comment`, `created_date`, `created_by`, `is_active`) VALUES ('$cdfID','$cdf_status','$cdf_status_comment','$full_date','$cUser','ACTIVE')");
                                    
                               
                                $developer = mysqli_real_escape_string($tcon, $send->developer);
                                $branch = mysqli_real_escape_string($tcon, $send->branch);
                                $source = mysqli_real_escape_string($tcon, $send->source);
                                $lms_id = mysqli_real_escape_string($tcon, $send->lms_id);
                                $property_type = mysqli_real_escape_string($tcon, $send->property_type);
                                $category = mysqli_real_escape_string($tcon, $send->category);
                                $unit_number = mysqli_real_escape_string($tcon, $send->unit_number);
                                $usage = mysqli_real_escape_string($tcon, $send->usage);
                                $location = mysqli_real_escape_string($tcon, $send->location);
                                $project = mysqli_real_escape_string($tcon, $send->project);
                                $size_unit = mysqli_real_escape_string($tcon, $send->size_unit);
                                $maid_room = mysqli_real_escape_string($tcon, $send->maid_room);
                                $size = mysqli_real_escape_string($tcon, $send->size);
                                $building_name = mysqli_real_escape_string($tcon, $send->building_name);
                                $building_number = mysqli_real_escape_string($tcon, $send->building_number);
                                $plot_number = mysqli_real_escape_string($tcon, $send->plot_number);;
                                $bedroom = mysqli_real_escape_string($tcon, $send->bedroom);
                                $community = mysqli_real_escape_string($tcon, $send->community);
                                $deal_date = mysqli_real_escape_string($tcon, $send->deal_date);
                                $contract_start_date = mysqli_real_escape_string($tcon, $send->contract_start_date);
                                $contract_end_date = mysqli_real_escape_string($tcon, $send->contract_end_date);
                                $premise_number = mysqli_real_escape_string($tcon, $send->premise_number);
                                $payment_mode = mysqli_real_escape_string($tcon, $send->payment_mode);
                                $security_deposit = mysqli_real_escape_string($tcon, $send->security_deposit);
                                
                                
                                    $purchase_price = mysqli_real_escape_string($tcon, $send->purchase_price);
                                    $commission_percentage = mysqli_real_escape_string($tcon, $send->commission_percentage);
                                    $commission_amount = mysqli_real_escape_string($tcon, $send->commission_amount);
                                    $VAT_percentage = mysqli_real_escape_string($tcon, $send->VAT_percentage);
                                    $VAT_amount = mysqli_real_escape_string($tcon, $send->VAT_amount);
                                    
                                    $commission_type = mysqli_real_escape_string($tcon, $send->commission_type);
                                    
                                      $dbase->execute("UPDATE `deal` SET `developer`='$developer',`security_deposit`='$security_deposit',`payment_mode`='$payment_mode',`premise_number`='$premise_number',`contract_start_date`='$contract_start_date',`contract_end_date`='$contract_end_date',`maid_room`='$maid_room',`branch`='$branch',`source`='$source',`lms_id`='$lms_id',`community`='$community',`deal_date`='$deal_date',`property_type`='$property_type', `category`='$category', `unit_number`='$unit_number', `property_usage`='$usage', `location`='$location', `project`='$project', `size_unit`='$size_unit', `size`='$size', `building_name`='$building_name', `building_number`='$building_number', `plot_number`='$plot_number', `bedroom`='$bedroom',`modified_by`='$cUser', `modified_date`='$full_date' WHERE `id`='$dealID' ");
                                $check_deal = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`id`,`purchase_price`,`commission_amount`,`gross_commission` FROM `deal` WHERE `id`='$dealID' ");
                                    
                                    
                                          
                                    $dbase->execute("UPDATE `deal` SET `purchase_price`='$purchase_price', `commission_percentage`='$commission_percentage', `commission_amount`='$commission_amount', `VAT_amount`='$VAT_amount', `VAT_percentage`='$VAT_percentage', `gross_commission`='$commission_amount',`commission_type`='$commission_type' WHERE `id`='$dealID' ");
                                    
                                    
                                    $dbase->updateAccountsCalc($dealID, 'tally');
                                    $dbase->checkDealCompletion($dealID);
                                  
                                    
                                    
                                    
                                    
                                    
                                        
                                        $response = array('date' => $date_part, 'status' => 'success', 'dealID' => $dealID);
                                     
                                         
                                     }
                                    
                                    
                        }
                        
                        
                    }


                    
                }
            }
        }
}



echo json_encode($response);
