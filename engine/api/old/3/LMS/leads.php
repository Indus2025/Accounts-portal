<?php
include "db/mBase.php";
$mbase = new mBase();
$mcon = $mbase->con;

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
$sort_by = " DATE(lead.added) DESC , TIME(lead.added) , lead.id  ";

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];



        if (isset($data->pagesize)) {
            $pagesize = mysqli_real_escape_string($tcon, $data->pagesize);
        }
        if (isset($data->sort)) {
            $sort = mysqli_real_escape_string($tcon, $data->sort);
        }
        if (isset($data->sort_by)) {
            $sort_by_ = mysqli_real_escape_string($tcon, $data->sort_by);
            if ($sort_by_ == 'name') {
                $sort_by = 'lead.name';
            }
            if ($sort_by_ == 'date') {
                $sort_by = 'lead.added';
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
                $search = mysqli_real_escape_string($mcon, $filter->search);
                if ($search != '') {
                    $search_query = " AND ( lead.name LIKE '%" . $search . "%' OR lead.id LIKE '%" . $search . "%' OR lead.phone LIKE '%" . $search . "%' OR lead.email LIKE '%" . $search . "%' OR lead.comment LIKE '%" . $search . "%'  ) ";
                }
            }
            $category_query = '';
            if (isset($filter->category)) {
                $category = mysqli_real_escape_string($mcon, $filter->category);
                if ($category != '') {
                    $category_query = " AND lead.rent_sale = '$category' ";
                }
            }
            $nationality_query = '';
            if (isset($filter->nationality)) {
                $nationality = mysqli_real_escape_string($mcon, $filter->nationality);
                if ($nationality != '') {
                    $nationality_query = " AND lead.country = '$nationality' ";
                }
            }
        }

        $selec_data = "lead.id";



        $count = $mbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `lead` WHERE lead.id<>'' " . $search_query . " " . $category_query . " " . $nationality_query . " ");
        $items = $mbase->queryToWhile_2("SELECT $selec_data FROM `lead` WHERE lead.id <>'' " . $search_query . " " . $category_query . "  " . $nationality_query . "  GROUP BY lead.id ORDER BY " . $sort_by . " " . $sort . "  LIMIT " . $from . " , " . $pagesize);

        $whole_array = [];
        foreach (array_filter($items) as $cus_key => $new_row) {
            $id = $new_row['id'];
            $cus_val = $mbase->queryto_fetch_api("SELECT user.dp,user.gender,_status_list.color_code AS `statusColor`,_status_list.title AS `statusTitle` , DATE(lead.added) AS `added_date` ,lead.exclusive,lead.project,DATE(lead.last_updated_date) AS `last_updated_date` ,user.branch,lead.phone,area.title AS `comName`,lead.country AS `country`,lead.quality,DATE(lead.assign_date) AS `assign_date` ,lead.campaign_specific,lead.id AS `leadID`,lead.verify,lead.rent_sale,campaign.title AS `campaign`,_response_list.code AS `response_code`,_response_list.title AS `response`,user.name AS `agent`,lead.name,lead.email,lead.added AS `dated`,lead.status,_source.name AS `srcName`,_source.img FROM `lead` LEFT JOIN `_status_list` ON _status_list.code=lead.status LEFT JOIN _response_list ON lead.response_code=_response_list.code LEFT JOIN `_source` ON lead.source=_source.short LEFT JOIN `user` ON lead.agent=user.userID  LEFT JOIN `area` ON area.id = lead.com LEFT JOIN `campaign` ON campaign.campaignID=lead.campaign WHERE lead.id='$id' ");

            $temp_array = array(
                'name' => $cus_val['name'],
                'phone' => $cus_val['phone'],
                'email' => $cus_val['email'],
                'community' => $cus_val['comName'],
                'id' => $cus_val['leadID'],
                'country' => $cus_val['country'],
                'status_color' => $cus_val['statusColor'],
                'status' => $cus_val['status'],
                'status_name' => $cus_val['statusTitle'],
                'source_name' => $cus_val['srcName'],
                'img' => $cus_val['img'],
                'last_updated_date' => $cus_val['last_updated_date'],
                'quality' => $cus_val['quality'],
                'verify' => $cus_val['verify'],
                'added_dated' => $cus_val['dated'],
                'agent' => $cus_val['agent'],
                'response_code' => $cus_val['response_code'],
                'response' => $cus_val['response'],
                'assign_date' => $cus_val['assign_date'],
                'campaign' => $cus_val['campaign'],
                'rent_sale' => $cus_val['rent_sale'],
                'agentgender' => $cus_val['gender'],
                'agentdp' => isset($cus_val['dp']) ? $cus_val['dp'] : null

            );

            array_push($whole_array, $temp_array);
        }


        $column_pref = '';
        $expl_column = '';

        $column_pref = $dbase->queryto_fetch_api("SELECT `setting_value` FROM `setting_preference` WHERE `userID`='$cUser' AND `module`='lead' AND `setting_type`='column' ");
        if (isset($column_pref['setting_value']) and $column_pref['setting_value'] != '') {
            $expl_column = array_filter(explode(',', $column_pref['setting_value']));
        }


        $response = array('list' => array_filter($whole_array), 'count' => $count['count'], 'status' => 'success', 'columns' => $expl_column);
    }
}
echo json_encode($response);
