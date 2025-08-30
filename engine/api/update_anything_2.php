<?php
include "../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;

include "LMS/db/mBase.php";
$mbase = new mBase();
$mcon = $mbase->con;



header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once '../plugins/lib-swift/swift_required.php';
$full_date = date("Y-m-d H:i");
$response = array('status' => 'fail', 'message' => 'Something went wrong Please try again');


$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch("SELECT user.company,user.type,user.userID,user.rank,user.first_name,user.last_name FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $cType = $api_row['type'];
        $cCompany= $api_row['company'];

        if (isset($data->send)) {
            $send = json_decode($data->send);
            if (isset($send->mode)) {

                $mode = $send->mode;

                if (isset($send->id)) {


                    $id = mysqli_real_escape_string($tcon, $send->id);
                    if ($mode == 'delete_document') {
                        if ($cRank == '1' or $cRank == '2') {

                            $doc_data = $dbase->queryto_fetch_api("SELECT `refID`,`file_1`,`doc_for` FROM `attachments` WHERE `id`='$id' ");

                            $path = '../uploads/';
                            if ($doc_data['file_1'] != '') {
                                if (file_exists($path . $doc_data['file_1'])) {
                                    unlink($path . $doc_data['file_1']);
                                }
                            }


                            $dbase->execute("DELETE FROM `attachments` WHERE `id`='$id' ");
                            if ($doc_data['doc_for'] == 'customer') {
                                $refID = $doc_data['refID'];
                                $dbase->checkScore($refID);
                            }

                            $response = array('message' => 'Document deleted successfully', 'status' => 'success');
                        } else {
                            $response = array('status' => 'fail', 'message' => 'You dont have permission to delete documents');
                        }
                    }

                    if ($mode == 'verify_document') {
                        if ($cRank == '1' or $cRank == '2') {
                            $dbase->execute("UPDATE `attachments` SET `verified_by`='$cUser',`verified_date`='$full_date' WHERE `id`='$id' ");
                            $response = array('message' => 'Document verified successfully', 'status' => 'success');
                        } else {
                            $response = array('status' => 'fail', 'message' => 'You dont have permission to verify documents');
                        }
                    }
                }

                
                

                if ($mode == 'delete-cheque-each') {
    if (isset($send->id)) {
        $id = mysqli_real_escape_string($tcon, $send->id);
        if ($id != '') {
            $cheque_data = $dbase->queryto_fetch_api("SELECT `refID` FROM `cheque_request_each` WHERE `id`='$id'");
            if ($cheque_data && isset($cheque_data['refID'])) {
                $refID = $cheque_data['refID'];

                $dbase->execute("DELETE FROM `cheque_request_each` WHERE `id`='$id'");

                $count_data = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `cheque_request_each` WHERE `refID`='$refID'");
                $remaining_count = $count_data['count'] ?? 0;

                if ($remaining_count > 0) {
                    $cheque_list_data = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `total_amount` FROM `cheque_request_each` WHERE `refID`='$refID'");
                    $total_amount = $cheque_list_data['total_amount'] ?? 0;

                    $dbase->execute("UPDATE `cheque_request` SET `amount`='$total_amount' WHERE `id`='$refID'");
                } else {
                    $dbase->execute("DELETE FROM `cheque_request` WHERE `id`='$refID'");
                }
                $response = array('message' => 'Data updated successfully', 'status' => 'success');
            } else {
                $response = array('message' => 'Invalid cheque ID', 'status' => 'error');
            }
        }
    }
}



                if ($mode == 'cancel_transaction') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        if ($id != '') {
                            $dbase->execute("UPDATE `deal` SET `cancelled`=1 , `modified_by` ='$cUser', `modified_date`='$full_date' WHERE `id`='$id' ");
                            $response = array('message' => 'Data updated successfully', 'status' => 'success');
                        }
                    }
                }


                if ($mode == 'restore_transaction') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        if ($id != '') {
                            $dbase->execute("UPDATE `deal` SET `cancelled`=''  WHERE `id`='$id' ");
                            $response = array('message' => 'Data updated successfully', 'status' => 'success');
                        }
                    }
                }




  if ($mode == 'add-staff-income') {

                if (isset($send->pay_amount) and isset($send->pay_date) and isset($send->purpose) and isset($send->action)) {

                    $action = mysqli_real_escape_string($tcon, $send->action);
                    $pay_amount = mysqli_real_escape_string($tcon, $send->pay_amount);
                    $purpose = mysqli_real_escape_string($tcon, $send->purpose);
                    $comment = mysqli_real_escape_string($tcon, $send->comment);
                    $userid = mysqli_real_escape_string($tcon, $send->userid);
                    $pay_date = mysqli_real_escape_string($tcon, $send->pay_date);
                    $income_type = mysqli_real_escape_string($tcon, $send->income_type);
                    
                    if ($action == 'add') {
                        $dbase->execute("INSERT INTO `incomes` (`income_type`,`purpose`, `comment`, `userID`, `dated`, `amount`, `created_date`, `created_by`) VALUES ('$income_type','$purpose','$comment','$userid','$pay_date','$pay_amount','$full_date','$cUser') ");
                    } elseif ($action == 'edit' and isset($send->id)) {

                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("UPDATE `incomes` SET `purpose`='$purpose', `comment`='$comment', `userID`='$userid', `dated`='$pay_date', `amount`='$pay_amount', `modified_date`='$full_date', `modified_by`='$cUser',`income_type`='$income_type' WHERE `id`='$id' ");
                    }

                    $response = array('status' => 'success');
                }
            }




                if ($mode == 'edit-doc-data') {
                    if (isset($send->attachID) and isset($send->doc_type)) {


                        $doc_type = mysqli_real_escape_string($tcon, $send->doc_type);
                        $attachID = mysqli_real_escape_string($tcon, $send->attachID);
                        $title = mysqli_real_escape_string($tcon, $send->title);
                        $expiry = mysqli_real_escape_string($tcon, $send->expiry);
                        $screening = mysqli_real_escape_string($tcon, $send->screening);
                        $doc_number = mysqli_real_escape_string($tcon, $send->doc_number);
                        $passport_type = mysqli_real_escape_string($tcon, $send->passport_type);
                        $doc_issued_date = mysqli_real_escape_string($tcon, $send->doc_issued_date);
                        $doc_issued_country = mysqli_real_escape_string($tcon, $send->doc_issued_country);
                        $issued_place = mysqli_real_escape_string($tcon, $send->issued_place);
                        $issued_authority = mysqli_real_escape_string($tcon, $send->issued_authority);

                        $check_inc_data = $dbase->queryto_fetch_api("SELECT `refID`,`doc_for`,COUNT(*) AS `count`  FROM `attachments` WHERE `id`='$attachID' ");
                        $refID = $check_inc_data['refID'];
                        if ($attachID != '' and  $doc_type != '' and $check_inc_data['count'] == 1) {

                            if ($check_inc_data['doc_for'] == 'customer') {

                                $dbase->execute("UPDATE `attachments` SET `doc_issued_authority`='$issued_authority',`issued_place`='$issued_place',`doc_issued_country`='$doc_issued_country',`doc_issued_date`='$doc_issued_date',`passport_type`='$passport_type',`screening`='$screening',`doc_name`='$title',`doc_type`='$doc_type',`doc_number`='$doc_number',`doc_expiry_date`='$expiry' WHERE `id`='$attachID' ");
                                $dbase->checkScore($refID);
                                $dbase->checkAMLFull($refID);
                                $response = array('message' => 'Data updated successfully', 'status' => 'success');
                            } elseif ($check_inc_data['doc_for'] == 'deal') {
                                $dbase->execute("UPDATE `attachments` SET `doc_name`='$title',`doc_type`='$doc_type',`doc_number`='$doc_number',`doc_expiry_date`='$expiry' WHERE `id`='$attachID' ");
                                $dbase->checkDealScore($refID);
                                $response = array('message' => 'Data updated successfully', 'status' => 'success');
                            } elseif ($check_inc_data['doc_for'] == 'internal_user') {
                                $dbase->execute("UPDATE `attachments` SET `doc_issued_authority`='$issued_authority',`issued_place`='$issued_place',`doc_issued_date`='$doc_issued_date',`passport_type`='$passport_type',`doc_name`='$title',`doc_type`='$doc_type',`doc_number`='$doc_number',`doc_expiry_date`='$expiry' WHERE `id`='$attachID' ");
                                $dbase->checkScoreUser($refID);
                                $response = array('message' => 'Data updated successfully', 'status' => 'success');
                            } else {
                                $dbase->execute("UPDATE `attachments` SET `doc_issued_authority`='$issued_authority',`issued_place`='$issued_place',`doc_issued_date`='$doc_issued_date',`passport_type`='$passport_type',`doc_name`='$title',`doc_type`='$doc_type',`doc_number`='$doc_number',`doc_expiry_date`='$expiry' WHERE `id`='$attachID' ");
                                $response = array('message' => 'Data updated successfully', 'status' => 'success');
                            }
                        }
                    }
                }




                if ($mode == 'update_password') {
                    if (isset($send->password)) {
                        $password = mysqli_real_escape_string($tcon, $send->password);
                        $password_md5 = md5($password);
                        if ($password != '' and strlen($password) > 5) {
                            $dbase->execute("UPDATE `user_login` SET `password`='$password_md5' WHERE `userID`='$cUser' ");
                            $response = array('message' => 'Password updated successfully', 'status' => 'success');
                        }
                    }
                }


                if ($mode == 'add_external_user') {
                    if (isset($send->name) and isset($send->phone) and isset($send->type) and isset($send->action)) {

                        $action = mysqli_real_escape_string($tcon, $send->action);
                        $name = mysqli_real_escape_string($tcon, $send->name);
                        $user_type = mysqli_real_escape_string($tcon, $send->type);
                        $phone = mysqli_real_escape_string($tcon, $send->phone);
                        $country = isset($send->nationality) ? mysqli_real_escape_string($tcon, $send->nationality) : '';
                        $gender = isset($send->nationality) ? mysqli_real_escape_string($tcon, $send->gender) : '';
                        $dob = isset($send->dob) ? mysqli_real_escape_string($tcon, $send->dob) : '';
                        $email = isset($send->email) ? mysqli_real_escape_string($tcon, $send->email) : '';
                        $address = isset($send->address) ? mysqli_real_escape_string($tcon, $send->address) : '';
                        $brn = mysqli_real_escape_string($tcon, $send->brn);
                        $company = mysqli_real_escape_string($tcon, $send->company);

                        if ($action == 'add') {

                            // $check_phone = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `external_user` WHERE `phone`<>'' ");

                            // if ($check_phone['count'] == 0) {
                            $insID = $dbase->execute_return_id("INSERT `external_user` (`brn`,`company`,`gender`,`type`, `name`, `phone`, `email`, `address`,`date_of_birth`,`country`, `created_date`, `created_by`, `status`,`last_updated_by`,`last_updated`)VALUE('$brn','$company','$gender','$user_type','$name','$phone','$email','$address','$dob','$country','$full_date','$cUser','ACT','$cUser','$full_date') ");
                            // }
                        }
                        if ($action == 'edit' and isset($send->id)) {
                            $id = mysqli_real_escape_string($tcon, $send->id);
                            // $check_email = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `user` WHERE  `phone`<>'' AND `id`<>'$id' ");
                            // if ($check_email['count'] == 0) {

                            $dbase->execute("UPDATE `external_user` SET `brn`='$brn',`company`='$company',`type`='$user_type',`gender`='$gender',`name`='$name',`phone`='$phone',`date_of_birth`='$dob',`email`='$email',`address`='$address',`country`='$country',`last_updated`='$full_date',`last_updated_by`='$cUser' WHERE `id`='$id' ");
                            // }
                        }

                        $response = array('message' => 'User data updated successfully', 'status' => 'success');
                    }
                }

                if ($mode == 'add-deal-agent') {
                    if (isset($send->agents) and isset($send->dealID)) {

                        $dealID = mysqli_real_escape_string($tcon, $send->dealID);
                        $agents = json_decode($send->agents);



                        $i = 1;
                        foreach (array_filter($agents) as $key_ag => $value_ag) {

                            $agentID = $value_ag->userID;
                            $check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal_agent` WHERE `agentID`='$agentID' AND `dealID`='$dealID' ");
                            if ($check['count'] == 0) {
                                $i = $i + 1;
                                $dbase->execute("INSERT INTO `deal_agent` (`agentID`, `dealID`, `created_date`, `created_by`, `modified_date`, `modified_by`) VALUES ('$agentID','$dealID','$full_date','$cUser','$full_date','$cUser') ");
                            }
                        }
                        $dbase->execute("DELETE FROM `deal_internal_share` WHERE `dealID`='$dealID'  ");
                        if ($i > 0) {
                            $response = array('message' => 'Deal data updated successfully', 'status' => 'success');
                            $dbase->updateAccountsCalc($dealID, 'sharing-net');
                        }
                    }
                }

                if ($mode == 'delete-deal-agent-dummy') {
                    if (isset($send->agent) and isset($send->dealID)) {

                        $dealID = mysqli_real_escape_string($trcon, $send->dealID);
                        $agentID = mysqli_real_escape_string($tcon, $send->agent);


                        $check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal_internal_share` WHERE `dealID`='$dealID' AND `agentID`='$agentID' ");
                        // if ($check['count'] == 0) {
                        $dbase->execute("DELETE FROM `deal_agent` WHERE `dealID`='$dealID' AND `agentID`='$agentID' ");
                        $dbase->execute("DELETE FROM `deal_internal_share` WHERE `dealID`='$dealID'  ");
                        $dbase->updateAccountsCalc($dealID, 'sharing-net');
                        $response = array('message' => 'Deal data updated successfully', 'status' => 'success');
                        // }
                    }
                }






                if ($mode == 'add_internal_user') {
                    if (isset($send->f_name) and isset($send->phone) and isset($send->type)) {

                        $branch = mysqli_real_escape_string($tcon, $send->branch);
                        $action = mysqli_real_escape_string($tcon, $send->action);
                        $first_name = mysqli_real_escape_string($tcon, $send->f_name);
                        $last_name = mysqli_real_escape_string($tcon, $send->l_name);
                        $user_type = mysqli_real_escape_string($tcon, $send->type);

                        $rank = '4';
                        if ($user_type == 'AG') {
                            $rank = '4';
                        }
                        if ($user_type == 'AC') {
                            $rank = '1';
                        }
                        if ($user_type == 'AD') {
                            $rank = '2';
                        } else {
                            $rank = '2';
                        }


                        $phone = mysqli_real_escape_string($tcon, $send->phone);
                        $email = isset($send->email) ? mysqli_real_escape_string($tcon, $send->email) : '';
                        $job = isset($send->job) ? mysqli_real_escape_string($tcon, $send->job) : '';
                        $gender = isset($send->gender) ? mysqli_real_escape_string($tcon, $send->gender) : '';
                        $date_of_birth = isset($send->dob) ? mysqli_real_escape_string($tcon, $send->dob) : '';
                        $address = isset($send->address) ? mysqli_real_escape_string($tcon, $send->address) : '';
                        $commission_percentage = isset($send->commission_percentage) ? mysqli_real_escape_string($tcon, $send->commission_percentage) : '';
                        $salary = isset($send->salary) ? mysqli_real_escape_string($tcon, $send->salary) : '';
                        $brn = isset($send->brn) ? mysqli_real_escape_string($tcon, $send->brn) : '';
                        $nationality = isset($send->nationality) ? mysqli_real_escape_string($tcon, $send->nationality) : '';
                        $color = isset($send->color) ? mysqli_real_escape_string($tcon, $send->color) : 'success';
                        $join_date = isset($send->join_date) ? mysqli_real_escape_string($tcon, $send->join_date) : '';
                        $position = isset($send->position) ? mysqli_real_escape_string($tcon, $send->position) : '';
                        $reporting_manager = isset($send->reporting_manager) ? mysqli_real_escape_string($tcon, $send->reporting_manager) : '';
                        $advance_commission = isset($send->advance_commission) ? mysqli_real_escape_string($tcon, $send->advance_commission) : '';
                        $emp_id = isset($send->emp_id) ? mysqli_real_escape_string($tcon, $send->emp_id) : '';
                        $biometric_id = isset($send->biometric_id) ? mysqli_real_escape_string($tcon, $send->biometric_id) : '';
                        $op_balance = isset($send->op_balance) ? mysqli_real_escape_string($tcon, $send->op_balance) : '';
                        $pay_type = isset($send->pay_type) ? mysqli_real_escape_string($tcon, $send->pay_type) : '';
                        $package = isset($send->package) ? mysqli_real_escape_string($tcon, $send->package) : '';
                        $department = isset($send->department) ? mysqli_real_escape_string($tcon, $send->department) : '';
                        $multiple_factor = isset($send->multiple_factor) ? mysqli_real_escape_string($tcon, $send->multiple_factor) : '';


                        if ($action == 'add') {
                            $check_email = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `user` WHERE `email`='$email' and `email`<>'' ");

                            if ($check_email['count'] == 0) {
                                $userID = uniqid();
                                $insID = $dbase->execute_return_id("INSERT `user` (`department`,`multiple_factor`,`payment_package`,`pay_type`,`biometric_id`,`emp_id`,`reporting_manager`,`position`,`join_date`,`branch`,`salary`,`country`,`date_of_birth`,`address`,`userID`, `rank`,`type`, `first_name`, `last_name`, `phone`, `email`, `gender`, `job`, `color`, `modified_by`, `modified_date`, `created_by`, `created_date`)VALUE('$department','$multiple_factor','$package','$pay_type','$biometric_id','$emp_id','$reporting_manager','$position','$join_date','$branch','$salary','$nationality','$date_of_birth','$address','$userID','$rank','$user_type','$first_name','$last_name','$phone','$email','$gender','$job','$color','$cUser','$full_date','$cUser','$full_date') ");
                                $dbase->execute("INSERT INTO `agent`(`advance_commission`, `userID`, `category`, `brn`, `commission_percentage`) VALUES ('$advance_commission','$insID','','$brn','$commission_percentage')");
                                $dbase->checkScoreUser($insID);
                                $dbase->execute("INSERT INTO `opening_balance`( `userID`, `year`, `amount`) VALUES ('$userID','2022','$op_balance')");
                                $response = array('message' => 'Data updated successfully', 'status' => 'success', 'id' => $insID);
                            } else {
                                $response = array('message' => 'User already exist', 'status' => 'fail');
                            }
                        }
                        if ($action == 'edit') {
                            if ($api_row['rank'] < 3) {
                                $id = mysqli_real_escape_string($tcon, $send->id);
                                $check_email = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `user` WHERE `email`='$email' and `email`<>'' AND `id`<>'$id' ");
                                $check_user = $dbase->queryto_fetch_api("SELECT `userID` FROM `user` WHERE  `id`='$id' ");
                                $userID = $check_user['userID'];
                                if ($check_email['count'] == 0) {
                                    $dbase->execute("UPDATE `user` SET `department`='$department',`multiple_factor`='$multiple_factor',`payment_package`='$package',`type`='$user_type',`pay_type`='$pay_type',`biometric_id`='$biometric_id',`emp_id`='$emp_id',`reporting_manager`='$reporting_manager',`position`='$position',`join_date`='$join_date',`branch`='$branch',`salary`='$salary',`country`='$nationality',`date_of_birth`='$date_of_birth',`address`='$address',`rank`='$rank', `first_name`='$first_name', `last_name`='$last_name', `phone`='$phone', `email`='$email', `gender`='$gender', `job`='$job', `color`='$color', `modified_by`='$cUser', `modified_date`='$full_date' WHERE `id`='$id' ");
                                    $dbase->execute("UPDATE `agent` SET `advance_commission`='$advance_commission',`brn`='$brn',`commission_percentage`='$commission_percentage' WHERE `userID`='$id'");
                                    $dbase->checkScoreUser($id);
                                    $dbase->execute("DELETE FROM `opening_balance` WHERE `userID`= '$userID' ");
                                    $dbase->execute("INSERT INTO `opening_balance`( `userID`, `year`, `amount`) VALUES ('$userID','2022','$op_balance')");
                                    $response = array('message' => 'Data updated successfully', 'status' => 'success');
                                } else {
                                    $response = array('message' => 'email already used', 'status' => 'fail');
                                }
                            }
                        }
                    }
                }

                if ($mode == 'add-expense-param') {
                    if (isset($send->name)) {
                        $name = mysqli_real_escape_string($tcon, $send->name);
                        if ($name != '') {
                            $slug = $dbase->createSlug($name);
                            $check = $dbase->queryto_fetch_api("SELECT COUNT(*) as `count`,`status`,`id` FROM `budget_template` WHERE (`slug`='$slug' OR `title` = '$name' )");

                            if ($check['count'] == 0 and $check['status'] != 'DEA') {
                                $dbase->execute("INSERT INTO `budget_template`( `title`, `slug`, `type`) VALUES ('$name','$slug','operation_budget')");
                                $response = array('status' => 'success');
                            } elseif ($check['count'] != 0 and $check['status'] == 'DEA') {
                                $idd = $check['id'];
                                $dbase->execute("UPDATE `budget_template` SET `status`='' WHERE `id`='$idd' ");
                                $response = array('status' => 'success');
                            } else {
                                $response = array('status' => 'fail', 'msg' => 'Category name is already in use ');
                            }
                        }
                    }
                }

                if ($mode == 'delete-expense-param') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("UPDATE `budget_template` SET `status`='DEA' WHERE `id`='$id' ");
                        $response = array('status' => 'success');
                    }
                }


                if ($mode == 'add-sub-param') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $items = mysqli_real_escape_string($tcon, $send->items);
                        $items = trim($items, ',');
                        $dbase->execute("UPDATE `budget_template` SET `items`='$items' WHERE `id`='$id' ");
                        $response = array('status' => 'success');
                    }
                }


                if ($mode == 'enable-user') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("UPDATE `user` SET `status`='' WHERE `id`='$id' ");
                        
                        $user_check = $dbase->queryto_fetch_api("SELECT user.userID FROM `user` WHERE `id`='$id' ");
                        $disUserID = $user_check['userID'];
                        $dbase->execute("UPDATE `user_login` SET `status`='0' WHERE `userID`='$disUserID' ");
                        
                        $response = array('status' => 'success');
                    }
                }


                if ($mode == 'disable-user') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("UPDATE `user` SET `status`='DEA' WHERE `id`='$id' ");
                        
                        $user_check = $dbase->queryto_fetch_api("SELECT user.userID FROM `user` WHERE `id`='$id' ");
                        $disUserID = $user_check['userID'];
                        $dbase->execute("UPDATE `user_login` SET `status`='1' WHERE `userID`='$disUserID' ");
                        $dbase->execute("DELETE FROM `user_access_log` WHERE `userID`='$disUserID' ");
                        
                        $response = array('status' => 'success');
                    }
                }

                if ($mode == 'edit-deal-ref-number') {

                    if (isset($send->ref) and isset($send->dealID)) {
                        $dealID = mysqli_real_escape_string($tcon, $send->dealID);
                        $ref = mysqli_real_escape_string($tcon, $send->ref);
                        if ($dealID != '' and $ref != '') {

                            $deal_data = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal` WHERE `ref_number`='$ref' ");
                            if ($deal_data['count'] == 0) {
                                $dbase->execute("UPDATE `deal` SET `ref_number`='$ref' WHERE `id`='$dealID' ");
                                $response = array('status' => 'success');
                            } else {
                                $response = array('status' => 'fail', 'message' => 'REF NUMBER is not vaid');
                            }
                        }
                    }
                }

                if ($mode == 'delete_transaction') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        if ($id != '') {
                            $dbase->execute("UPDATE `deal` SET `deleted`=1  WHERE `id`='$id' ");

                            // $dbase->execute("DELETE FROM `deal`  WHERE `id`='$id' ");




                            // $doc_loop = $dbase->queryToWhile_2("SELECT `refID`,`file_1` FROM `attachments` WHERE `doc_for`='deal' AND `refID`='$id' ");
                            // foreach (array_filter($doc_loop) as $key_lo => $key_val) {
                            //     $path = '../uploads/';
                            //     if ($key_val['file_1'] != '') {
                            //         if (file_exists($path . $key_val['file_1'])) {
                            //             unlink($path . $key_val['file_1']);
                            //         }
                            //     }
                            // }
                            // $dbase->execute("DELETE FROM `attachments`  WHERE `doc_for`='deal' AND `refID`='$id' ");
                            // $dbase->execute("DELETE FROM `deal_external_share`  WHERE  `dealID`='$id' ");
                            // $dbase->execute("DELETE FROM `other_expenses`  WHERE `dealID`='$id' ");
                            // $dbase->execute("DELETE FROM `deal_internal_share`  WHERE `dealID`='$id' ");

                            $response = array('message' => 'Data updated successfully', 'status' => 'success');
                        }
                    }
                }

                if ($mode == 'delete_customer') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        if ($id != '') {

                            $deal_count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal` WHERE `second_party`='$id' OR `first_party`='$id' ");
                            $external_share_count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal_external_share` WHERE `user_type`='customer' AND `userID`='$id' ");
                            if ($external_share_count['count'] == 0 and $deal_count['count'] == 0) {


                                $doc_loop = $dbase->queryToWhile_2("SELECT `refID`,`file_1` FROM `attachments` WHERE `doc_for`='customer' AND `refID`='$id' ");
                                foreach (array_filter($doc_loop) as $key_lo => $key_val) {
                                    $path = '../uploads/';
                                    if ($key_val['file_1'] != '') {
                                        if (file_exists($path . $key_val['file_1'])) {
                                            unlink($path . $key_val['file_1']);
                                        }
                                    }
                                }
                                $dbase->execute("DELETE FROM `attachments`  WHERE `doc_for`='customer' AND `refID`='$id' ");
                                $dbase->execute("DELETE FROM `bank_details`  WHERE `user_type`='customer' AND `customerID`='$id' ");
                                $dbase->execute("DELETE FROM `customer` WHERE `id`='$id' ");

                                $response = array('message' => 'Customer data deleted updated successfully', 'status' => 'success');
                            } else {
                                $response = array('message' => 'Customer data is associated with transactions', 'status' => 'fail');
                            }
                        }
                    }
                }


                if ($mode == 'delete_transaction') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        if ($id != '') {
                            $dbase->execute("DELETE FROM `deal`  WHERE `id`='$id' ");




                            $doc_loop = $dbase->queryToWhile_2("SELECT `refID`,`file_1` FROM `attachments` WHERE `doc_for`='deal' AND `refID`='$id' ");
                            foreach (array_filter($doc_loop) as $key_lo => $key_val) {
                                $path = '../uploads/';
                                if ($key_val['file_1'] != '') {
                                    if (file_exists($path . $key_val['file_1'])) {
                                        unlink($path . $key_val['file_1']);
                                    }
                                }
                            }
                            $dbase->execute("DELETE FROM `attachments`  WHERE `doc_for`='deal' AND `refID`='$id' ");
                            $dbase->execute("DELETE FROM `deal_external_share`  WHERE  `dealID`='$id' ");
                            $dbase->execute("DELETE FROM `other_expenses`  WHERE `dealID`='$id' ");
                            $dbase->execute("DELETE FROM `deal_internal_share`  WHERE `dealID`='$id' ");
                            $dbase->execute("DELETE FROM `deal_accounts_calc`  WHERE `dealID`='$id' ");


                            $response = array('message' => 'Data updated successfully', 'status' => 'success');
                        }
                    }
                }


                if ($mode == 'delete_external_user') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $all_data = $dbase->queryto_fetch_api("SELECT COUNT(*),`type` FROM `external_user` WHERE `id`='$id' ");
                        $current_type = $all_data['type'];
                        if ($id != '') {
                            $used_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`  FROM `deal_external_share` WHERE `userID`='$id' ");
                            if ($used_check['count'] > 0) {
                                $dbase->execute("UPDATE `external_user` SET `status`='DEA' WHERE `id`='$id' ");
                                $response = array('message' => 'Data updated successfully', 'status' => 'success');
                            } else {
                                $doc_loop = $dbase->queryToWhile_2("SELECT `refID`,`file_1` FROM `attachments` WHERE `doc_for`='external_user' AND `refID`='$id' ");
                                foreach (array_filter($doc_loop) as $key_lo => $key_val) {

                                    $path = '../uploads/';
                                    if ($key_val['file_1'] != '') {
                                        if (file_exists($path . $key_val['file_1'])) {
                                            unlink($path . $key_val['file_1']);
                                        }
                                    }
                                }
                                $dbase->execute("DELETE FROM `attachments`  WHERE `doc_for`='external_user' AND `refID`='$id' ");
                                $dbase->execute("DELETE FROM `external_user` WHERE `id`='$id' AND `type`='$current_type' ");
                                $dbase->execute("DELETE FROM `bank_details` WHERE `customerID`='$id' AND `user_type`='$current_type' ");
                                $response = array('message' => 'Data updated successfully', 'status' => 'success');
                            }
                        }
                    }
                }

                if ($mode == 'delete_user') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        if ($id != '') {
                            $dbase->execute("UPDATE `user` SET `status`='DEA' WHERE `id`='$id' ");
                            $response = array('message' => 'Data updated successfully', 'status' => 'success');
                        }
                    }
                }


                if ($mode == 'edit_doctype') {
                    if (isset($send->id) and isset($send->doc_type)) {
                        $doc_type = mysqli_real_escape_string($tcon, $send->doc_type);
                        $id_number = isset($send->id_number) ? mysqli_real_escape_string($tcon, $send->id_number) : '';
                        if ($id != '') {
                            $dbase->execute("UPDATE `attachments` SET `doc_type`='$doc_type',`doc_number`='$id_number' WHERE `id`='$id' ");
                            $response = array('message' => 'Data updated successfully', 'status' => 'success');
                        }
                    }
                }

                if ($mode == 'activate_user') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        if ($id != '') {
                            $dbase->execute("UPDATE `user` SET `status`='ACT' WHERE `id`='$id' ");
                            $response = array('message' => 'Data updated successfully', 'status' => 'success');
                        }
                    }
                }

                if ($mode == 'delete-joint-party') {
                    if (isset($send->customerID) and isset($send->dealID)) {
                        $customerID = mysqli_real_escape_string($tcon, $send->customerID);
                        $dealID = mysqli_real_escape_string($tcon, $send->dealID);
                        if ($customerID != '' and $dealID != '') {
                            $dbase->execute("DELETE FROM `joint_party` WHERE `userID`='$customerID' AND `dealID`='$dealID' ");
                            $response = array('message' => 'Data removed successfully', 'status' => 'success');
                        }
                    }
                }




                if ($mode == 'delete_external_share') {

                    if (isset($send->id)) {

                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $check_external = $dbase->queryto_fetch_api("SELECT deal.commission_amount,deal.final_VAT,deal_external_share.VAT_amount AS `ext_VAT_amount` ,deal.VAT_amount,deal.VAT_percentage,deal_external_share.share_amount,deal.id AS `dealID`,COUNT(*) AS `count` FROM `deal_external_share` LEFT JOIN `deal` ON deal.id = deal_external_share.dealID  WHERE deal_external_share.id='$id' ");
                        $dealID = $check_external['dealID'];

                        $parent_commission_amount = $check_external['commission_amount'];




                        $check_external_count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(`share_amount`) AS `extSum` FROM `deal_external_share` WHERE dealID='$dealID' ");

                        if ($check_external_count['extSum'] > 0) {
                            $total_ext_sum = $check_external_count['extSum'];
                        } else {
                            $total_ext_sum = 0;
                        }
                        $other_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `other_expenses` WHERE `dealID`='$dealID'  ");
                        $other_sum_amount = $other_sum['sum'];

                        $ext_share_amount = $check_external['share_amount'];
                        $gross_commission = ($parent_commission_amount - $total_ext_sum - $other_sum_amount) +  $ext_share_amount;



                        if ($check_external_count == 1) {
                            $final_VAT = ($check_external['VAT_percentage'] * $check_external['commission_amount']) / 100;
                            $commission_type = 'direct';
                        } elseif ($check_external_count > 1) {
                            if (is_numeric($check_external['final_VAT'])) {
                                $final_VAT = $check_external['final_VAT']  + $check_external['ext_VAT_amount'];
                            }
                            $commission_type = 'referral';
                        }


                        $new_amount_A_A = 0;
                        $final = 0;
                        $new_amount_A_I = 0;
                        $internal_loop = $dbase->queryToWhile_2("SELECT `id`, `dealID`, `agentID`, `percentage_A_A`, `amount_A`, `percentage_A_I`, `amount_I`,`final_agent_amount` FROM `deal_internal_share` WHERE `dealID`='$dealID' AND `id`<>'' ");
                        foreach (array_filter($internal_loop) as $int_key => $int_val) {

                            $internal_each_id = $int_val['id'];

                            $new_amount_A_A = ($int_val['percentage_A_A'] * $gross_commission) / 100;
                            $new_amount_A_I = ($int_val['percentage_A_I'] * $new_amount_A_A) / 100;
                            $final = $new_amount_A_A - $new_amount_A_I;

                            $dbase->execute("UPDATE `deal_internal_share` SET `final_agent_amount`='$new_amount_A_I',`amount_A` = '$new_amount_A_A',`amount_I`='$final' WHERE `id`='$internal_each_id' ");
                        }


                        $dbase->execute("UPDATE `deal` SET `commission_type`='$commission_type',`final_VAT`='$final_VAT',`gross_commission`='$gross_commission' WHERE `id`='$dealID' ");
                        $dbase->execute("DELETE FROM `deal_external_share`  WHERE `id`='$id' ");

                        $dbase->updateAccountsCalc($id, 'tally');
                        $dbase->updateAccountsCalc($dealID, 'sharing-net');
                        $response = array('message' => 'External sharing deleted successfully', 'status' => 'success');
                    }
                }



                if ($mode == 'add-customer') {

                    if (isset($send->name) and isset($send->ref_number)) {
                        $mainID = '';
                        $action = 'add';
                        if (isset($send->id)) {
                            $mainID = mysqli_real_escape_string($tcon, $send->id);
                            if ($mainID != '') {
                                $customer_data = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`id` FROM `customer` WHERE `id`='$mainID' ");
                                $mainID = $customer_data['id'];
                                $action = 'edit';
                            }
                        }

                        $premium = (isset($send->premium) && $send->premium != '') ? mysqli_real_escape_string($tcon, $send->premium) : '';
                        $initial = (isset($send->initial) && $send->initial != '') ? mysqli_real_escape_string($tcon, $send->initial) : '';
                        $ref_number = (isset($send->ref_number) && $send->ref_number != '') ? mysqli_real_escape_string($tcon, $send->ref_number) : '';
                        $designation = (isset($send->designation) && $send->designation != '') ? mysqli_real_escape_string($tcon, $send->designation) : '';
                        $name = (isset($send->name) && $send->name != '') ? mysqli_real_escape_string($tcon, $send->name) : '';
                        $nationality = (isset($send->nationality) && $send->nationality != '') ? mysqli_real_escape_string($tcon, $send->nationality) : '';
                        $dob = (isset($send->dob) && $send->dob != '') ? mysqli_real_escape_string($tcon, $send->dob) : '';
                        $address_1 = (isset($send->address_1) && $send->address_1 != '') ? mysqli_real_escape_string($tcon, $send->address_1) : '';
                        $address_2 = (isset($send->address_2) && $send->address_2 != '') ? mysqli_real_escape_string($tcon, $send->address_2) : '';
                        $industry = (isset($send->industry) && $send->industry != '') ? mysqli_real_escape_string($tcon, $send->industry) : '';
                        $employment_type = (isset($send->employment_type) && $send->employment_type != '') ? mysqli_real_escape_string($tcon, $send->employment_type) : '';
                        $gender = (isset($send->gender) && $send->gender != '') ? mysqli_real_escape_string($tcon, $send->gender) : '';
                        $TRN = (isset($send->TRN) && $send->TRN != '') ? mysqli_real_escape_string($tcon, $send->TRN) : '';
                        $customer_type = (isset($send->customer_type) && $send->customer_type != '') ? mysqli_real_escape_string($tcon, $send->customer_type) : 'individual';
                        $corporate_type = (isset($send->corporate_type) && $send->corporate_type != '') ? mysqli_real_escape_string($tcon, $send->corporate_type) : '';

                        $email_1 = (isset($send->email_1) && $send->email_1 != '') ? mysqli_real_escape_string($tcon, $send->email_1) : '';
                        $email_2 = (isset($send->email_2) && $send->email_2 != '') ? mysqli_real_escape_string($tcon, $send->email_2) : '';
                        $phone_1 = (isset($send->phone_1) && $send->phone_1 != '') ? mysqli_real_escape_string($tcon, $send->phone_1) : '';
                        $phone_2 = (isset($send->phone_2) && $send->phone_2 != '') ? mysqli_real_escape_string($tcon, $send->phone_2) : '';
                        $emirate = (isset($send->emirate) && $send->emirate != '') ? mysqli_real_escape_string($tcon, $send->emirate) : '';
                        $fund_source = (isset($send->fund_source) && $send->fund_source != '') ? mysqli_real_escape_string($tcon, $send->fund_source) : '';
                        $is_resident = (isset($send->is_resident) && $send->is_resident != '') ? mysqli_real_escape_string($tcon, $send->is_resident) : '';

                        $birth_place = (isset($send->birth_place) && $send->birth_place != '') ? mysqli_real_escape_string($tcon, $send->birth_place) : '';
                        $work_location = (isset($send->work_location) && $send->work_location != '') ? mysqli_real_escape_string($tcon, $send->work_location) : '';
                        $current_employer = (isset($send->current_employer) && $send->current_employer != '') ? mysqli_real_escape_string($tcon, $send->current_employer) : '';
                        $current_resident = (isset($send->current_resident) && $send->current_resident != '') ? mysqli_real_escape_string($tcon, $send->current_resident) : '';

                        $pc_name = (isset($send->pc_name) && $send->pc_name != '') ? $send->pc_name : '';
                        $pc_phone = (isset($send->pc_phone) && $send->pc_phone != '') ? $send->pc_phone : '';
                        $pc_email = (isset($send->pc_email) && $send->pc_email != '') ? $send->pc_email : '';
                        $pc_company = (isset($send->pc_company) && $send->pc_company != '') ? $send->pc_company : '';
                        $city = (isset($send->city) && $send->city != '') ? $send->city : '';
                        $zip = (isset($send->zip) && $send->zip != '') ? $send->zip : '';
                        

                        if ($action == 'add' and $ref_number != '') {

                            $mainID = $dbase->execute_return_id("INSERT INTO `customer` (`zip`,`city`,`current_resident`,`current_employer`,`birth_place`,`work_location`,`premium`,`fund_source`,`emirate`,`is_resident`,`initial`,`designation`,`industry`, `ref_number`, `name`,`gender`, `date_of_birth`, `nationality`, `address_1`, `address_2`, `employment_type`, `created_date`, `created_by`, `modified_date`, `modfied_by`, `customer_status`,`TRN`,`corporate_type`,`customer_type`,`email`,`email_2`,`phone_1`,`phone_2`) VALUES ('$zip','$city','$current_resident','$current_employer','$birth_place','$work_location','$premium','$fund_source','$emirate','$is_resident','$initial','$designation','$industry','$ref_number','$name','$gender','$dob','$nationality','$address_1','$address_2','$employment_type','$full_date','$cUser','$full_date','$cUser','ACT','$TRN','$corporate_type','$customer_type','$email_1','$email_2','$phone_1','$phone_2')");

                            $dbase->checkCustomerCompletion($mainID);

                            if ($customer_type == 'corporate' and $pc_name != '' and ($pc_phone != '' or $pc_email != '')) {
                                $dbase->execute("INSERT INTO `contacting_person` (`name`,`phone`,`email`,`company`,`customerID`,`created_by`,`created_date`)VALUES('$pc_name','$pc_phone','$pc_email','$pc_company','$mainID','$cUser','$full_date') ");
                            }

                            $dbase->checkAMLFull($mainID);
                            
                      
                            
                            $response = array('status' => 'success', 'id' => $mainID);
                        }
                        if ($action == 'edit' and $mainID != '') {

                            $dbase->execute("UPDATE `customer` SET `zip`='$zip',`city`='$city',`current_resident`='$current_resident',`current_employer`='$current_employer',`work_location`='$work_location',`birth_place`='$birth_place',`premium`='$premium',`fund_source`='$fund_source',`emirate`='$emirate',`is_resident`='$is_resident',`initial`='$initial',`designation`='$designation',`email_2`='$email_2',`email`='$email_1',`phone_2`='$phone_2',`phone_1`='$phone_1',`name`='$name', `gender`='$gender', `date_of_birth`='$dob', `nationality`='$nationality', `address_1`='$address_1', `address_2`='$address_2', `employment_type`='$employment_type',`industry`='$industry', `modified_date`='$full_date', `modfied_by`='$cUser', `customer_status`='ACT',`TRN`='$TRN',`corporate_type`='$corporate_type',`customer_type`='$customer_type' WHERE `id`='$mainID' ");
                            $dbase->checkCustomerCompletion($mainID);

                            if ($customer_type == 'corporate' and $pc_name != '' and ($pc_phone != '' or $pc_email != '')) {
                                $check_cp = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`id` FROM `contacting_person` WHERE `customerID`='$mainID' ");
                                if ($check_cp['count'] == 0) {
                                    $dbase->execute("INSERT INTO `contacting_person` (`name`,`phone`,`email`,`company`,`customerID`,`created_by`,`created_date`)VALUES('$pc_name','$pc_phone','$pc_email','$pc_company','$id','$cUser','$full_date') ");
                                }
                                if ($check_cp['count'] == 1) {
                                    $cp_id = $check_cp['id'];
                                    $dbase->execute("UPDATE `contacting_person` SET `name`='$pc_name',`phone`='$pc_phone',`email`='$pc_email',`company`='$pc_company' WHERE `id`='$cp_id' ");
                                }
                            }

        
                            $response = array('status' => 'success', 'id' => $mainID);
                        }
                        
                        
                        
                        
                        $items = $dbase->queryToWhile_2("SELECT aml_screening.score,aml_screening.risk,customer.id,customer.name,customer.nationality FROM `customer` LEFT JOIN `aml_screening` ON aml_screening.refID = customer.id WHERE customer.nationality='IR' OR customer.nationality='MM' OR customer.nationality='SO' OR customer.nationality='KP' ");


foreach(array_filter($items) as $cus_key => $cus_vasl ){

 $customerIDB=$cus_vasl['id'];
 $nationality=$cus_vasl['nationality'];
 $risk=$cus_vasl['risk'];
 $score=$cus_vasl['score'];
 $name = $cus_vasl['name'];

$dbase->execute("UPDATE `aml_screening` SET `risk`='high' ,`score`='100' WHERE `refID`='$customerIDB' ");

}
                        
                        
                        
                        
                    }
                }


                if ($mode == 'add-invoice') {

                    $invoice_number = (isset($send->invoice_number) && $send->invoice_number != '') ? mysqli_real_escape_string($tcon, $send->invoice_number) : '';
                    $ref_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `COUNT` FROM `invoices` LEFT JOIN `bank_details` ON invoices.bank_account = bank_details.id  WHERE invoices.invoice_number ='$invoice_number' ");
                    if (isset($ref_check['COUNT']) and $ref_check['COUNT'] == 0) {


                        $bank_account = (isset($send->bank_account) && $send->bank_account != '') ? mysqli_real_escape_string($tcon, $send->bank_account) : '';
                        $trn = (isset($send->trn) && $send->trn != '') ? mysqli_real_escape_string($tcon, $send->trn) : '';
                        $percentage = (isset($send->percentage) && $send->percentage != '') ? mysqli_real_escape_string($tcon, $send->percentage) : '';
                        $dealID = (isset($send->dealID) && $send->dealID != '') ? mysqli_real_escape_string($tcon, $send->dealID) : '';
                        $note = (isset($send->note) && $send->note != '') ? mysqli_real_escape_string($tcon, $send->note) : '';
                        $due_date = (isset($send->due_date) && $send->due_date != '') ? mysqli_real_escape_string($tcon, $send->due_date) : '';
                        $invoice_date = (isset($send->invoice_date) && $send->invoice_date != '') ? mysqli_real_escape_string($tcon, $send->invoice_date) : '';
                        $invoice_address = (isset($send->invoice_address) && $send->invoice_address != '') ? mysqli_real_escape_string($tcon, $send->invoice_address) : '';
                        $invoice_type = (isset($send->invoice_type) && $send->invoice_type != '') ? mysqli_real_escape_string($tcon, $send->invoice_type) : '';
                        $invoicing_amount = (isset($send->invoicing_amount) && $send->invoicing_amount > 0) ? mysqli_real_escape_string($tcon, $send->invoicing_amount) : '';
                        $vat_amount = (isset($send->vat_amount) && $send->vat_amount > 0) ? mysqli_real_escape_string($tcon, $send->vat_amount) : '';
                        $vat_percentage = (isset($send->vat_percentage) && $send->vat_percentage > 0) ? mysqli_real_escape_string($tcon, $send->vat_percentage) : '';
                        $total_invoicing_amount = (isset($send->total_invoicing_amount) && $send->total_invoicing_amount > 0) ? mysqli_real_escape_string($tcon, $send->total_invoicing_amount) : '';

                        $to_user_id = '';
                        $invoice_to = (isset($send->invoice_to) && $send->invoice_to != '') ? mysqli_real_escape_string($tcon, $send->invoice_to) : '';
                        if ($invoice_to == 'other' && isset($send->user_name) && $send->user_name != '') {
                            $user_type = 'other';
                            $user_name = mysqli_real_escape_string($tcon, $send->user_name);
                            $to_user_id = $dbase->execute_return_id("INSERT INTO `external_user` (`type`, `name`, `created_date`, `created_by`, `last_updated`, `last_updated_by`, `status`) VALUES ('other','$user_name','$full_date','$cUser','$full_date','$cUser','ACT') ");
                        } else {
                            $user_type = 'customer';
                            $to_user_id = $invoice_to;
                        }

                        if ($to_user_id != '') {
                            $exist_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(`percentage`) AS `sum` FROM `invoices` WHERE `dealID` = '$dealID' ");

                            $total_percentage = $exist_check['sum'] + $percentage;

                            if (isset($exist_check['count'])  and $total_percentage > 100) {
                            } else {
                                $insID =  $dbase->execute_return_id("INSERT INTO `invoices`( `address`,`user_type`,`trn`,`total_amount`,`vat_percentage`,`vat_amount`,`invoice_type`,`amount`,`to_user`,`invoice_number`, `percentage`, `note`, `invoice_date`, `due_date`, `dealID`, `bank_account`,`status`,`created_date`,`created_by`) VALUES ('$invoice_address','$user_type','$trn','$total_invoicing_amount','$vat_percentage','$vat_amount','$invoice_type','$invoicing_amount','$to_user_id','$invoice_number','$percentage','$note','$invoice_date','$due_date','$dealID','$bank_account','pending','$full_date','$cUser')");
                                $response = array('status' => 'success', 'id' => $insID);
                            }
                        }
                        $dbase->updateAccountsCalc($dealID, 'invoice');
                    }
                }

                if ($mode == 'checknote') {

                    $id =  mysqli_real_escape_string($tcon, $send->id);
                    if ($id != '') {
                        $exist_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`id`,`dealID` FROM `invoices` WHERE `id` = '$id' ");
                        $dealID = $exist_check['dealID'];
                        if ($exist_check['count'] > 0) {
                            $dbase->execute("UPDATE `invoices` SET `is_valid`='NO' WHERE `id`='$id' ");
                            $dbase->updateAccountsCalc($dealID, 'invoice');
                            $response = array('status' => 'success');
                        }
                    }
                }

                if ($mode == 'verify-cheque-request') {
                    if (isset($send->id)) {

                        $id = mysqli_real_escape_string($tcon, $send->id);
                        if ($id != '') {
                            $exist_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`dated`,`id`,`user_type`,`payable_to`,`requested_by`,`amount`,`created_date`,`request_note`,`verified_by` FROM `cheque_request` WHERE `id` = '$id' AND `request_status`='VER_PEND' ");
                            if ($exist_check['count'] == 1) {
                                $reqUserID = $exist_check['requested_by'];
                                $req_data = $dbase->queryto_fetch_api("SELECT `first_name`,`last_name` FROM `user` WHERE `userID`='$reqUserID' ");
                                $requested_by = $req_data['first_name'] . ' ' . $req_data['last_name'];
                                $amount = $exist_check['amount'];
                                $requested_date = $exist_check['created_date'];
                                $user_type = $exist_check['user_type'];
                                $dated = $exist_check['dated'];
                                $user_id = $exist_check['payable_to'];
                                if ($user_type == 'customer') {
                                    $user_data = $dbase->queryto_fetch_api("SELECT `name`,`phone_1` AS `phone` ,`id`,`gender` FROM `customer` WHERE `id`='$user_id' ");
                                } elseif ($user_type == 'agent' or $user_type == 'referral' or $user_type == 'other') {
                                    $user_data = $dbase->queryto_fetch_api("SELECT `name`,`phone`,`id`,`gender` FROM `external_user` WHERE `id`='$user_id' ");
                                }
                                $payable_to = $user_data['name'];
                                $verified_by_name = $api_row['first_name'] . ' ' . $api_row['last_name'];
                                $cheque_details = $exist_check['request_note'];
                                $Emailbody = $dbase->getHAApprovalHTML(
                                    $id,
                                    $requested_by,
                                    $payable_to,
                                    $dated,
                                    $amount,
                                    $requested_date,
                                    $verified_by_name,
                                    $cheque_details
                                );
                                $dbase->execute("UPDATE `cheque_request` SET `request_status`='APP_PEND',`verified_by`='$cUser',`verified_date`='$full_date' WHERE `id`='$id' ");

                                $response = array('status' => 'success');

                                $send_status = $dbase->sendMailAny($Emailbody, 'mhdasifit@gmail.com', 'Approval Request');

                                $dbase->execute("INSERT INTO `email_send`( `name`, `email`, `purpose`, `status`, `created_dated`) VALUES ('Hamir Asher','hamir@indusre.ae','cheque_request_manager_approval','$send_status','$full_date')");
                            }
                        }
                    }
                }



            if ($mode == 'send-cheque-request-apparel') {
    if (isset($send->id) && isset($send->name) && isset($send->email)) {
        $id = mysqli_real_escape_string($tcon, $send->id);
        $email = mysqli_real_escape_string($tcon, $send->email);
        $name = mysqli_real_escape_string($tcon, $send->name);

        if ($id !== '' && $name !== '' && $email !== '') {
            // Step 1: Check if record exists
            $count_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `cheque_request` WHERE `id` = '$id' AND ( `request_status`='APP_DONE' OR `request_status`='SENT' ) ");
            if ($count_check && $count_check['count'] == 1) {
                // Step 2: Get full cheque request data
                $exist_check = $dbase->queryto_fetch_api("SELECT `dated`,`id`,`user_type`,`payable_to`,`requested_by`,`amount`,`created_date`,`request_note`,`verified_by` FROM `cheque_request` WHERE `id` = '$id'");
                
                $reqUserID = $exist_check['requested_by'];
                $req_data = $dbase->queryto_fetch_api("SELECT `first_name`,`last_name` FROM `user` WHERE `userID`='$reqUserID'");
                $requested_by = $req_data['first_name'] . ' ' . $req_data['last_name'];
                $amount = $exist_check['amount'];
                $requested_date = $exist_check['created_date'];
                $user_type = $exist_check['user_type'];
                $dated = $exist_check['dated'];
                $user_id = $exist_check['payable_to'];

                // Step 3: Get payable user info
                if ($user_type == 'customer') {
                    $user_data = $dbase->queryto_fetch_api("SELECT `name`,`phone_1` AS `phone`, `id`, `gender` FROM `customer` WHERE `id`='$user_id'");
                } elseif (in_array($user_type, ['agent', 'referral', 'other'])) {
                    $user_data = $dbase->queryto_fetch_api("SELECT `name`,`phone`,`id`,`gender` FROM `external_user` WHERE `id`='$user_id'");
                } else {
                    $response = array('status' => 'error', 'message' => 'Invalid user type');
                    return;
                }

                $payable_to = $user_data['name'];

                // Get approver name (current user)
                $api_row = $dbase->queryto_fetch_api("SELECT `first_name`, `last_name` FROM `user` WHERE `userID`='$cUser'");
                $verified_by_name = $api_row['first_name'] . ' ' . $api_row['last_name'];

                $cheque_details = $exist_check['request_note'];

                // Step 4: Generate email content
                $Emailbody = $dbase->getApparelApprovalHTML(
                    $requested_by,
                    $payable_to,
                    $dated,
                    $amount,
                    $requested_date,
                    $verified_by_name,
                    $cheque_details
                );

                // Step 5: Update status
                $dbase->execute("UPDATE `cheque_request` SET 
                    `request_status`='SENT',
                    `verified_by`='$cUser',
                    `verified_date`='$full_date' 
                    WHERE `id`='$id'");

                // Step 6: Send email
                $send_status = $dbase->sendMailAny($Emailbody, $email, 'Approval Request');

                // Step 7: Log email
                $dbase->execute("INSERT INTO `email_send`(`name`, `email`, `purpose`, `status`, `created_dated`) 
                    VALUES ('Hamir Asher', '$email', 'cheque_request_manager_approval', '$send_status', '$full_date')");

                $response = array('status' => 'success');
            } else {
                $response = array('status' => 'error', 'message' => 'No approved request found');
            }
        }
    }
}






              if ($mode == 'add_cheque_request') {
    if (isset($send->amount)) {
        $amount = mysqli_real_escape_string($tcon, $send->amount);
        $request_note = isset($send->request_note) ? mysqli_real_escape_string($tcon, $send->request_note) : '';
        $type = isset($send->type) ? mysqli_real_escape_string($tcon, $send->type) : '';
        $user_type = isset($send->user_type) ? mysqli_real_escape_string($tcon, $send->user_type) : '';
        $user_id = isset($send->user_id) ? mysqli_real_escape_string($tcon, $send->user_id) : '';
        $expected = isset($send->required_when) ? mysqli_real_escape_string($tcon, $send->required_when) : '';
        $cheque_list = json_decode(json_encode($send->cheque_list), true);
        
        if(sizeof($cheque_list)>0){
        if ($user_type == 'other') {
            $user_id = $dbase->execute_return_id("INSERT INTO `external_user` (`type`, `name`, `created_date`, `created_by`, `last_updated`, `last_updated_by`, `status`) VALUES ('other','$user_id','$full_date','$cUser','$full_date','$cUser','ACT')");
        }

        if ($type == 'general') {
            $insID = $dbase->execute_return_id("INSERT INTO `cheque_request` (`dated`, `requested_by`, `amount`, `required_when`, `payable_to`,`user_type`, `request_note`,`request_status`,`created_date`,`created_by`) VALUES ('$full_date','$cUser','$amount','$expected','$user_id','$user_type','$request_note','VER_PEND','$full_date','$cUser')");
            if (is_numeric($insID)) {
                foreach (array_filter($cheque_list) as $cheque_value) {
                    $cheque_date = mysqli_real_escape_string($tcon, $cheque_value['date']);
                    $cheque_amount = mysqli_real_escape_string($tcon, $cheque_value['amount']);
                    $dbase->execute("INSERT INTO `cheque_request_each` (`dated`, `amount`, `created_date`,`created_by`,`refID`) VALUES ('$cheque_date','$cheque_amount','$full_date','$cUser','$insID')");
                }
                $response = array('status' => 'success', 'id' => $insID);
            }
        }
        }
    } else {
        $response = array('status' => 'error', 'message' => 'Missing amount');
    }
}






                if ($mode == 'reciept_voucher_edit') {

                    if (isset($send->id) and isset($send->loop)) {

                        $id = mysqli_real_escape_string($tcon, $send->id);
                        if ($id != '') {

                            $payment_mode = (isset($send->payment_mode) && $send->payment_mode != '') ? mysqli_real_escape_string($tcon, $send->payment_mode) : '';
                            $comment = (isset($send->comment) && $send->comment != '') ? mysqli_real_escape_string($tcon, $send->comment) : '';
                            $rcv_date = (isset($send->rcv_date) && $send->rcv_date != '') ? mysqli_real_escape_string($tcon, $send->rcv_date) : '';
                            $user_type = (isset($send->user_type) && $send->user_type != '') ? mysqli_real_escape_string($tcon, $send->user_type) : '';
                            $user_id = (isset($send->user_id) && $send->user_id != '') ? mysqli_real_escape_string($tcon, $send->user_id) : '';
                            $total_amount = (isset($send->total_amount) && $send->total_amount != '') ? mysqli_real_escape_string($tcon, $send->total_amount) : '';

                            $check_current = $dbase->queryto_fetch_api("SELECT `id`,`user_id` FROM `reciept_voucher` WHERE `id`='$id' ");
                            $c_user_id = $check_current['user_id'];

                            if (isset($check_current['id'])) {
                                $check_current_item = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `reciept_voucher_item` WHERE `recieptID`='$id' ");
                                if ($check_current_item['count'] > 0) {

                                    if ($user_id != $c_user_id)
                                        if ($user_type == 'other') {
                                            $user_id = $dbase->execute_return_id("INSERT INTO `external_user` (`type`, `name`, `created_date`, `created_by`, `last_updated`, `last_updated_by`, `status`) VALUES ('other','$user_id','$full_date','$cUser','$full_date','$cUser','ACT') ");
                                        }
                                }

                                $cheque_number = '';
                                $cheque_date = '';
                                $bank = '';
                                if ($payment_mode == 'cheque') {
                                    $cheque_number = (isset($send->cheque_number) && $send->cheque_number != '') ? mysqli_real_escape_string($tcon, $send->cheque_number) : '';
                                    $cheque_date = (isset($send->cheque_date) && $send->cheque_date != '') ? mysqli_real_escape_string($tcon, $send->cheque_date) : '';
                                    $bank = (isset($send->bank) && $send->bank != '') ? mysqli_real_escape_string($tcon, $send->bank) : '';
                                }
                                $TT_number = '';
                                if ($payment_mode == 'bank_transfer') {
                                    $bank = (isset($send->bank) && $send->bank != '') ? mysqli_real_escape_string($tcon, $send->bank) : '';
                                    $TT_number = (isset($send->TT_number) && $send->TT_number != '') ? mysqli_real_escape_string($tcon, $send->TT_number) : '';
                                }


                                $dbase->execute("UPDATE `reciept_voucher` SET `bank`='$bank',  `payment_mode`='$payment_mode', `payment_date`='$rcv_date', `comment`='$comment', `modified_date`='$full_date', `modified_by`='$cUser',`user_id`='$user_id',`user_type`='$user_type',`cheque_number`='$cheque_number',`cheque_date`='$cheque_number',`TT_number`='$TT_number',`total_amount`='$total_amount' WHERE `id`='$id'  ");

                                $dbase->execute("DELETE FROM `reciept_voucher_item` WHERE `recieptID`='$id' ");

                                // getLoop
                                $loop = $send->loop;
                                foreach (array_filter($loop) as $loop_key => $loop_val) {
                                    $refID = mysqli_real_escape_string($tcon, $loop_val->invoiceID);
                                    $claiming_now = mysqli_real_escape_string($tcon, $loop_val->claiming_now);
                                    $claiming_now_percentage = mysqli_real_escape_string($tcon, $loop_val->claiming_now_percentage);
                                    $voucher_percentage = mysqli_real_escape_string($tcon, $loop_val->voucher_percentage);
                                    $each_type = 'invoice';

                                    $check_exist = $dbase->queryto_fetch_api("SELECT  SUM(`percentage`) as `total_sum` FROM `reciept_voucher_item` WHERE `refID`='$refID' AND `type`='$each_type' ");
                                    $check_perc = $check_exist['total_sum'] + $voucher_percentage;
                                    if ($check_perc <= 100) {
                                        $dbase->execute("INSERT INTO `reciept_voucher_item`( `type`, `refID`, `percentage`,`voucher_percentage`, `amount`, `recieptID`) VALUES ('$each_type','$refID','$voucher_percentage','$claiming_now_percentage','$claiming_now','$id')");
                                    }
                                }

                                $response = array('status' => 'success');
                            }
                        }
                    }
                }



                if ($mode == 'reciept_voucher_add') {

                    if (isset($send->voucher_type) and isset($send->loop)) {



                        $payment_mode = (isset($send->payment_mode) && $send->payment_mode != '') ? mysqli_real_escape_string($tcon, $send->payment_mode) : '';
                        $comment = (isset($send->comment) && $send->comment != '') ? mysqli_real_escape_string($tcon, $send->comment) : '';
                        $rcv_date = (isset($send->rcv_date) && $send->rcv_date != '') ? mysqli_real_escape_string($tcon, $send->rcv_date) : '';
                        $user_type = (isset($send->user_type) && $send->user_type != '') ? mysqli_real_escape_string($tcon, $send->user_type) : '';
                        $user_id = (isset($send->user_id) && $send->user_id != '') ? mysqli_real_escape_string($tcon, $send->user_id) : '';
                        $total_amount = (isset($send->total_amount) && $send->total_amount != '') ? mysqli_real_escape_string($tcon, $send->total_amount) : '';
                        $vat = (isset($send->vat) && $send->vat != '') ? mysqli_real_escape_string($tcon, $send->vat) : '';
                        $invoiceID = (isset($send->invoiceID) && $send->invoiceID != '') ? mysqli_real_escape_string($tcon, $send->invoiceID) : '';
                    
                        $invoice_data_main = $dbase->queryto_fetch_api("SELECT invoices.dealID,deal.commission_amount FROM `invoices` LEFT JOIN `deal` ON deal.id=invoices.dealID WHERE invoices.id='$invoiceID' ");
                        $dealID_main=$invoice_data_main['dealID'];
                        $commission_amount_main=$invoice_data_main['commission_amount'];
                    
                    
                    $just_amount=$total_amount;
                    $VAT_amount=0;$VAT_percentage=5;
                    if($vat==true){
                         $just_amount=$total_amount/1.05;
                         $VAT_amount = $total_amount - $just_amount;
                    }

                        if ($user_type == 'other') {
                            $user_id = $dbase->execute_return_id("INSERT INTO `external_user` (`type`, `name`, `created_date`, `created_by`, `last_updated`, `last_updated_by`, `status`) VALUES ('other','$user_id','$full_date','$cUser','$full_date','$cUser','ACT') ");
                        }

                        $cheque_number = '';
                        $cheque_date = '';
                        $bank = '';
                        if ($payment_mode == 'cheque') {
                            $cheque_number = (isset($send->cheque_number) && $send->cheque_number != '') ? mysqli_real_escape_string($tcon, $send->cheque_number) : '';
                            $cheque_date = (isset($send->cheque_date) && $send->cheque_date != '') ? mysqli_real_escape_string($tcon, $send->cheque_date) : '';
                            $bank = (isset($send->bank) && $send->bank != '') ? mysqli_real_escape_string($tcon, $send->bank) : '';
                        }
                        $TT_number = '';
                        if ($payment_mode == 'bank_transfer') {
                            $bank = (isset($send->bank) && $send->bank != '') ? mysqli_real_escape_string($tcon, $send->bank) : '';
                            $TT_number = (isset($send->TT_number) && $send->TT_number != '') ? mysqli_real_escape_string($tcon, $send->TT_number) : '';
                        }


                        $insID =  $dbase->execute_return_id("INSERT INTO `reciept_voucher` (`bank`,  `payment_mode`, `payment_date`, `comment`, `created_date`, `created_by`,`total_amount`,`user_id`,`user_type`,`cheque_number`,`cheque_date`,`TT_number`,`vat_percentage`,`VAT_amount`,`amount`) VALUES ('$bank','$payment_mode','$rcv_date','$comment','$full_date','$cUser','$total_amount','$user_id','$user_type','$cheque_number','$cheque_date','$TT_number','$VAT_percentage','$VAT_amount','$just_amount')");


                        // getLoop
                        $loop = $send->loop;
                        foreach (array_filter($loop) as $loop_key => $loop_val) {
                            $refID = mysqli_real_escape_string($tcon, $loop_val->invoiceID);
                            $claiming_now = mysqli_real_escape_string($tcon, $loop_val->claiming_now);
                            $claiming_now_percentage = mysqli_real_escape_string($tcon, $loop_val->claiming_now_percentage);
                            $voucher_percentage = mysqli_real_escape_string($tcon, $loop_val->voucher_percentage);
                            $each_type = 'invoice';
                            $recieptID = $insID;

                            $inv_data = $dbase->queryto_fetch_api("SELECT `dealID` FROM `invoices` WHERE `id`='$refID' ");
                            $dealID = $inv_data['dealID'];

                            $check_exist = $dbase->queryto_fetch_api("SELECT  SUM(`percentage`) as `total_sum`,`recieptID` FROM `reciept_voucher_item` WHERE `refID`='$refID' AND `type`='$each_type' ");
                            $check_perc = $check_exist['total_sum'] + $voucher_percentage;
                            if ($check_perc <= 100) {
                                $dbase->execute("INSERT INTO `reciept_voucher_item`( `type`, `refID`, `percentage`,`voucher_percentage`, `amount`, `recieptID`,`dealID`) VALUES ('$each_type','$refID','$voucher_percentage','$claiming_now_percentage','$claiming_now','$recieptID','$dealID')");
                            }
                        }
                        
                        
                        $current_rcvd_data = $dbase->queryto_fetch_api("SELECT `commission_received` FROM `deal_accounts_calc` WHERE `dealID`='$dealID_main' ");
                        $current_rcvd=$current_rcvd_data['commission_received'];
                        
                        $invoice_data_main = $dbase->queryto_fetch_api("SELECT `commission_amount` FROM `deal` WHERE `id`='$dealID_main' ");
                        $total_commission = $invoice_data_main['commission_amount'];
                        
                        $new_percentage = ($total_amount / $total_commission) * 100;
                        
                        $rcvd_perc=$current_rcvd+$new_percentage-1;
                        
                        
                        $dbase->execute("UPDATE `deal_accounts_calc` SET `commission_received`='$rcvd_perc' WHERE `dealID`='$dealID_main' ");


                        $response = array('status' => 'success','q'=>$rcvd_perc,'total_commission'=>$total_commission,'amount'=>$total_amount,'current_rcvd'=>$current_rcvd,'new'=>$new_percentage);
                    }
                }


                if ($mode == 'reciept_voucher_add__') {

                    if (isset($send->voucher_type) and isset($send->loop)) {



                        $payment_mode = (isset($send->payment_mode) && $send->payment_mode != '') ? mysqli_real_escape_string($tcon, $send->payment_mode) : '';
                        $comment = (isset($send->comment) && $send->comment != '') ? mysqli_real_escape_string($tcon, $send->comment) : '';
                        $rcv_date = (isset($send->rcv_date) && $send->rcv_date != '') ? mysqli_real_escape_string($tcon, $send->rcv_date) : '';
                        $user_type = (isset($send->user_type) && $send->user_type != '') ? mysqli_real_escape_string($tcon, $send->user_type) : '';
                        $user_id = (isset($send->user_id) && $send->user_id != '') ? mysqli_real_escape_string($tcon, $send->user_id) : '';
                        $total_amount = (isset($send->total_amount) && $send->total_amount != '') ? mysqli_real_escape_string($tcon, $send->total_amount) : '';


                        // $vat_amount = (isset($send->vat_amount) && $send->vat_amount != '') ? mysqli_real_escape_string($tcon, $send->vat_amount) : '';
                        // $vat_percentage = (isset($send->vat_percentage) && $send->vat_percentage != '') ? mysqli_real_escape_string($tcon, $send->vat_percentage) : '';
                        // $final_amount = $rcv_amount + $vat_amount;


                        if ($user_type == 'other') {
                            $user_id = $dbase->execute_return_id("INSERT INTO `external_user` (`type`, `name`, `created_date`, `created_by`, `last_updated`, `last_updated_by`, `status`) VALUES ('other','$user_id','$full_date','$cUser','$full_date','$cUser','ACT') ");
                        }

                        $cheque_number = '';
                        $cheque_date = '';
                        $bank = '';
                        if ($payment_mode == 'cheque') {
                            $cheque_number = (isset($send->cheque_number) && $send->cheque_number != '') ? mysqli_real_escape_string($tcon, $send->cheque_number) : '';
                            $cheque_date = (isset($send->cheque_date) && $send->cheque_date != '') ? mysqli_real_escape_string($tcon, $send->cheque_date) : '';
                            $bank = (isset($send->bank) && $send->bank != '') ? mysqli_real_escape_string($tcon, $send->bank) : '';
                        }
                        $TT_number = '';
                        if ($payment_mode == 'bank_transfer') {
                            $bank = (isset($send->bank) && $send->bank != '') ? mysqli_real_escape_string($tcon, $send->bank) : '';
                            $TT_number = (isset($send->TT_number) && $send->TT_number != '') ? mysqli_real_escape_string($tcon, $send->TT_number) : '';
                        }


                        $insID =  $dbase->execute_return_id("INSERT INTO `reciept_voucher` (`bank`,  `payment_mode`, `payment_date`, `comment`, `created_date`, `created_by`,`total_amount`,`user_id`,`user_type`,`cheque_number`,`cheque_date`,`TT_number`) VALUES ('$bank','$payment_mode','$rcv_date','$comment','$full_date','$cUser','$total_amount','$user_id','$user_type','$cheque_number','$cheque_date','$TT_number')");


                        // getLoop
                        $loop = $send->loop;
                        foreach (array_filter($loop) as $loop_key => $loop_val) {
                            $refID = mysqli_real_escape_string($tcon, $loop_val->invoiceID);
                            $claiming_now = mysqli_real_escape_string($tcon, $loop_val->claiming_now);
                            $claiming_now_percentage = mysqli_real_escape_string($tcon, $loop_val->claiming_now_percentage);
                            $voucher_percentage = mysqli_real_escape_string($tcon, $loop_val->voucher_percentage);
                            $each_type = 'invoice';
                            $recieptID = $insID;

                            $check_exist = $dbase->queryto_fetch_api("SELECT  SUM(`percentage`) as `total_sum` FROM `reciept_voucher_item` WHERE `refID`='$refID' AND `type`='$each_type' ");
                            $check_perc = $check_exist['total_sum'] + $voucher_percentage;
                            if ($check_perc <= 100) {
                                $dbase->execute("INSERT INTO `reciept_voucher_item`( `type`, `refID`, `percentage`,`voucher_percentage`, `amount`, `recieptID`) VALUES ('$each_type','$refID','$voucher_percentage','$claiming_now_percentage','$claiming_now','$recieptID')");
                            }
                        }

                        $response = array('status' => 'success');
                    }
                }


                // flagged
                if ($mode == 'invoice_claim_add') {
                    exit;
                    if (isset($send->voucher_type)) {



                        $payment_mode = (isset($send->payment_mode) && $send->payment_mode != '') ? mysqli_real_escape_string($tcon, $send->payment_mode) : '';
                        $comment = (isset($send->comment) && $send->comment != '') ? mysqli_real_escape_string($tcon, $send->comment) : '';
                        // percentage of commission amount (without VAT)
                        $rcv_amount = (isset($send->rcv_amount) && $send->rcv_amount != '') ? mysqli_real_escape_string($tcon, $send->rcv_amount) : '';
                        $rcv_percentage = (isset($send->rcv_percentage) && $send->rcv_percentage != '') ? mysqli_real_escape_string($tcon, $send->rcv_percentage) : '';

                        $rcv_date = (isset($send->rcv_date) && $send->rcv_date != '') ? mysqli_real_escape_string($tcon, $send->rcv_date) : '';
                        $status = (isset($send->status) && $send->status != '') ? mysqli_real_escape_string($tcon, $send->status) : '';
                        // toadd with rcv_amount
                        $vat_amount = (isset($send->vat_amount) && $send->vat_amount != '') ? mysqli_real_escape_string($tcon, $send->vat_amount) : '';
                        $vat_percentage = (isset($send->vat_percentage) && $send->vat_percentage != '') ? mysqli_real_escape_string($tcon, $send->vat_percentage) : '';

                        $final_amount = $rcv_amount + $vat_amount;

                        $user_type = (isset($send->user_type) && $send->user_type != '') ? mysqli_real_escape_string($tcon, $send->user_type) : '';
                        $user_id = (isset($send->user_id) && $send->user_id != '') ? mysqli_real_escape_string($tcon, $send->user_id) : '';


                        if ($user_type == 'other') {
                            $user_id = $dbase->execute_return_id("INSERT INTO `external_user` (`type`, `name`, `created_date`, `created_by`, `last_updated`, `last_updated_by`, `status`) VALUES ('other','$user_id','$full_date','$cUser','$full_date','$cUser','ACT') ");
                        }


                        $cheque_number = '';
                        $cheque_date = '';
                        $bank = '';
                        if ($payment_mode == 'cheque') {
                            $cheque_number = (isset($send->cheque_number) && $send->cheque_number != '') ? mysqli_real_escape_string($tcon, $send->cheque_number) : '';
                            $cheque_date = (isset($send->cheque_date) && $send->cheque_date != '') ? mysqli_real_escape_string($tcon, $send->cheque_date) : '';
                            $bank = (isset($send->bank) && $send->bank != '') ? mysqli_real_escape_string($tcon, $send->bank) : '';
                        }
                        $TT_number = '';
                        if ($payment_mode == 'bank_transfer') {
                            $bank = (isset($send->bank) && $send->bank != '') ? mysqli_real_escape_string($tcon, $send->bank) : '';
                            $TT_number = (isset($send->TT_number) && $send->TT_number != '') ? mysqli_real_escape_string($tcon, $send->TT_number) : '';
                        }

                        $voucher_type = mysqli_real_escape_string($tcon, $send->voucher_type);

                        if (isset($send->invoiceID) and $voucher_type == 'deal') {
                            $invoiceID = ($send->invoiceID != '') ? mysqli_real_escape_string($tcon, $send->invoiceID) : '';
                            $parent_check = $dbase->queryto_fetch_api("SELECT `amount`,`id`,`total_amount` FROM `invoices` WHERE `id` = '$invoiceID' ");
                            if (isset($parent_check['id']) and $parent_check['id'] != '') {
                                $exist_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(`percentage`) AS `sum`,SUM(`total_amount`) AS `amount_sum` FROM `invoice_claim` WHERE `invoiceID` = '$invoiceID' ");


                                $parent_amount = $parent_check['total_amount'];
                                $total_amount = $exist_check['amount_sum'];
                                if ($parent_amount == $final_amount) {
                                    $status = 'fully_recieved';
                                }


                                if (isset($exist_check['count']) and $total_amount > $parent_amount) {
                                    // error
                                } else {

                                    $insID =  $dbase->execute_return_id("INSERT INTO `invoice_claim` (`bank`,`invoiceID`, `percentage`, `amount`, `payment_mode`, `payment_date`, `comment`, `created_date`, `created_by`,`vat_percentage`,`vat_amount`,`total_amount`,`user_id`,`user_type`,`cheque_number`,`cheque_date`,`TT_number`) VALUES ('$bank','$invoiceID','$rcv_percentage','$rcv_amount','$payment_mode','$rcv_date','$comment','$full_date','$cUser','$vat_percentage','$vat_amount','$final_amount','$user_id','$user_type','$cheque_number','$cheque_date','$TT_number')");

                                    $dbase->execute("UPDATE `invoices` SET `status`='$status' WHERE `id`='$invoiceID' ");
                                    $response = array('status' => 'success');
                                }
                            }
                        }
                        if ($voucher_type == 'general') {

                            $insID =  $dbase->execute_return_id("INSERT INTO `invoice_claim` (`bank`,`invoiceID`, `percentage`, `amount`, `payment_mode`, `payment_date`, `comment`, `created_date`, `created_by`,`vat_percentage`,`vat_amount`,`total_amount`,`user_id`,`user_type`,`cheque_number`,`cheque_date`,`TT_number`) VALUES ('$bank','','$rcv_percentage','$rcv_amount','$payment_mode','$rcv_date','$comment','$full_date','$cUser','$vat_percentage','$vat_amount','$final_amount','$user_id','$user_type','$cheque_number','$cheque_date','$TT_number')");

                            $response = array('status' => 'success');
                        }
                    }
                }

                if ($mode == 'delete_bank_account') {

                    if (isset($send->id)) {
                        $bankID = mysqli_real_escape_string($tcon, $send->id);
                        if ($bankID != '') {
                            $dbase->execute("DELETE FROM `bank_details` WHERE `id`='$bankID' ");
                            $response = array('status' => 'success');
                        }
                    }
                }



                if ($mode == 'add-bank') {

                    if (isset($send->userID) and isset($send->user_type)) {
                        $bankID = '';
                        $action = 'add';
                        if (isset($send->bankID)) {
                            $bankID = mysqli_real_escape_string($tcon, $send->bankID);
                            if ($bankID != '') {
                                $bank_data = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`id` FROM `bank_details` WHERE `id`='$bankID' ");
                                $bankID = $bank_data['id'];
                                $action = 'edit';
                            }
                        }

                        $user_type = (isset($send->user_type) && $send->user_type != '') ? $send->user_type : '';
                        $userID = (isset($send->userID) && $send->userID != '') ? $send->userID : '';
                        $account_name = (isset($send->account_name) && $send->account_name != '') ? $send->account_name : '';
                        $account_number = (isset($send->account_number) && $send->account_number != '') ? $send->account_number : '';
                        $bank_name = (isset($send->bank_name) && $send->bank_name != '') ? $send->bank_name : '';
                        $branch_name = (isset($send->branch_name) && $send->branch_name != '') ? $send->branch_name : '';
                        $iban_number = (isset($send->iban_number) && $send->iban_number != '') ? $send->iban_number : '';
                        $swift = (isset($send->swift) && $send->swift != '') ? $send->swift : '';
                        $type_currency_account = (isset($send->type_currency_account) && $send->type_currency_account != '') ? $send->type_currency_account : '';
                        $account_type = (isset($send->account_type) && $send->account_type != '') ? $send->account_type : '';


                        if ($action == 'add') {
                            $dbase->execute("INSERT INTO `bank_details` (`customerID`,`user_type` ,`account_number`, `account_name`, `bank_name`, `branch_name`, `iban_number`, `swift`, `type_currency_account`, `account_type`)VALUES('$userID','$user_type','$account_number','$account_name','$bank_name','$branch_name','$iban_number','$swift','$type_currency_account','$account_type') ");
                            $response = array('status' => 'success');
                        } elseif ($action == 'edit') {
                            $dbase->execute("UPDATE `bank_details` SET  `account_number`='$account_number', `account_name`='$account_name', `bank_name`='$bank_name', `branch_name`='$branch_name', `iban_number`='$iban_number', `swift`='$swift', `type_currency_account`='$type_currency_account', `account_type`='$account_type',`user_type`='$user_type' WHERE `id`='$bankID' ");
                            $response = array('status' => 'success');
                        }
                    }
                }


                if ($mode == 'add-payment-voucher') {

                    if (isset($send->action)) {
                        $payment_mode = (isset($send->payment_mode) && $send->payment_mode != '') ? mysqli_real_escape_string($tcon, $send->payment_mode) : '';
                        $comment = (isset($send->comment) && $send->comment != '') ? mysqli_real_escape_string($tcon, $send->comment) : '';
                        // percentage of commission amount (without VAT)
                        $pay_amount = (isset($send->pay_amount) && $send->pay_amount != '') ? mysqli_real_escape_string($tcon, $send->pay_amount) : '';

                        $pay_date = (isset($send->pay_date) && $send->pay_date != '') ? mysqli_real_escape_string($tcon, $send->pay_date) : '';
                        // toadd with rcv_amount

                        $user_type = (isset($send->user_type) && $send->user_type != '') ? mysqli_real_escape_string($tcon, $send->user_type) : '';
                        $user_id = (isset($send->user_id) && $send->user_id != '') ? mysqli_real_escape_string($tcon, $send->user_id) : '';


                        $type_of_pay = (isset($send->type_of_pay) && $send->type_of_pay != '') ? mysqli_real_escape_string($tcon, $send->type_of_pay) : '';
                        $payID = (isset($send->payID) && $send->payID != '') ? mysqli_real_escape_string($tcon, $send->payID) : '';
                        $dealID = (isset($send->dealID) && $send->dealID != '') ? mysqli_real_escape_string($tcon, $send->dealID) : '';
                        $category = (isset($send->category) && $send->category != '') ? mysqli_real_escape_string($tcon, $send->category) : '';
                        $internal_external = (isset($send->internal_external) && $send->internal_external != '') ? mysqli_real_escape_string($tcon, $send->internal_external) : '';

                        $reconciliation = (isset($send->reconciliation) && $send->reconciliation != '') ? mysqli_real_escape_string($tcon, $send->reconciliation) : '';
                        $paid_by = (isset($send->paid_by) && $send->paid_by != '') ? mysqli_real_escape_string($tcon, $send->paid_by) : '';
                        $cheque_name = (isset($send->cheque_name) && $send->cheque_name != '') ? mysqli_real_escape_string($tcon, $send->cheque_name) : '';
                        $ref = (isset($send->ref) && $send->ref != '') ? mysqli_real_escape_string($tcon, $send->ref) : '';
                        $action = mysqli_real_escape_string($tcon, $send->action);


                        $payed_amount = 0;$payed_amount_internal=0;$payed_amount_external=0;
                        $check_exisiting = $dbase->queryto_fetch_api("SELECT SUM(`total_amount`) AS `payed_amount` FROM `payment_voucher` WHERE `dealID`='$dealID' AND `dealID`<>'' AND `category`='deal'  ");
                        $payed_amount = $check_exisiting['payed_amount'];
                        $payed_amount = $pay_amount + $payed_amount;

                        $check_exisiting_internal = $dbase->queryto_fetch_api("SELECT SUM(`total_amount`) AS `payed_amount` FROM `payment_voucher` WHERE `dealID`='$dealID' AND `dealID`<>'' AND `category`='deal' AND `internal_external`='internal' ");
                        $payed_amount_internal = $check_exisiting_internal['payed_amount'];

                        $check_exisiting_external = $dbase->queryto_fetch_api("SELECT SUM(`total_amount`) AS `payed_amount` FROM `payment_voucher` WHERE `dealID`='$dealID' AND `dealID`<>'' AND `category`='deal' AND `internal_external`='external' ");
                        $payed_amount_external = $check_exisiting_external['payed_amount'];

                        if ($internal_external == 'internal') {
                            $payed_amount_internal = $pay_amount + $payed_amount_internal;
                        }
                        if ($internal_external == 'external') {
                            $payed_amount_external = $pay_amount + $payed_amount_external;
                        }


                        $cheque_number = '';
                        $cheque_date = '';
                        if ($payment_mode == 'cheque') {
                            $cheque_number = (isset($send->cheque_number) && $send->cheque_number != '') ? mysqli_real_escape_string($tcon, $send->cheque_number) : '';
                            $cheque_date = (isset($send->cheque_date) && $send->cheque_date != '') ? mysqli_real_escape_string($tcon, $send->cheque_date) : '';
                        }
                        $TT_number = '';
                        $bank = '';
                        if ($payment_mode == 'bank_transfer') {
                            $bank = (isset($send->bank) && $send->bank != '') ? mysqli_real_escape_string($tcon, $send->bank) : '';
                            $TT_number = (isset($send->TT_number) && $send->TT_number != '') ? mysqli_real_escape_string($tcon, $send->TT_number) : '';
                        }

                        if ($send->action == 'add') {
                            $insID =  $dbase->execute_return_id("INSERT INTO `payment_voucher` (`ref`,`paid_by`,`reconciliation`,`cheque_name`,`category`,`dealID`,`type_of_pay`,`payID`, `payment_mode`, `payment_date`, `comment`, `created_date`, `created_by`,`total_amount`,`user_id`,`user_type`,`cheque_number`,`cheque_date`,`TT_number`,`bank`,`internal_external`) VALUES ('$ref','$paid_by','$reconciliation','$cheque_name','$category','$dealID','$type_of_pay','$payID','$payment_mode','$pay_date','$comment','$full_date','$cUser','$pay_amount','$user_id','$user_type','$cheque_number','$cheque_date','$TT_number','$bank','$internal_external')");
                        } elseif ($send->action == 'edit' && isset($send->id)) {
                            $id = mysqli_real_escape_string($tcon, $send->id);
                            $dbase->execute("UPDATE `payment_voucher` SET `ref`='$ref',`paid_by`='$paid_by',`reconciliation`='$reconciliation',`cheque_name`='$cheque_name',`category`='$category',`dealID`='$dealID',`type_of_pay`='$type_of_pay',`payID`='$payID',`payment_mode`='$payment_mode', `payment_date`='$pay_date', `comment`='$comment', `created_date`='$full_date', `created_by`='$cUser',`total_amount`='$pay_amount',`user_id`='$user_id',`user_type`='$user_type',`cheque_number`='$cheque_number',`cheque_date`='$cheque_date',`TT_number`='$TT_number',`bank`='$bank',`internal_external`='$internal_external' WHERE `id`='$id' ");
                        }

                        $check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal_accounts_calc` WHERE `dealID`='$dealID' ");

                        if ($check['count'] == 0) {
                            $dbase->execute("INSERT INTO `deal_accounts_calc`(`dealID`,`last_updated`,`payout`,`payout_external`,`payout_internal`) VALUES ('$dealID','$full_date','$payed_amount','$payed_amount_external','$payed_amount_internal')");
                        } elseif ($check['count'] == 1) {
                            $dbase->execute("UPDATE `deal_accounts_calc` SET `last_updated`='$full_date',`payout`='$payed_amount',`payout_internal`='$payed_amount_internal',`payout_external`='$payed_amount_external'  WHERE `dealID`='$dealID' ");
                        }


                        $response = array('status' => 'success');
                    }
                }

                if ($mode == 'delete-payment-voucher') {
                    $id = mysqli_real_escape_string($tcon, $send->id);
                    if ($id != '') {
                        $dbase->execute("DELETE FROM `payment_voucher` WHERE `id`='$id' ");
                        $response = array('status' => 'success');
                    }
                }

                if ($mode == 'add-datatype') {

                    $name = mysqli_real_escape_string($tcon, $send->name);
                    $type = mysqli_real_escape_string($tcon, $send->type);
                    $slug = $dbase->createSlug_db($name);

                    $check_data = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `_datatypes` WHERE `name`='$name' AND `type`='$type' ");

                    if ($check_data['count'] == 0) {
                        $idb = $dbase->execute_return_id("INSERT INTO `_datatypes` (`name`,`slug`,`type`, `created_date`, `created_by`) VALUES('$name','$slug','$type','$full_date','$cUser')");
                        $response = array('status' => 'success', 'id' => $idb);
                    } else {
                        $response = array('status' => 'fail', 'message' => 'data type already exist');
                    }
                }

                if ($mode == 'delete-datatype') {
                    $id = mysqli_real_escape_string($tcon, $send->id);
                    $check_data = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `_datatypes` WHERE `id`='$id' ");
                    if ($check_data['count'] == 1) {
                        $dbase->execute("DELETE FROM `_datatypes` WHERE `id`='$id' ");
                        $response = array('status' => 'success');
                    }
                }



                if ($mode == 'add-deal-details') {

                    if (isset($send->category) and isset($send->location)) {



                        if (isset($send->dealID)) {
                            $dealID = mysqli_real_escape_string($tcon, $send->dealID);
                            if ($dealID != '') {
                                $deal_data = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`id`,`ref_number` FROM `deal` WHERE `id`='$dealID' ");
                                $dealID = $deal_data['id'];
                                $ref_number = $deal_data['ref_number'];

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

                                $contract_start_date = mysqli_real_escape_string($tcon, $send->contract_start_date);
                                $contract_end_date = mysqli_real_escape_string($tcon, $send->contract_end_date);
                                $premise_number = mysqli_real_escape_string($tcon, $send->premise_number);
                                $payment_mode = mysqli_real_escape_string($tcon, $send->payment_mode);
                                $security_deposit = mysqli_real_escape_string($tcon, $send->security_deposit);



                                $dbase->execute("UPDATE `deal` SET `developer`='$developer',`security_deposit`='$security_deposit',`payment_mode`='$payment_mode',`premise_number`='$premise_number',`contract_start_date`='$contract_start_date',`contract_end_date`='$contract_end_date',`maid_room`='$maid_room',`branch`='$branch',`source`='$source',`community`='$community',`property_type`='$property_type', `category`='$category', `unit_number`='$unit_number', `property_usage`='$usage', `location`='$location', `project`='$project', `size_unit`='$size_unit', `size`='$size', `building_name`='$building_name', `building_number`='$building_number', `plot_number`='$plot_number', `bedroom`='$bedroom',`modified_by`='$cUser', `modified_date`='$full_date' WHERE `id`='$dealID' ");
                                $check_deal = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`id`,`purchase_price`,`commission_amount`,`gross_commission` FROM `deal` WHERE `id`='$dealID' ");

                                if ($check_deal['count'] == 1) {
                                    $purchase_price = mysqli_real_escape_string($tcon, $send->purchase_price);
                                    $commission_percentage = mysqli_real_escape_string($tcon, $send->commission_percentage);
                                    $commission_amount = mysqli_real_escape_string($tcon, $send->commission_amount);
                                    $VAT_percentage = mysqli_real_escape_string($tcon, $send->VAT_percentage);
                                    $VAT_amount = mysqli_real_escape_string($tcon, $send->VAT_amount);
                                    $final_VAT = mysqli_real_escape_string($tcon, $send->final_VAT);
                                    $commission_type = mysqli_real_escape_string($tcon, $send->commission_type);


                                    $dbase->execute("UPDATE `deal` SET `purchase_price`='$purchase_price', `commission_percentage`='$commission_percentage', `commission_amount`='$commission_amount', `VAT_amount`='$VAT_amount', `VAT_percentage`='$VAT_percentage', `final_VAT`='$final_VAT',`gross_commission`='$commission_amount',`commission_type`='$commission_type' WHERE `id`='$dealID' ");

                                    $check_external = $dbase->queryto_fetch_api("SELECT  COUNT(*) AS `count`,`dealID` FROM `deal_external_share` WHERE `dealID`='$dealID' ");
                                    $external_share_sum = 0;
                                    $external_VAT_sum = 0;
                                    if ($check_external['count'] > 0) {
                                        $external_loop = $dbase->queryToWhile_2("SELECT `id`, `dealID`, `user_type`, `userID`, `percentage`, `share_amount`, `VAT`, `VAT_amount` FROM `deal_external_share` WHERE `dealID`='$dealID' ");
                                        $external_share_sum = 0;
                                        $external_VAT_sum = 0;
                                        foreach (array_filter($external_loop) as $external_key => $external_val) {
                                            $extID = $external_val['id'];
                                            $ext_percentage = $external_val['percentage'];
                                            $ext_VAT = $external_val['VAT'];
                                            $ext_new_amount = ($ext_percentage * $commission_amount) / 100;
                                            $ext_new_VAT_amount = ($ext_VAT * $ext_new_amount) / 100;
                                            $dbase->execute("UPDATE `deal_external_share` SET `share_amount`='$ext_new_amount',`VAT_amount`='$ext_new_VAT_amount' WHERE `id`='$extID' ");
                                            $external_share_sum = $external_share_sum + $ext_new_amount;
                                            $external_VAT_sum = $external_VAT_sum + $ext_new_VAT_amount;
                                        }
                                    }

                                    $check_other_exist = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum`  FROM `other_expenses` WHERE `dealID`='$dealID'  ");
                                    $other_expense_sum = $check_other_exist['sum'];

                                    $gross_commission = $commission_amount - $external_share_sum - $other_expense_sum;
                                    $new_final_VAT = $VAT_amount - $external_VAT_sum;

                                    $check_internal = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`dealID` FROM `deal_internal_share` WHERE `dealID`='$dealID' ");
                                    if ($check_internal['count'] > 0) {
                                        $internal_loop = $dbase->queryToWhile_2("SELECT `id`, `dealID`, `agentID`, `percentage_A_A`, `percentage_A_I` FROM `deal_internal_share` WHERE `dealID`='$dealID' ");
                                        foreach (array_filter($internal_loop) as $internal_key => $internal_val) {
                                            $intID = $internal_val['id'];
                                            $int_percentage_A_A = floatval($internal_val['percentage_A_A']);
                                            $int_percentage_A_I = $internal_val['percentage_A_I'];
                                            $int_new_amount_A_A = (floatval($int_percentage_A_A) * floatval($gross_commission)) / 100;
                                            $final_agent_amount = ($int_percentage_A_I * $int_new_amount_A_A) / 100;
                                            $int_new_amount_A_I = (floatval(100 - $int_percentage_A_I) * $int_new_amount_A_A) / 100;

                                            $dbase->execute("UPDATE `deal_internal_share` SET `final_agent_amount`='$final_agent_amount',`amount_A`='$int_new_amount_A_A',`amount_I`='$int_new_amount_A_I' WHERE `id`='$intID' ");
                                        }
                                    }

                                    $dbase->execute("UPDATE `deal` SET `final_VAT`='$new_final_VAT',`gross_commission`='$gross_commission',`modified_date`='$full_date',`modified_by`='$cUser' WHERE `id`='$dealID' ");
                                }
                                $dbase->updateAccountsCalc($dealID, 'tally');


                                $response = array('status' => 'success', 'dealID' => $dealID);
                            }
                        }
                    }
                }





                if ($mode == 'add-party-details') {

                    if (isset($send->first_party) and isset($send->second_party)) {
                        $dealID = '';
                        $action = 'add';
                        $send->dealID;
                        if (isset($send->dealID)) {
                            $dealID = mysqli_real_escape_string($tcon, $send->dealID);
                            if ($dealID != '') {
                                $deal_data = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`id` FROM `deal` WHERE `id`='$dealID' ");
                                $dealID = $deal_data['id'];
                                $action = 'edit';
                            }
                        }

                        $first_party = mysqli_real_escape_string($tcon, $send->first_party);
                        $second_party = mysqli_real_escape_string($tcon, $send->second_party);
                        $deal_date = mysqli_real_escape_string($tcon, $send->deal_date);

                        $join1 = json_decode($send->join_1);
                        $join2 = json_decode($send->join_2);

                        if ($action == 'add') {
                            if (isset($send->fy)) {
                                $fy = mysqli_real_escape_string($tcon, $send->fy);
                            } else {
                                $fy = date('Y');
                            }

if($cCompany=='indus-speciality'){
                    $obj = $dbase->getNextDealIDNew($fy,$cCompany);
                    }
                    if($cCompany=='indus'){
                    $obj = $dbase->getNextDealID($fy);
                    }
                            // $obj = $dbase->getNextDealID($fy);
                            $ref_number_new = $obj['new_ref'];
                            $max_id = $obj['next_id'];
                            if ($ref_number_new != '') {
                                // $max_id_ = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `max_id` FROM `deal` ");
                                // $max_id = $max_id_['max_id'] + 1;
                                // $date_part = $dbase->dateAnyFormat($full_date, 'Y');
                                // $ref_number_new_ = 'IRE-' . $date_part . '-TRN-' . $max_id;
                                // $check_ref = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal` WHERE `ref_number`='$ref_number_new_' ");

                                // if ($check_ref['count'] == 0) {
                                //     $ref_number_new = $ref_number_new_;
                                // } else {
                                //     $inc_count = $check_ref['count'];
                                //     $max_id = $max_id_['max_id'] + $inc_count;
                                //     $date_part = $dbase->dateAnyFormat($full_date, 'Y');
                                //     $ref_number_new = 'IRE-' . $date_part . '-TRN-' . $max_id;
                                //     $check_ref = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal` WHERE `ref_number`='$ref_number_new' ");
                                // }


                                $dealID = $dbase->execute_return_id("INSERT INTO `deal` (`sl_no`,`ref_number`,`first_party`, `second_party`, `created_by`, `created_date`, `modified_by`, `modified_date`,`deal_date`) VALUES ('$max_id','$ref_number_new','$first_party','$second_party','$cUser','$full_date','$cUser','$full_date','$deal_date')");
                                $response = array('status' => 'success', 'dealID' => $dealID);

                                foreach (array_filter($join1) as $jokey1 => $joval1) {
                                    $jo1 = $joval1->id;
                                    $dbase->execute("INSERT INTO `joint_party`(`userID`, `dealID`, `type`, `created_date`, `created_by`) VALUES ('$jo1','$dealID','first_party','$full_date','$cUser')");
                                }
                                foreach (array_filter($join2) as $jokey2 => $joval2) {
                                    $jo2 = $joval2->id;
                                    $dbase->execute("INSERT INTO `joint_party`(`userID`, `dealID`, `type`, `created_date`, `created_by`) VALUES ('$jo2','$dealID','second_party','$full_date','$cUser')");
                                }
                                
                                
                                if($cCompany =='indus-speciality'){
                                     $dbase->execute("UPDATE `deal` SET `branch`= '$cCompany' WHERE `id`='$dealID'  ");
                                }

                                $dbase->checkDealCompletion($dealID);
                            }
                        }
                    }
                    if ($action == 'edit') {
                        $dbase->execute("UPDATE `deal` SET `first_party`='$first_party', `second_party`='$second_party', `modified_by`='$cUser', `modified_date`='$full_date',`deal_date`='$deal_date' WHERE `id`='$dealID' ");


                        foreach (array_filter($join1) as $jokey1 => $joval1) {
                            $jo1 = $joval1->id;
                            $check_jo = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `joint_party` WHERE `userID` ='$jo1' AND `dealID`='$dealID' AND `type`='first_party' ");
                            if ($check_jo['count'] == 0) {
                                $dbase->execute("INSERT INTO `joint_party`(`userID`, `dealID`, `type`, `created_date`, `created_by`) VALUES ('$jo1','$dealID','first_party','$full_date','$cUser')");
                            }
                        }
                        foreach (array_filter($join2) as $jokey2 => $joval2) {
                            $jo2 = $joval2->id;
                            $check_jo_2 = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `joint_party` WHERE `userID` ='$jo2' AND `dealID`='$dealID' AND `type`='second_party' ");
                            if ($check_jo_2['count'] == 0) {
                                $dbase->execute("INSERT INTO `joint_party`(`userID`, `dealID`, `type`, `created_date`, `created_by`) VALUES ('$jo2','$dealID','second_party','$full_date','$cUser')");
                            }
                        }
                        $dbase->execute("UPDATE `deal` SET `modified_date`='$full_date',`modified_by`='$cUser' WHERE `id`='$dealID' ");
                        $dbase->updateAccountsCalc($dealID, 'tally');
                        $dbase->checkDealCompletion($dealID);
                        $response = array('status' => 'success', 'dealID' => $dealID);
                    }
                }













                if ($mode == 'add_internal_share') {

                    if (isset($send->dealID)) {
                        $dealID = mysqli_real_escape_string($tcon, $send->dealID);
                        $agent_array = json_decode($send->array);

                        $check_deal = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`id`,`purchase_price`,`commission_percentage`,`commission_amount`,`VAT_amount`,`VAT_percentage`,`final_VAT`,`gross_commission` FROM `deal` WHERE `id`='$dealID' ");

                        if ($check_deal['count'] > 0) {
                            $check_internal_exist = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`created_date`,`created_by` FROM `deal_internal_share` WHERE `dealID`='$dealID'  ");

                            $created_date = $full_date;
                            $created_by = $cUser;

                            if ($check_internal_exist['count'] > 0) {
                                $dbase->execute("DELETE FROM `deal_internal_share` WHERE `dealID`='$dealID' ");
                                $created_date = $check_internal_exist['created_date'];
                                $created_by = $check_internal_exist['created_by'];
                            }

                            foreach (array_filter($agent_array) as $agent_each_key => $agent_each_value) {

                                $comment = mysqli_real_escape_string($tcon, $agent_each_value->comment);
                                $agentID = mysqli_real_escape_string($tcon, $agent_each_value->agent);
                                $agent_percentage_A_A = mysqli_real_escape_string($tcon, $agent_each_value->percentage_AA);
                                $agent_amount_A_A = mysqli_real_escape_string($tcon, $agent_each_value->amount_AA);

                                $agent_commission = mysqli_real_escape_string($tcon, $agent_each_value->agent_commission);
                                $incentive = mysqli_real_escape_string($tcon, $agent_each_value->incentive);
                                $agent_commission_amount = mysqli_real_escape_string($tcon, $agent_each_value->agent_commission_amount);
                                $incentive_amount = mysqli_real_escape_string($tcon, $agent_each_value->incentive_amount);

                                $indus_percentage_A_I = mysqli_real_escape_string($tcon, $agent_each_value->percentage_AI);
                                $indus_amount_A_I = mysqli_real_escape_string($tcon, $agent_each_value->amount_I);


                                $agent_amount_final = $agent_amount_A_A - $indus_amount_A_I;

                                $dbase->execute("INSERT INTO `deal_internal_share`(`comment`,`incentive_amount`,`agent_commission_amount`,`agent_commission`,`incentive`,`dealID`, `agentID`, `percentage_A_A`, `amount_A`, `percentage_A_I`, `amount_I`,`final_agent_amount`, `created_date`, `created_by`, `modified_date`, `modified_by`) VALUES ('$comment','$incentive_amount','$agent_commission_amount','$agent_commission','$incentive','$dealID','$agentID','$agent_percentage_A_A','$agent_amount_A_A','$indus_percentage_A_I','$indus_amount_A_I','$agent_amount_final','$created_date','$created_by','$full_date','$cUser')");
                            }
                            $dbase->updateAccountsCalc($dealID, 'tally');
                            $dbase->updateAccountsCalc($dealID, 'sharing-net');
                            $response = array('message' => 'Deal updated successfully', 'status' => 'success');
                        }
                    }
                }



                if ($mode == 'add_external_share') {

                    if (isset($send->dealID)) {
                        $dealID = mysqli_real_escape_string($tcon, $send->dealID);
                        $amount_balance = mysqli_real_escape_string($tcon, $send->amount_balance);
                        $total_VAT = mysqli_real_escape_string($tcon, $send->total_VAT);
                        $agent_array = json_decode($send->array);


                        $check_deal = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`id`,`purchase_price`,`commission_percentage`,`commission_amount`,`VAT_amount`,`VAT_percentage`,`final_VAT`,`gross_commission` FROM `deal` WHERE `id`='$dealID' ");

                        if ($check_deal['count'] > 0) {
                            $check_internal_exist = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`created_date`,`created_by` FROM `deal_external_share` WHERE `dealID`='$dealID'  ");

                            $created_date = $full_date;
                            $created_by = $cUser;
                            $new_final_VAT = $check_deal['VAT_amount'] - $amount_balance;
                            $new_gross_commission = $amount_balance;
                            if ($check_internal_exist['count'] > 0) {
                                $dbase->execute("DELETE FROM `deal_external_share` WHERE `dealID`='$dealID' ");
                                $created_date = $check_internal_exist['created_date'];
                                $created_by = $check_internal_exist['created_by'];
                            }

                            $other_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `other_expenses` WHERE `dealID`='$dealID' ");
                            $total_other = 0;
                            if ($other_sum['sum'] > 0 and $other_sum['sum'] < $amount_balance) {
                                $total_other = $other_sum['sum'];
                                $new_gross_commission =   $amount_balance - $total_other;
                            }
                            if ($other_sum['sum'] >= $amount_balance) {
                                $dbase->execute("DELETE FROM `other_expenses` WHERE `dealID`='$dealID' ");
                            }

                            $dbase->execute("UPDATE `deal` SET `final_VAT`='$new_final_VAT',`gross_commission`='$new_gross_commission' WHERE `id`='$dealID' ");
                            foreach (array_filter($agent_array) as $agent_each_key => $agent_each_value) {

                                $agentID = mysqli_real_escape_string($tcon, $agent_each_value->user);
                                $comment = mysqli_real_escape_string($tcon, $agent_each_value->comment);
                                $user_type = mysqli_real_escape_string($tcon, $agent_each_value->user_type);
                                $percentage = mysqli_real_escape_string($tcon, $agent_each_value->percentage);
                                $share_amount = mysqli_real_escape_string($tcon, $agent_each_value->amount);

                                $ext_VAT = mysqli_real_escape_string($tcon, $agent_each_value->VAT);
                                $ext_VAT_amount = mysqli_real_escape_string($tcon, $agent_each_value->VAT_amount);

                                $dbase->execute("INSERT INTO `deal_external_share` (`comment`,`dealID`, `user_type`, `userID`, `percentage`,`share_amount`, `VAT`,`VAT_amount`,`created_date`, `created_by`, `modified_date`, `modified_by`)VALUE('$comment','$dealID','$user_type','$agentID','$percentage','$share_amount','$ext_VAT','$ext_VAT_amount','$created_date','$created_by','$full_date','$cUser') ");
                            }

                            $new_amount_A_A = 0;
                            $new_amount_A_I = 0;
                            $final = 0;
                            $internal_loop = $dbase->queryToWhile_2("SELECT `id`, `dealID`, `agentID`, `percentage_A_A`, `amount_A`, `percentage_A_I`, `amount_I`,`final_agent_amount` FROM `deal_internal_share` WHERE `dealID`='$dealID' AND `id`<>'' ");
                            foreach (array_filter($internal_loop) as $int_key => $int_val) {
                                $internal_each_id = $int_val['id'];
                                $new_amount_A_A = ($int_val['percentage_A_A'] * $new_gross_commission) / 100;
                                $new_amount_A_I = ($int_val['percentage_A_I'] * $new_amount_A_A) / 100;
                                $final = $new_amount_A_A - $new_amount_A_I;

                                $dbase->execute("UPDATE `deal_internal_share` SET `amount_A` = '$new_amount_A_A',`amount_I`='$final',`final_agent_amount`='$new_amount_A_I' WHERE `id`='$internal_each_id' ");
                            }

                            $dbase->updateAccountsCalc($dealID, 'tally');
                            $dbase->updateAccountsCalc($dealID, 'sharing-net');
                            $response = array('message' => 'Deal updated successfully', 'status' => 'success');
                        }
                    }
                }

                if ($mode == 'task_column' or $mode == 'sales_report_column' or $mode == 'lead_column' or $mode == 'customer_column' or $mode == 'internal_user_column' or $mode == 'external_user_column' or $mode == 'agent_report_column' or $mode == 'invoice_column' or $mode == 'aml_summary_column' or $mode == 'deal_connect') {
                    $setting_value_constrct = '';
                    if (isset($send->value) && isset($send->module)) {
                        $value = json_decode($send->value);
                        $module = mysqli_real_escape_string($tcon, $send->module);
                        foreach (array_filter($value) as $key => $value_each) {
                            $setting_value = mysqli_real_escape_string($tcon, $value_each);
                            $setting_value_constrct .= $setting_value . ',';
                        }
                        $setting_value_constrct = trim($setting_value_constrct);
                        $dbase->execute("DELETE FROM `setting_preference` WHERE `userID`='$cUser' AND `setting_type`='column' AND `module`='$module' ");
                        $dbase->execute("INSERT INTO `setting_preference`( `userID`, `setting_type`, `module`, `created_date`, `created_by`, `setting_value`) VALUES ('$cUser','column','$module','$full_date','$cUser','$setting_value_constrct')");
                        $response = array('status' => 'success', 'message' => 'Table column has been updated');
                    }
                }

                if ($mode == 'deal_column') {
                    $setting_value_constrct = '';
                    if (isset($send->value) && isset($send->module)) {
                        $value = json_decode($send->value);
                        $module = mysqli_real_escape_string($tcon, $send->module);
                        foreach (array_filter($value) as $key => $value_each) {
                            $setting_value = mysqli_real_escape_string($tcon, $value_each);
                            $setting_value_constrct .= $setting_value . ',';
                        }
                        $setting_value_constrct = trim($setting_value_constrct);
                        $dbase->execute("DELETE FROM `setting_preference` WHERE `userID`='$cUser' AND `setting_type`='column' AND `module`='$module' ");
                        $dbase->execute("INSERT INTO `setting_preference`( `userID`, `setting_type`, `module`, `created_date`, `created_by`, `setting_value`) VALUES ('$cUser','column','$module','$full_date','$cUser','$setting_value_constrct')");
                        $response = array('status' => 'success', 'message' => 'Table column has been updated');
                    }
                }


                if ($mode == 'connect-lead') {
                    if (isset($send->leadID) && isset($send->dealID)) {
                        $comment = mysqli_real_escape_string($tcon, $send->comment);
                        $leadID = mysqli_real_escape_string($tcon, $send->leadID);
                        $dealID = mysqli_real_escape_string($tcon, $send->dealID);


                        $lead_row =  $mbase->queryto_fetch_api("SELECT `source` FROM `lead` WHERE `id`='$leadID' ");


                        $source = $lead_row['source'];

                        if ($leadID != '' and $dealID != '') {
                            $check_row =  $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`id` FROM `deal_lms_integration` WHERE `dealID`='$dealID' ");

                            if ($check_row['count'] > 0) {
                                $id = $check_row['id'];
                                $dbase->execute("DELETE FROM `deal_lms_integration` WHERE `id`='$id' ");
                            }
                            $dbase->execute("INSERT INTO `deal_lms_integration`(`leadID`, `dealID`, `created_date`, `created_by`, `comment`) VALUES ('$leadID','$dealID','$full_date','$cUser','$comment') ");
                            $dbase->execute("UPDATE `deal` SET `lms_id`='$leadID',`lead_source`='$source' WHERE `id`='$dealID' ");
                            $response = array('status' => 'success');
                        }
                    }
                }

                if ($mode == 'delete_internal_share') {

                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $deal_row = $dbase->execute("SELECT `dealID` FROM `deal_internal_share`  WHERE `id`='$id' ");
                        $dbase->execute("DELETE FROM `deal_internal_share`  WHERE `id`='$id' ");
                        $dealID = $deal_row['dealID'];
                        $dbase->updateAccountsCalc($dealID, 'tally');
                        $dbase->updateAccountsCalc($dealID, 'sharing-net');
                        $response = array('message' => 'Internal sharing deleted successfully', 'status' => 'success');
                    }
                }




                if ($mode == 'add-industry') {

                    if (isset($send->name) and isset($send->parent)) {
                        $name = mysqli_real_escape_string($tcon, $send->name);
                        $parent =  $send->parent;
                        $score = $parent->risk_score;
                        if ($name != '' and $parent != '' and $score != '') {
                            $id = $dbase->execute_return_id("INSERT INTO `_industry`(`title`, `risk_score`, `risk_rating`) VALUES ('$name','$score','')");
                            $industry = $dbase->queryToWhile_2("SELECT `id`, `title`, `risk_score` FROM `_industry` ORDER BY `title` ASC ");
                            $response = array('id' => $id, 'message' => 'Internal sharing deleted successfully', 'status' => 'success', 'list' => array_filter($industry));
                        }
                    }
                }





                if ($mode == 'add_additional_expense') {

                    if (isset($send->dealID)) {
                        $dealID = mysqli_real_escape_string($tcon, $send->dealID);
                        $internal_expense_array = json_decode($send->array);
                        $total = mysqli_real_escape_string($tcon, $send->total);
                        if ($total > 0) {

                            $check_deal = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`id`,`purchase_price`,`gross_commission` FROM `deal` WHERE `id`='$dealID' ");


                            if ($check_deal['count'] > 0) {
                                $check_internal_expense_exist = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`created_date`,`created_by`,SUM(`amount`) AS `sum`  FROM `additional_expenses` WHERE `dealID`='$dealID'  ");

                                $internal_expense_current_sum = $check_internal_expense_exist['sum'];
                                $created_date = $full_date;
                                $created_by = $cUser;

                                if ($check_internal_expense_exist['count'] > 0) {
                                    $dbase->execute("DELETE FROM `additional_expenses` WHERE `dealID`='$dealID' ");
                                    $created_date = $check_internal_expense_exist['created_date'];
                                    $created_by = $check_internal_expense_exist['created_by'];
                                }

                                foreach (array_filter($internal_expense_array) as $int_each_key => $int_each_value) {
                                    $purpose = mysqli_real_escape_string($tcon, $int_each_value->purpose);
                                    $amount = mysqli_real_escape_string($tcon, $int_each_value->amount);

                                    $dbase->execute("INSERT INTO `additional_expenses` (`dealID`, `purpose`, `amount`, `created_date`, `created_by`, `modified_date`, `modified_by`)VALUE('$dealID','$purpose','$amount','$created_date','$created_by','$full_date','$cUser') ");
                                }
                                $dbase->updateAccountsCalc($dealID, 'tally');
                                $dbase->updateAccountsCalc($dealID, 'sharing-net');
                                $response = array('message' => 'Deal updated successfully', 'status' => 'success');
                            }
                        }
                    }
                }


                if ($mode == 'add_other_internal_expense') {

                    if (isset($send->dealID)) {
                        $dealID = mysqli_real_escape_string($tcon, $send->dealID);
                        $other_internal_expense_array = json_decode($send->array);
                        $total = mysqli_real_escape_string($tcon, $send->total);
                        if ($total > 0) {

                            $check_deal = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`id`,`purchase_price`,`gross_commission`,`commission_amount` FROM `deal` WHERE `id`='$dealID' ");


                            if ($check_deal['count'] > 0) {
                                $check_internal_expense_exist = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`created_date`,`created_by`,SUM(`amount`) AS `sum`  FROM `internal_expenses` WHERE `dealID`='$dealID'  ");

                                $internal_expense_current_sum = $check_internal_expense_exist['sum'];
                                $created_date = $full_date;
                                $created_by = $cUser;

                                if ($check_internal_expense_exist['count'] > 0) {
                                    $dbase->execute("DELETE FROM `internal_expenses` WHERE `dealID`='$dealID' ");
                                    $created_date = $check_internal_expense_exist['created_date'];
                                    $created_by = $check_internal_expense_exist['created_by'];
                                }

                                foreach (array_filter($other_internal_expense_array) as $int_each_key => $int_each_value) {

                                    $purpose = mysqli_real_escape_string($tcon, $int_each_value->purpose);
                                    $amount = mysqli_real_escape_string($tcon, $int_each_value->amount);

                                    $dbase->execute("INSERT INTO `internal_expenses` (`dealID`, `purpose`, `amount`, `created_date`, `created_by`, `modified_date`, `modified_by`)VALUE('$dealID','$purpose','$amount','$created_date','$created_by','$full_date','$cUser') ");
                                }

                                $dbase->updateAccountsCalc($dealID, 'tally');
                                $dbase->updateAccountsCalc($dealID, 'sharing-net');
                                $response = array('message' => 'Deal updated successfully', 'status' => 'success');
                            }
                        }
                    }
                }





                if ($mode == 'add_other_expense') {

                    if (isset($send->dealID)) {
                        $dealID = mysqli_real_escape_string($tcon, $send->dealID);
                        $other_array = json_decode($send->array);
                        $total = mysqli_real_escape_string($tcon, $send->total);
                        if ($total > 0) {

                            $check_deal = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`id`,`purchase_price`,`gross_commission` FROM `deal` WHERE `id`='$dealID' ");




                            if ($check_deal['count'] > 0) {
                                $check_other_exist = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`created_date`,`created_by`,SUM(`amount`) AS `sum`  FROM `other_expenses` WHERE `dealID`='$dealID'  ");

                                $other_current_sum = $check_other_exist['sum'];
                                $created_date = $full_date;
                                $created_by = $cUser;
                                $new_gross_commission = ($check_deal['gross_commission'] + $other_current_sum) -  $total;
                                if ($new_gross_commission > 0) {

                                    if ($check_other_exist['count'] > 0) {
                                        $dbase->execute("DELETE FROM `other_expenses` WHERE `dealID`='$dealID' ");
                                        $created_date = $check_other_exist['created_date'];
                                        $created_by = $check_other_exist['created_by'];
                                    }
                                    $dbase->execute("UPDATE `deal` SET `gross_commission`='$new_gross_commission' WHERE `id`='$dealID' ");

                                    foreach (array_filter($other_array) as $other_each_key => $agent_each_value) {
                                        $purpose = mysqli_real_escape_string($tcon, $agent_each_value->purpose);
                                        $amount = mysqli_real_escape_string($tcon, $agent_each_value->amount);
                                        $dbase->execute("INSERT INTO `other_expenses` (`dealID`, `purpose`, `amount`, `created_date`, `created_by`, `modified_date`, `modified_by`)VALUE('$dealID','$purpose','$amount','$created_date','$created_by','$full_date','$cUser') ");
                                    }

                                    $new_amount_A_A = 0;
                                    $final = 0;
                                    $new_amount_A_I = 0;
                                    $internal_loop = $dbase->queryToWhile_2("SELECT `id`, `dealID`, `agentID`, `percentage_A_A`, `amount_A`, `percentage_A_I`, `amount_I`,`final_agent_amount` FROM `deal_internal_share` WHERE `dealID`='$dealID' AND `id`<>'' ");
                                    foreach (array_filter($internal_loop) as $int_key => $int_val) {
                                        $internal_each_id = $int_val['id'];
                                        $new_amount_A_A = ($int_val['percentage_A_A'] * $new_gross_commission) / 100;
                                        $new_amount_A_I = ($int_val['percentage_A_I'] * $new_amount_A_A) / 100;
                                        $new_amount_I = $new_amount_A_A - $new_amount_A_I;
                                        // $final = $new_amount_A_A - $new_amount_A_I;

                                        $dbase->execute("UPDATE `deal_internal_share` SET `amount_A` = '$new_amount_A_A',`amount_I`='$new_amount_I',`final_agent_amount`='$new_amount_A_I' WHERE `id`='$internal_each_id' ");
                                    }

                                    $dbase->updateAccountsCalc($dealID, 'tally');
                                    $dbase->updateAccountsCalc($dealID, 'sharing-net');
                                    $response = array('message' => 'Deal updated successfully', 'status' => 'success');
                                }
                            }
                        }
                    }
                }


                if ($mode == 'delete_expense') {

                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $other_expense = $dbase->queryto_fetch_api("SELECT `amount`,`dealID` FROM `other_expenses` WHERE `id`='$id' ");
                        $amount = $other_expense['amount'];
                        $dealID = $other_expense['dealID'];
                        $deal_row = $dbase->queryto_fetch_api("SELECT `gross_commission`,`commission_amount` FROM `deal` WHERE `id`='$dealID' ");
                        $external_sum = $dbase->queryto_fetch_api("SELECT SUM(`share_amount`) AS `sum` FROM `deal_external_share` WHERE `dealID`='$dealID'  ");
                        $other_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `other_expenses` WHERE `dealID`='$dealID'  ");

                        $other_sum_amount = $other_sum['sum'];
                        $external_sum_amount = $external_sum['sum'];
                        $deal_total_commission = $deal_row['commission_amount'];
                        $new_gross_commission = ($deal_total_commission - $external_sum_amount - $other_sum_amount) + $amount;

                        $new_amount_A_A = 0;
                        $new_amount_A_I = 0;
                        $internal_loop = $dbase->queryToWhile_2("SELECT `id`, `dealID`, `agentID`, `percentage_A_A`, `amount_A`, `percentage_A_I`, `amount_I`,`final_agent_amount` FROM `deal_internal_share` WHERE `dealID`='$dealID' AND `id`<>'' ");
                        foreach (array_filter($internal_loop) as $int_key => $int_val) {

                            $internal_each_id = $int_val['id'];

                            $new_amount_A_A = ($int_val['percentage_A_A'] * $new_gross_commission) / 100;
                            $new_amount_A_I = ($int_val['percentage_A_I'] * $new_amount_A_A) / 100;
                            $final = $new_amount_A_A - $new_amount_A_I;

                            $dbase->execute("UPDATE `deal_internal_share` SET `amount_A` = '$new_amount_A_A',`amount_I`='$final',`final_agent_amount`='$new_amount_A_I' WHERE `id`='$internal_each_id' ");
                        }


                        $dbase->execute("UPDATE `deal` SET `gross_commission`='$new_gross_commission' WHERE `id`='$dealID' ");
                        $dbase->execute("DELETE FROM `other_expenses`  WHERE `id`='$id' ");
                        $dbase->execute("DELETE FROM `payment_voucher` WHERE `category`='deal' AND `type_of_pay`='other_external' AND `payID`='$id'  ");

                        $dbase->updateAccountsCalc($dealID, 'tally');
                        $dbase->updateAccountsCalc($dealID, 'sharing-net');
                        $dbase->updateAccountsCalc($dealID, 'payout');




                        $response = array('message' => 'Expese deleted successfully', 'status' => 'success');
                    }
                }
            }



            if ($mode == 'add-manager-fee') {

                if (isset($send->dealID) && isset($send->amount)) {
                    $dealID = mysqli_real_escape_string($tcon, $send->dealID);
                    $amount = mysqli_real_escape_string($tcon, $send->amount);
                    $manager = mysqli_real_escape_string($tcon, $send->manager);
                    $percent = mysqli_real_escape_string($tcon, $send->percent);

                    $manager_fee_count = $dbase->queryto_fetch_api("SELECT COUNT(`id`) AS `count`,`id` FROM `deal_manager_fee` WHERE `dealID`='$dealID' AND `manager`='$manager' ");
                    if ($manager_fee_count['count'] == 0) {
                        $dbase->execute("INSERT INTO `deal_manager_fee`( `amount`, `percentage`, `dealID`, `created_date`, `created_by`, `manager`, `status`) VALUES ('$amount','$percent','$dealID','$full_date','$cUser','$manager','')");
                        $response = array('message' => 'Expense added successfully', 'status' => 'success');
                    } else {
                        $up_id = $manager_fee_count['id'];
                        $manager_fee_count = $dbase->execute("UPDATE `amount`='$amount',`percentage`='$percent',`manager`='$manager' FROM `deal_manager_fee` WHERE `id`='$up_id' AND  `manager`='$manager' ");
                        $response = array('message' => 'Expense added successfully', 'status' => 'success');
                    }
                    $dbase->updateAccountsCalc($dealID, 'tally');
                    $dbase->updateAccountsCalc($dealID, 'sharing-net');
                }
            }


            if ($mode == 'delete_additional_expense') {

                if (isset($send->id)) {
                    $id = mysqli_real_escape_string($tcon, $send->id);
                    $internal_expense = $dbase->queryto_fetch_api("SELECT `amount`,`dealID` FROM `additional_expenses` WHERE `id`='$id' ");
                    $amount = $internal_expense['amount'];
                    $dealID = $internal_expense['dealID'];
                    $internal_expense_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `additional_expenses` WHERE `dealID`='$dealID'  ");
                    $dbase->execute("DELETE FROM `additional_expenses`  WHERE `id`='$id' ");


                    $dbase->updateAccountsCalc($dealID, 'tally');
                    $dbase->updateAccountsCalc($dealID, 'sharing-net');
                    $response = array('message' => 'Expense deleted successfully', 'status' => 'success');
                }
            }

            if ($mode == 'delete_other_internal_expense') {

                if (isset($send->id)) {
                    $id = mysqli_real_escape_string($tcon, $send->id);
                    $internal_expense = $dbase->queryto_fetch_api("SELECT `amount`,`dealID` FROM `internal_expenses` WHERE `id`='$id' ");
                    $amount = $internal_expense['amount'];
                    $dealID = $internal_expense['dealID'];
                    $internal_expense_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `internal_expenses` WHERE `dealID`='$dealID'  ");
                    $dbase->execute("DELETE FROM `internal_expenses`  WHERE `id`='$id' ");
                    $dbase->execute("DELETE FROM `payment_voucher` WHERE `category`='deal' AND `type_of_pay`='other_internal' AND `payID`='$id'  ");

                    $dbase->updateAccountsCalc($dealID, 'tally');
                    $dbase->updateAccountsCalc($dealID, 'sharing-net');
                    $dbase->updateAccountsCalc($dealID, 'payout');
                    $response = array('message' => 'Expense deleted successfully', 'status' => 'success');
                }
            }


            if ($mode == 'add-leave-request') {

                if (isset($send->userID) and isset($send->action) and isset($send->leave_from) and isset($send->leave_to) and isset($send->leave_type)) {

                    $userID = mysqli_real_escape_string($tcon, $send->userID);
                    $action = mysqli_real_escape_string($tcon, $send->action);
                    $leave_type = mysqli_real_escape_string($tcon, $send->leave_type);
                    $leave_from = mysqli_real_escape_string($tcon, $send->leave_from);
                    $leave_to = mysqli_real_escape_string($tcon, $send->leave_to);
                    $comment = isset($send->comment) ? mysqli_real_escape_string($tcon, $send->comment) : '';
                    $reason = isset($send->reason) ? mysqli_real_escape_string($tcon, $send->reason) : '';

                    $manager_query = $dbase->queryto_fetch_api("SELECT `reporting_manager` FROM `user` WHERE `userID`='$userID' ");
                    $manager = $manager_query['reporting_manager'];

                    if ($action == 'edit') {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                    }

                    $check_leave_count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `leave_request` WHERE `requested_by`='$userID' AND `leave_type`='$leave_type' ");
                    $check_max = $dbase->queryto_fetch_api("SELECT `max` FROM `leave_types` WHERE `slug`='$leave_type' ");
                    $max = $check_max['max'];
                    if ($max >= $check_leave_count['count']) {

                        $insID = $dbase->execute_return_id("INSERT INTO `leave_request`( `requested_by`, `requested_date`, `leave_type`, `status`, `from_date`, `to_date`, `reason`, `comment`, `manager`) VALUES ('$userID','$full_date','$leave_type','NEW','$leave_from','$leave_to','$reason','$comment','$manager')");



                        $hr_emails = "joey.soletario@indusre.ae";

                        $body = '<table align="left" width="100%" cellpadding="5"><tr><td>I hope this email finds you well.This is to inform you that a new leave request has been submitted and requires your attention. The details of the request are as follows: Thank you for your attention to this matter.</td></tr><tr><td>Leave Request :' . $percentage . '% </td></tr><tr><td>Comment : ' . $comment . ' </td></tr><tr><td>Requested by : ' . $cName . ' </td></tr></table>';
                        $emailhtml = $dEmail->getEmailTemplate('Leave Request', $body);
                        $dEmail->sendMail('New Leave Request', $emailhtml, $hr_emails);


                        $response = array('message' => '', 'status' => 'success');
                    }
                }
            }


            if ($mode == 'approve_leave') {
                if (isset($send->id)) {
                    $id = mysqli_real_escape_string($tcon, $send->id);
                    $hr_approval = '';
                    $hr_approved_date = '';
                    if ($cType == 'HR') {
                        $hr_approval = 'APPROVED';
                        $hr_approved_date = $full_date;
                    }
                    $check_leave_count = $dbase->execute("UPDATE  `leave_request` SET `status`='APPROVED',`hr_approval`='$hr_approval',`hr_approved_date`='$hr_approved_date' WHERE `id`='$id' ");
                    $response = array('message' => 'Leave request has been approved', 'status' => 'success');
                }
            }

            if ($mode == 'reject_leave') {
                if (isset($send->id)) {
                    $id = mysqli_real_escape_string($tcon, $send->id);
                    $check_leave_count = $dbase->execute("UPDATE  `leave_request` SET `status`='REJECTED',`approved_date`='$full_date',`approved_by`='$cUser' WHERE `id`='$id' ");
                    $response = array('message' => 'Leave request has been approved', 'status' => 'success');
                }
            }




            if ($mode == 'modify_permission') {

                if (isset($send->id)) {
                    $id = mysqli_real_escape_string($tcon, $send->id);
                    $transaction =  $send->transaction;
                    $transaction_read = mysqli_real_escape_string($tcon, $transaction->read);
                    $transaction_write = mysqli_real_escape_string($tcon, $transaction->write);
                    $invoice =  $send->invoice;
                    $invoice_read = mysqli_real_escape_string($tcon, $invoice->read);
                    $invoice_write = mysqli_real_escape_string($tcon, $invoice->write);
                    $employee =  $send->employee;
                    $employee_read = mysqli_real_escape_string($tcon, $employee->read);
                    $employee_write = mysqli_real_escape_string($tcon, $employee->write);
                    $customer =  $send->customer;
                    $customer_read = mysqli_real_escape_string($tcon, $customer->read);
                    $customer_write = mysqli_real_escape_string($tcon, $customer->write);
                    $file =  $send->file;
                    $file_read = mysqli_real_escape_string($tcon, $file->read);
                    $file_write = mysqli_real_escape_string($tcon, $file->write);
                    $lms =  $send->lms;
                    $lms_read = mysqli_real_escape_string($tcon, $lms->read);
                    $lms_write = mysqli_real_escape_string($tcon, $lms->write);
                    $report_ =  $send->report;
                    $report = mysqli_real_escape_string($tcon, $report_->read);
                    $task =  $send->task;
                    $task_write = mysqli_real_escape_string($tcon, $task->read);
                    $task_read = mysqli_real_escape_string($tcon, $task->write);
                    $attendance =  $send->attendance;
                    $attendance_write = mysqli_real_escape_string($tcon, $attendance->read);
                    $attendance_read = mysqli_real_escape_string($tcon, $attendance->write);
                    $voucher =  $send->attendance;
                    $voucher_write = mysqli_real_escape_string($tcon, $voucher->read);
                    $voucher_read = mysqli_real_escape_string($tcon, $voucher->write);
                    $request =  $send->request;
                    $request_write = mysqli_real_escape_string($tcon, $request->read);
                    $request_read = mysqli_real_escape_string($tcon, $request->write);
                    $settings_ =  $send->settings;
                    $settings = mysqli_real_escape_string($tcon, $settings_->read);


                    $dbase->execute("DELETE FROM `permission_set` WHERE `userID`='$id' ");
                    $dbase->execute("INSERT INTO `permission_set` (`settings`,`request_write`,`request_read`,`attendance_read`,`attendance_write`,`task_read`,`task_write`,`transaction_read`, `transaction_write`, `invoice_read`, `invoice_write`, `voucher_read`, `voucher_write`, `customer_read`, `customer_write`, `employee_read`, `employee_write`, `file_read`, `file_write`, `lms_read`, `lms_write`, `report`,`userID`)VALUES('$settings','$request_write','$request_read','$attendance_read','$attendance_write','$task_read','$task_write','$transaction_read','$transaction_write', '$invoice_read', '$invoice_write', '$voucher_read', '$voucher_write', '$customer_read', '$customer_write', '$employee_read', '$employee_write', '$file_read', '$file_write', '$lms_read', '$lms_write', '$report','$id') ");

                    $response = array('message' => 'Modified successfully', 'status' => 'success');
                }
            }


            if ($mode == 'approve_passport_req') {
                if (isset($send->id)) {
                    $id = mysqli_real_escape_string($tcon, $send->id);
                    $check_leave_count = $dbase->execute("UPDATE  `passport_request` SET `status`='APPROVED',`approved_date`='$full_date',`approved_by`='$cUser' WHERE `id`='$id' ");
                    $response = array('message' => 'Request has been approved', 'status' => 'success');
                }
            }
            if ($mode == 'approve_cash_req') {
                if (isset($send->id)) {
                    $id = mysqli_real_escape_string($tcon, $send->id);
                    $check_leave_count = $dbase->execute("UPDATE  `cash_request` SET `status`='APPROVED',`approved_date`='$full_date',`approved_by`='$cUser' WHERE `id`='$id' ");
                    $response = array('message' => 'Request has been approved', 'status' => 'success');
                }
            }




            if ($mode == 'update-cash-request') {

                if (isset($send->accounts_remark) and isset($send->eligibility) and isset($send->id)) {

                    $id = mysqli_real_escape_string($tcon, $send->id);
                    $eligibility = mysqli_real_escape_string($tcon, $send->eligibility);
                    $accounts_remark = isset($send->accounts_remark) ? mysqli_real_escape_string($tcon, $send->accounts_remark) : '';
                    $dbase->execute("UPDATE `cash_request` SET `accounts_remark`='$accounts_remark',`eligibility`='$eligibility',`accountant`='$cUser' WHERE `id`='$id' ");
                    $response = array('message' => 'Updated', 'status' => 'success');
                }
            }



            if ($mode == 'add-passport-request') {

                if (isset($send->request_date) and isset($send->exp_return) and isset($send->reason)) {

                    $userID = $cUser;

                    $request_date = mysqli_real_escape_string($tcon, $send->request_date);
                    $exp_return = mysqli_real_escape_string($tcon, $send->exp_return);
                    $local_phone = isset($send->local_phone) ? mysqli_real_escape_string($tcon, $send->local_phone) : '';
                    $residing_country = isset($send->residing_country) ? mysqli_real_escape_string($tcon, $send->residing_country) : '';
                    $comment = isset($send->comment) ? mysqli_real_escape_string($tcon, $send->comment) : '';
                    $reason = isset($send->reason) ? mysqli_real_escape_string($tcon, $send->reason) : '';

                    if (isset($send->id) and $send->id != '') {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $check = $dbase->queryto_fetch_api("SELECT `userID`,`created_by` FROM `passport_request` WHERE `id`='$id' ");
                        if ($check['created_by'] == $cUser || $cType == 'HR') {
                            $dbase->execute("UPDATE `passport_request` SET `reason`='$reason', `comment`='$comment', `request_date`='$request_date', `exp_return`='$exp_return', `residing_country`='$residing_country', `local_phone`='$local_phone',`modified_date`='$full_date', `modified_by`='$cUser' WHERE `id`='$id' ");
                            $response = array('message' => 'Submitted succesfully', 'status' => 'success');
                        }
                    } else {
                        $dbase->execute("INSERT INTO `passport_request`(`reason`,`userID`, `comment`, `request_date`, `exp_return`, `residing_country`, `local_phone`, `status`, `created_date`, `created_by`, `modified_date`, `modified_by`) VALUES ('$reason','$userID','$comment','$request_date','$exp_return','$residing_country','$local_phone','NEW','$full_date','$cUser','$full_date','$cUser')");
                        $response = array('message' => 'Submitted succesfully', 'status' => 'success');
                    }
                }
            }

            if ($mode == 'delete-staff-expense') {
                if (isset($send->id)) {
                    $id = mysqli_real_escape_string($tcon, $send->id);
                    $dbase->execute("DELETE FROM `expenses` WHERE `id`='$id' ");
                    $response = array('status' => 'success');
                }
            }

            if ($mode == 'add-staff-expense') {

                if (isset($send->pay_amount) and isset($send->pay_date) and isset($send->purpose) and isset($send->action)) {

                    $action = mysqli_real_escape_string($tcon, $send->action);
                    $pay_amount = mysqli_real_escape_string($tcon, $send->pay_amount);
                    $purpose = mysqli_real_escape_string($tcon, $send->purpose);
                    $comment = mysqli_real_escape_string($tcon, $send->comment);
                    $userid = mysqli_real_escape_string($tcon, $send->userid);
                    $pay_date = mysqli_real_escape_string($tcon, $send->pay_date);
                    $pandl = mysqli_real_escape_string($tcon, $send->pandl);
                    $expense_type = mysqli_real_escape_string($tcon, $send->expense_type);
                    $expense_category = mysqli_real_escape_string($tcon, $send->expense_category);

                    if ($action == 'add') {
                        $dbase->execute("INSERT INTO `expenses` (`expense_category`,`purpose`, `comment`, `userID`, `dated`, `amount`,`type`, `created_date`, `created_by`,`expense_type`) VALUES ('$expense_category','$purpose','$comment','$userid','$pay_date','$pay_amount','$pandl','$full_date','$cUser','$expense_type') ");
                    } elseif ($action == 'edit' and isset($send->id)) {

                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("UPDATE `expenses` SET `purpose`='$purpose', `comment`='$comment', `userID`='$userid', `dated`='$pay_date', `amount`='$pay_amount',`type`='$pandl', `modified_date`='$full_date', `modified_by`='$cUser',`expense_category`='$expense_category',`expense_type`='$expense_type' WHERE `id`='$id' ");
                    }

                    $response = array('status' => 'success');
                }
            }

            if ($mode == 'update-budget-status') {
                if (isset($send->value)) {
                    $id = mysqli_real_escape_string($tcon, $send->id);
                    $value = mysqli_real_escape_string($tcon, $send->value);
                    $dbase->execute("UPDATE `dynamic_budget` SET `status`='$value' WHERE `id`='$id' ");
                    $response = array('status' => 'success');
                }
            }

            if ($mode == 'delete-budget') {
                if (isset($send->id)) {
                    $id = mysqli_real_escape_string($tcon, $send->id);
                    $dbase->execute("DELETE FROM `dynamic_budget` WHERE `id`='$id' ");
                    $dbase->execute("DELETE FROM `budget_each` WHERE `mainID`='$id' ");
                    $response = array('status' => 'success');
                }
            }

            if ($mode == 'add-budget') {
                if (isset($send->bdata)) {

                    $bdata = $send->bdata;
                    $goal = mysqli_real_escape_string($tcon, $bdata->goal);
                    $profit_percentage = mysqli_real_escape_string($tcon, $bdata->profit_percentage);
                    $expense_percentage = mysqli_real_escape_string($tcon, $bdata->expense_percentage);
                    $overall_agent_share = mysqli_real_escape_string($tcon, $bdata->overall_agent_share);
                    $remaining_share = mysqli_real_escape_string($tcon, $bdata->remaining_share);
                    $marketing = mysqli_real_escape_string($tcon, $bdata->marketing);
                    $operation = mysqli_real_escape_string($tcon, $bdata->operation);
                    $office = mysqli_real_escape_string($tcon, $bdata->office);
                    $staff = mysqli_real_escape_string($tcon, $bdata->staff);
                    $operation_sub = $bdata->operation_sub;
                    $title = mysqli_real_escape_string($tcon, $bdata->title);

                    $id = '';
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                    }
                    if ($id != '') {
                        $dbase->execute("DELETE FROM `dynamic_budget` WHERE `id`='$id' ");
                        $dbase->execute("DELETE FROM `budget_each` WHERE `mainID`='$id' ");
                    }
                    $parent = $dbase->execute_return_id("INSERT INTO `dynamic_budget` (`title`, `created_date`, `status`, `created_by` ) VALUES ('$title','$full_date','ACT','$cUser')");
                    $bdata_array = (array)$bdata;
                    foreach (array_filter($bdata_array) as $keyb => $valueb) {
                        if ($keyb != 'operation_sub') {
                            $dbase->execute("INSERT INTO `budget_each`  (`mainID`, `title`, `percentage`) VALUES ('$parent','$keyb','$valueb')");
                        } else {
                            foreach (array_filter($operation_sub) as $key_sub => $value_sub) {

                                $sub_percent = $value_sub->percentage;
                                $sub_slug = $value_sub->slug;
                                $sub_amount = $value_sub->amount;

                                $dbase->execute("INSERT INTO `budget_each`  (`mainID`, `title`, `percentage`,`amount`) VALUES ('$parent','$sub_slug','$sub_percent','$sub_amount')");
                            }
                        }
                    }


                    $response = array('status' => 'success');
                }
            }



            if ($mode == 'add-cash-request') {

                if (isset($send->request_date) and isset($send->amount) and isset($send->reason)) {

                    $userID = $cUser;

                    $request_date = mysqli_real_escape_string($tcon, $send->request_date);
                    $amount = mysqli_real_escape_string($tcon, $send->amount);
                    $type = isset($send->type) ? mysqli_real_escape_string($tcon, $send->type) : '';
                    $comment = isset($send->comment) ? mysqli_real_escape_string($tcon, $send->comment) : '';
                    $reason = isset($send->reason) ? mysqli_real_escape_string($tcon, $send->reason) : '';

                    if (isset($send->id) and $send->id != '') {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $check = $dbase->queryto_fetch_api("SELECT `userID`,`created_by` FROM `passport_request` WHERE `id`='$id' ");
                        if ($check['created_by'] == $cUser || $cType == 'HR') {
                            $dbase->execute("UPDATE `cash_request` SET `reason`='$reason', `comment`='$comment', `request_date`='$request_date', `amount`='$amount', `type`='$type',`modified_date`='$full_date', `modified_by`='$cUser' WHERE `id`='$id' ");
                            $response = array('message' => 'Submitted succesfully', 'status' => 'success');
                        }
                    } else {
                        $dbase->execute("INSERT INTO `cash_request`(`reason`,`userID`, `comment`, `request_date`, `amount`, `type`, `status`, `created_date`, `created_by`, `modified_date`, `modified_by`) VALUES ('$reason','$userID','$comment','$request_date','$amount','$type','NEW','$full_date','$cUser','$full_date','$cUser')");
                        $response = array('message' => 'Submitted succesfully', 'status' => 'success');
                    }
                }
            }
        }
    }
}

echo json_encode($response);
