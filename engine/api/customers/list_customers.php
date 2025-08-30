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
$sort_by = " customer.id";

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
        if (isset($data->sort)) {
            $sort = mysqli_real_escape_string($tcon, $data->sort);
        }
        if (isset($data->sort_by)) {
            $sort_by_ = mysqli_real_escape_string($tcon, $data->sort_by);
            if ($sort_by_ == 'name') {
                $sort_by = 'customer.name';
            }
            if ($sort_by_ == 'date') {
                $sort_by = 'customer.created_date';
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
                    $search_query = " AND ( customer.name LIKE '%" . $search . "%' OR customer.ref_number LIKE '%" . $search . "%' OR customer.phone_1 LIKE '%" . $search . "%' OR customer.phone_2 LIKE '%" . $search . "%' OR customer.address_1 LIKE '%" . $search . "%'  ) ";
                }
            }
            $type_query = '';
            if (isset($filter->type)) {
                $customer_type = mysqli_real_escape_string($tcon, $filter->type);
                if ($customer_type != '') {
                    $type_query = " AND customer.customer_type = '$customer_type' ";
                }
            }
            $completion_query = '';
            if (isset($filter->completion)) {
                $completion = mysqli_real_escape_string($tcon, $filter->completion);
                if ($completion != '') {
                    switch ($completion) {
                        case 'l30':
                            $completion_query = " AND customer.profile_completion < '30' ";
                            break;
                        case 'b3050':
                            $completion_query = " AND customer.profile_completion >= '30' AND  customer.profile_completion < '50' ";
                            break;
                        case 'b5075':
                            $completion_query = " AND customer.profile_completion >= '50' AND  customer.profile_completion < '75' ";
                            break;
                        case 'a75':
                            $completion_query = " AND customer.profile_completion >=75 ";
                            break;
                        default:
                            $completion_query = '';
                            break;
                    }
                }
            }
            $nationality_query = '';
            if (isset($filter->nationality)) {
                $nationality = mysqli_real_escape_string($tcon, $filter->nationality);
                if ($nationality != '') {
                    $nationality_query = " AND customer.nationality = '$nationality' ";
                }
            }
        }


        $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `customer` WHERE customer.id<>'' " . $search_query . " " . $type_query . " " . $completion_query . " " . $nationality_query . " ");
        $items = $dbase->queryToWhile_2("SELECT customer.premium,customer.designation,user.color,_industry.risk_score AS `industry_risk` ,
        _employment_type.risk_score AS `employment_risk` ,_employment_type.title AS `employment_title` ,_industry.title AS `industry_title`,user.first_name AS `created_by_fname` ,user.last_name AS `created_by_lname` ,customer.id, customer.ref_number, customer.name,customer.customer_type,customer.corporate_type,customer.gender,
        customer.date_of_birth,customer.nationality,customer.address_1,customer.address_2,customer.phone_1,customer.phone_2,customer.TRN,customer.email,customer.email_2,customer.employment_type,
        customer.industry,customer.created_date,customer.created_by,customer.modified_date,customer.modfied_by,customer.customer_status,customer.profile_completion FROM `customer` LEFT JOIN `_employment_type` ON _employment_type.id = customer.employment_type LEFT JOIN `_industry` ON _industry.id = customer.industry LEFT JOIN `user` ON user.userID = customer.created_by WHERE customer.id <>'' " . $search_query . " " . $type_query . " " . $completion_query . " " . $nationality_query . "  GROUP BY customer.id ORDER BY " . $sort_by . " " . $sort . "  LIMIT " . $from . " , " . $pagesize);

        $whole_array = [];
        $temp_array = [];
        foreach (array_filter($items) as $cus_key => $cus_val) {


            $temp_array = array(
                'premium' => $cus_val['premium'],
                'designation' => $cus_val['designation'],
                'gender' => $cus_val['gender'],
                'industry_risk' => $cus_val['industry_risk'],
                'employment_risk' => $cus_val['employment_risk'],
                'employment_title' => $cus_val['employment_title'],
                'industry_title' => $cus_val['industry_title'],
                'nationality' => $cus_val['nationality'],
                'id' => $cus_val['id'],
                'customer_type' => $cus_val['customer_type'],
                'ref_number' => $cus_val['ref_number'],
                'name' => $cus_val['name'],
                'phone_1' => $cus_val['phone_1'],
                'created_by_lname' => $cus_val['created_by_lname'],
                'created_by_fname' => $cus_val['created_by_fname'],
                'corporate_type' => $cus_val['corporate_type'],
                'date_of_birth' => $cus_val['date_of_birth'],
                'created_date' => $cus_val['created_date'],
                'modified_date' => $cus_val['modified_date'],
                'customer_status' => $cus_val['customer_status'],
                'profile_completion' => $cus_val['profile_completion'],
                'color' => $cus_val['color']

            );

            array_push($whole_array, $temp_array);
        }


        $column_pref = '';
        $expl_column = '';

        $column_pref = $dbase->queryto_fetch_api("SELECT `setting_value` FROM `setting_preference` WHERE `userID`='$cUser' AND `module`='customer' AND `setting_type`='column' ");
        if (isset($column_pref['setting_value']) and $column_pref['setting_value'] != '') {
            $expl_column = array_filter(explode(',', $column_pref['setting_value']));
        }


        $response = array('list' => array_filter($whole_array), 'CU' => $api_row, 'count' => $count['count'], 'status' => 'success', 'columns' => $expl_column);
    }
}
echo json_encode($response);
