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

$pagesize = 50;
$page = 1;
$from = 0;
$sort = " ASC ";

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.userID,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];


        if (isset($data->pagesize)) {
            $pagesize = mysqli_real_escape_string($tcon, $data->pagesize);
        }

        if (isset($data->page)) {
            $page = mysqli_real_escape_string($tcon, $data->page);
            if ($page == '' or $page == 0) {
                $from = 0;
            } else {
                $from = ($page - 1) * $pagesize;
            }
        }


        if (isset($data->filter)) {
            $filter = json_decode($data->filter);

            $search_query = '';
            if (isset($filter->search)) {
                $search = mysqli_real_escape_string($tcon, $filter->search);
                if ($search != '') {
                    $search_query = " AND ( user.last_name LIKE '%" . $search . "%' OR user.first_name LIKE '%" . $search . "%' OR user.phone LIKE '%" . $search . "%' OR user.email LIKE '%" . $search . "%' OR user.job LIKE '%" . $search . "%'  ) ";
                }
            }
            $type_query = '';
            if (isset($filter->type)) {
                $typeq = mysqli_real_escape_string($tcon, $filter->type);
                $type_query = " AND user.type = '$typeq' ";
            }

            $status_query = '';
            if (isset($filter->status)) {
                $status = mysqli_real_escape_string($tcon, $filter->status);
                if ($status == 'ACT') {
                    $status_query = " AND user.status <> 'DEA' ";
                }
                if ($status == 'DEA') {
                    $status_query = " AND user.status = 'DEA' ";
                }
            }

            $branch_query = '';
            if (isset($filter->branch)) {
                $branch = mysqli_real_escape_string($tcon, $filter->branch);
                $branch_query = " AND user.branch = '$branch' ";
            }
            
            if (isset($filter->start_date) and isset($filter->end_date)) {
                $start_date = mysqli_real_escape_string($tcon, $filter->start_date);
                $end_date = mysqli_real_escape_string($tcon, $filter->end_date);
                if ($start_date != '' and $end_date != '') {
                    $fy_query='';
                    $dated_query = " AND DATE(user.join_date) >= '" . $start_date . "' AND DATE(user.join_date)<= '" . $end_date . "' ";
                }
            }
                
            $rpm_query = '';
            if (isset($filter->rpm)) {

                $rpm_combined = '';
                if (is_array($filter->rpm)) {
                    $rpm_len = sizeof($filter->rpm);
                    if ($rpm_len > 0) {
                        for ($si = 0; $si < $rpm_len; $si++) {
                            $rpm_combined .= "'" . $filter->rpm[$si] . "',";
                        }
                        $rpm_combined = rtrim($rpm_combined, ',');
                        $rpm_query = " AND user.reporting_manager IN ($rpm_combined)  ";
                    }
                } else {
                    $rpm_combined = $filter->rpm;
                    $rpm_query = " AND user.reporting_manager = '$rpm_combined'  ";
                }
            }
            
        }


        $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `user` WHERE user.id<>'' " . $search_query . " ".$dated_query." " . $branch_query . " " . $type_query . " " . $status_query . " ".$rpm_query." ");
        $items = $dbase->queryToWhile_2("SELECT DATE(user.join_date) AS `joining_date`,user.reporting_manager,user.emp_id,user.profile_completion,user.join_date ,user.type,user.branch,user.dp, user.color,user.phone, CONCAT(user.first_name,' ',user.last_name) AS `fullname` ,user.job ,user.id, user.userID, user.rank,user.biometric_id,user.gender,user.country,user.email,user.created_date,user.created_by,user.modified_date,user.modified_by,user.status FROM `user` LEFT JOIN `user_login` ON user.userID = user_login.userID WHERE user.id <>'' " . $search_query . " ".$dated_query." " . $branch_query . " " . $status_query . " " . $type_query . " ".$rpm_query."  GROUP BY user.id ORDER BY user.first_name " . $sort . "  LIMIT " . $from . " , " . $pagesize);

        $whole_array = [];
        foreach (array_filter($items) as $user_key => $user_val) {
            
            $rpmID = $user_val['reporting_manager'];
                $rpm_q = $dbase->queryto_fetch_api("SELECT user.dp,CONCAT(`first_name`, ' ',`last_name`) AS `full_name` FROM `user` WHERE userID ='$rpmID' ");
                $rpm_name = '';$rpm_dp='';
                if (isset($rpm_q['full_name'])) {
                    $rpm_name = $rpm_q['full_name'];
                    $rpm_dp = $rpm_q['dp'];
                }

            $temp_array = array(
                'rpm_dp'=>$rpm_dp,
                'rpm_name'=>$rpm_name,
                'reporting_manager' => $user_val['reporting_manager'],
                'profile_completion' => $user_val['profile_completion'],
                'type' => $user_val['type'],
                'gender' => $user_val['gender'],
                'emp_id' => $user_val['emp_id'],
                'country' => $user_val['country'],
                'id' => $user_val['id'],
                'rank' => $user_val['rank'],
                'job' => $user_val['job'],
                'join_date' => $user_val['join_date'],
                'userID' => $user_val['userID'],
                'fullname' => $user_val['fullname'],
                'phone' => $user_val['phone'],
                'created_date' => $user_val['created_date'],
                'modified_date' => $user_val['modified_date'],
                'status' => $user_val['status'],
                'email' => $user_val['email'],
                'color' => $user_val['color'],
                'branch' => $user_val['branch'],
                'dp' => $user_val['dp'],
                'biometric_id' => $user_val['biometric_id']

            );

            array_push($whole_array, $temp_array);
        }


        $column_pref = '';
        $expl_column = '';

        $column_pref = $dbase->queryto_fetch_api("SELECT `setting_value` FROM `setting_preference` WHERE `userID`='$cUser' AND `module`='internal_user' AND `setting_type`='column' ");
        if (isset($column_pref['setting_value']) and $column_pref['setting_value'] != '') {
            $expl_column = array_filter(explode(',', $column_pref['setting_value']));
        }


        $response = array('list' => array_filter($whole_array), 'count' => $count['count'], 'status' => 'success', 'columns' => $expl_column, 'CU' => $api_row);
    }
}
echo json_encode($response);
