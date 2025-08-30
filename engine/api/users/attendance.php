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
$sort = " DESC ";
$sort_by = " att.id";

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];


        if (isset($data->pagesize)) {
            $pagesize = mysqli_real_escape_string($tcon, $data->pagesize);
        }
        if (isset($data->sort)) {
            $sort = mysqli_real_escape_string($tcon, $data->sort);
        }
        if (isset($data->sort_by)) {
            $sort_by_ = mysqli_real_escape_string($tcon, $data->sort_by);
            if ($sort_by_ == 'name') {
                $sort_by = 'att.id';
            }
            if ($sort_by_ == 'date') {
                $sort_by = 'att.id';
            }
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
                    $search_query = " AND ( att.employee_id LIKE '%" . $search . "%' OR user.first_name LIKE '%" . $search . "%' OR user.last_name LIKE '%" . $search . "%' ) ";
                }
            }
            
        }
        $end_query="  ";

        $count = $dbase->queryto_fetch_api("SELECT 
    COUNT(*) AS count
FROM (
    SELECT 
        att.employee_id
    FROM `att`
    LEFT JOIN `user` ON user.biometric_id = att.employee_id
    WHERE att.id<>'' " . $search_query . " " . $type_query . "
    GROUP BY att.employee_id, DATE(att.dated), user.branch, user.first_name, user.last_name
) AS count_query;
");
        
        $items = $dbase->queryToWhile_2("SELECT 
        att.employee_id,
        user.branch,user.job,user.dp,
        DATE(att.dated) AS `dated`,
        MIN(att.check_in) AS `first_punch`,
        MAX(att.check_in) AS `last_punch`,
        CONCAT(user.first_name, ' ', user.last_name) AS `fullname`
    FROM `att`
    LEFT JOIN `user` ON user.biometric_id = att.employee_id
    WHERE att.id<>'' " . $search_query . "  
    GROUP BY att.employee_id, DATE(att.dated), user.branch, user.first_name, user.last_name
    ORDER BY $sort_by $sort
    LIMIT $from, $pagesize");


        //  $whole_array = [];
        //   foreach (array_filter($items) as $agk => $ag_val) {
        //     $temp_array = [];        
                
        //          $temp_array = array(
        //             'job' => $ag_val['job'],
        //             'dp' => $ag_val['dp'],
        //             'employee_id' => $ag_val['employee_id'],
        //             'branch' => $ag_val['branch'],'dated' => $ag_val['dated'],'check_in' => $ag_val['check_in'],'fullname' => $ag_val['fullname'],'first_punch'=>$ag_val['first_punch'],'last_punch'=>$ag_val['last_punch']
        //             );
                    
        //             array_push($whole_array, $temp_array);
                
        //   }
      


        $response = array('list' => array_filter($items), 'count' => $count['count'], 'status' => 'success');
    }
}
echo json_encode($response);
