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
        $keyw_query = '';
        if (isset($data->send)) {
            $send = json_decode($data->send);


            if (isset($send->mode)) {
                if ($send->mode == 'get_version_data') {

                    $search_query = "";
                    if (isset($send->filter)) {

                        $filter = $send->filter;
                        if (isset($filter->search)) {
                            $search = mysqli_real_escape_string($tcon, $filter->search);
                            $search_query = " AND ( bug_report.title LIKE '%" . $search . "%' OR bug_report.comment LIKE '%" . $search . "%' )";
                        }
                    }

                    $hub = $search_query;

                    $items = $dbase->queryToWhile_2("SELECT user.gender,user.dp,user.last_name AS `l_name`,user.first_name AS `f_name`,bug_report.id, bug_report.title, bug_report.type, bug_report.priority, bug_report.comment, bug_report.module, bug_report.created_date, bug_report.created_by, bug_report.status, bug_report.modified_date, bug_report.modified_by FROM `bug_report` LEFT JOIN `user` ON user.userID = bug_report.created_by WHERE bug_report.id <>'' $hub ORDER BY bug_report.id DESC  ");



                    $response = array('data' => array_filter($items), 'status' => 'success');
                }
            }
        }
    }
}


echo json_encode($response);
