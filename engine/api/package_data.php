<?php
include "../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail');
$full_date = date("Y-m-d H:i");
$current_year = date("Y");

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");

    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];


        if (isset($data->send)) {
            $send = json_decode($data->send);


            if (isset($send->mode)) {


                if ($send->mode == 'packages_list' and isset($send->type)) {

                    $type = mysqli_real_escape_string($tcon, $send->type);

                    $package_query = '';
                    if (isset($send->package)) {
                        $package = mysqli_real_escape_string($tcon, $send->package);
                        $package_query = " AND  payment_packages.mainID = '$package'  ";
                    }



                    $list = $dbase->queryToWhile_2("SELECT package_main.name AS `main_title`,payment_packages.mainID,payment_packages.comment,CONCAT(user.first_name,' ',user.last_name) AS `fullname` ,payment_packages.id, payment_packages.title, payment_packages.type, payment_packages.com_from, payment_packages.com_to, payment_packages.commission, payment_packages.incentive, payment_packages.profit_margin, payment_packages.expense_margin, payment_packages.effective_date, payment_packages.created_by, payment_packages.created_date, payment_packages.status FROM `payment_packages` LEFT JOIN `user` ON payment_packages.created_by = user.userID LEFT JOIN `package_main` ON package_main.id=payment_packages.mainID WHERE payment_packages.type='$type' " . $package_query . "  ");

                    $main_list = $dbase->queryToWhile_2("SELECT package_main.comment,CONCAT(user.first_name,' ',user.last_name) AS `fullname` ,package_main.id, package_main.name, package_main.created_date, package_main.modified_date FROM `package_main` LEFT JOIN `user` ON package_main.created_by = user.userID   ");

                    $response = array(
                        'status' => 'success', 'list' => array_filter($list), 'main_list' => array_filter($main_list)
                    );
                }

                if ($send->mode == 'add-main' and isset($send->name)) {

                    $name = mysqli_real_escape_string($tcon, $send->name);
                    $dbase->execute("INSERT INTO `package_main` (`name`, `created_by`, `created_date`, `modified_date`, `modified_by`)VALUES('$name','$cUser','$full_date','$full_date','$cUser')");
                    $main_list = $dbase->queryToWhile_2("SELECT package_main.comment,CONCAT(user.first_name,' ',user.last_name) AS `fullname` ,package_main.id, package_main.name, package_main.created_date, package_main.modified_date FROM `package_main` LEFT JOIN `user` ON package_main.created_by = user.userID   ");
                    $response = array(
                        'status' => 'success',
                        'main_list' => array_filter($main_list)
                    );
                }

                if ($send->mode == 'edit-main' and isset($send->name) and isset($send->id)) {
                    if ($send->name != '' and $send->id != '') {
                        $name = mysqli_real_escape_string($tcon, $send->name);
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("UPDATE `package_main` SET `name`='$name', `modified_date`='$full_date', `modified_by`='$cUser' WHERE `id`='$id' ");
                        $response = array('status' => 'success');
                    }
                }

                if ($send->mode == 'delete-main' and isset($send->id)) {

                    $id = mysqli_real_escape_string($tcon, $send->id);

                    $check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `payment_packages` WHERE `mainID`='$id' ");
                    if ($check['count'] == 0) {
                        $dbase->execute("DELETE FROM `package_main` WHERE `id`='$id' ");
                        $response = array('status' => 'success');
                    } else {
                        $response = array('status' => 'fail', 'msg' => 'Payment Package is used in commission strectures, please change it first');
                    }
                }


                if ($send->mode == 'add-package' and isset($send->id)) {

                    $mainID = mysqli_real_escape_string($tcon, $send->mainID);
                    $id = mysqli_real_escape_string($tcon, $send->id);
                    $comment = mysqli_real_escape_string($tcon, $send->comment);
                    $effective_date = mysqli_real_escape_string($tcon, $send->effective_date);
                    $com_from = mysqli_real_escape_string($tcon, $send->com_from);
                    $com_to = mysqli_real_escape_string($tcon, $send->com_to);
                    $commission = mysqli_real_escape_string($tcon, $send->commission);
                    $incentive = mysqli_real_escape_string($tcon, $send->incentive);
                    $profit_margin = mysqli_real_escape_string($tcon, $send->profit_margin);
                    $expense_margin = mysqli_real_escape_string($tcon, $send->expense_margin);
                    $status = mysqli_real_escape_string($tcon, $send->status);
                    $title = mysqli_real_escape_string($tcon, $send->title);
                    $type = mysqli_real_escape_string($tcon, $send->type);

                    if ($id != '') {
                        $dbase->execute("UPDATE `payment_packages` SET `mainID`='$mainID',`title`='$title', `com_from`='$com_from',`com_to`='$com_to',`effective_date`='$effective_date',`commission`='$commission',`incentive`='$incentive',`profit_margin`='$profit_margin',`expense_margin`='$expense_margin',`status`='$status',`comment`='$comment',`type`='$type'  WHERE payment_packages.id='$id'  ");
                    } else {
                        $dbase->execute("INSERT INTO `payment_packages`(`mainID`, `title`, `type`, `com_to`, `com_from`, `commission`, `incentive`, `profit_margin`, `expense_margin`, `effective_date`, `comment`, `created_by`, `created_date`, `status`)VALUES('$mainID','$title','$type','$com_to','$com_from','$commission','$incentive','$profit_margin','$expense_margin','$effective_date','$comment','$cUser','$full_date','$status')");
                    }
                    $response = array(
                        'status' => 'success'
                    );
                }
            }
        }
    }
}


echo json_encode($response);
