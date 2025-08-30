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

$pagesize = 20;
$page = 1;
$from = 0;
$sort = " DESC ";
$whole_array = [];
$current_year = date('Y');
$fy = $current_year;
$fy_query = " AND YEAR(deal.deal_date) = '$fy' ";

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.company,user.type,user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $cCompany = $api_row['company'];

        $restric_query = '';
        // Agent logged In
        if ($cRank == '4') {
            $restric_query = "  ";
        }
    
    $branch_query='';
    if($cCompany=='indus-speciality'){
        $branch_query = " AND deal.branch = 'indus-speciality'  ";
        }else{
            $branch_query = " AND ( deal.branch = 'bdo'  OR deal.branch = 'dmcc' ) ";
        }

        if (isset($data->pagesize)) {
            $pagesize = mysqli_real_escape_string($tcon, $data->pagesize);
        }
        if (isset($data->sort)) {
            $sort = mysqli_real_escape_string($tcon, $data->sort);
        }

        if (isset($data->page)) {
            $page = mysqli_real_escape_string($tcon, $data->page);
            if ($page == '' or $page == 0) {
                $from = 0;
            } else {
                $from = ($page - 1) * $pagesize;
            }
        }



        $search_query = '';
        $party_query = '';
        $category_query = '';
        $added_by_query = '';
        $completion_query = '';
        $location_query = '';
        $dated_query = '';
        $commission_query = '';
        $type_query = '';
        $first_party_query = '';
        $second_party_query = '';
        $agent_query = '';
        // $branch_query = '';
        $commission_type_query = '';
        $unit_query = '';
        $project_query = '';
        $fp_risk_rating_query = '';
        $fp_aml_join = '';
        $sp_risk_rating_query = '';
        $sp_type_query = '';
        $sp_is_resident_query='';
        $sp_aml_join = '';
        $sp_nationality_query = '';
        $fp_nationality_query='';
        $sp_resident_query='';
        $sp_fund_source_query='';
        

        if (isset($data->filter)) {
            $filter = json_decode($data->filter);

            if (isset($filter->search)) {
                $keyw = mysqli_real_escape_string($tcon, $filter->search);
                if ($keyw != '') {
                    $search_query = " AND ( deal.ref_number = '$keyw' OR deal.location LIKE '%" . $keyw . "%' ) ";
                }
            }
    
            if (isset($filter->sp_nationality)) {
                $sp_nationality = mysqli_real_escape_string($tcon, $filter->sp_nationality);
                if ($sp_nationality != '') {
                    $sp_nationality_query = " AND sp_customer.nationality = '$sp_nationality' ";
                }
            }
            
            if (isset($filter->sp_resident)) {
                $sp_resident = mysqli_real_escape_string($tcon, $filter->sp_resident);
                if ($sp_resident != '') {
                    $sp_resident_query = " AND sp_customer.current_resident = '$sp_resident' ";
                }
            }
            
             if (isset($filter->fp_nationality)) {
                $fp_nationality = mysqli_real_escape_string($tcon, $filter->fp_nationality);
                if ($fp_nationality != '') {
                    $fp_nationality_query = " AND fp_customer.nationality = '$fp_nationality' ";
                }
            }
            
            if (isset($filter->unit)) {
                $unit = mysqli_real_escape_string($tcon, $filter->unit);
                if ($unit != '') {
                    $unit_query = " AND ( deal.unit_number = '$unit' OR deal.unit_number LIKE '%" . $unit . "%' ) ";
                }
            }

            if (isset($filter->location)) {
                $location = mysqli_real_escape_string($tcon, $filter->location);
                if ($location != '') {
                    $location_query = " AND ( deal.location = '$location' OR deal.location LIKE '%" . $location . "%' ) ";
                }
            }

            if (isset($filter->p)) {
                $party = mysqli_real_escape_string($tcon, $filter->p);
                if ($party != '') {
                    $party_query = " AND (  deal.first_party = '$party' OR deal.second_party = '$party' ) ";
                }
            }
            if (isset($filter->branch)) {
                $branch = mysqli_real_escape_string($tcon, $filter->branch);
                if ($branch != '') {
                    $branch_query = " AND   deal.branch = '$branch' ";
                }
            }
            if (isset($filter->project)) {
                $project = mysqli_real_escape_string($tcon, $filter->project);
                if ($project != '') {
                    $project_query = " AND ( deal.project = '$project' OR deal.project LIKE '%" . $project . "%' )  ";
                }
            }

            if (isset($filter->first_party)) {
                $first_party = mysqli_real_escape_string($tcon, $filter->first_party);
                if ($first_party != '') {
                    $first_party_query = " AND deal.first_party = '$first_party'  ";
                }
            }

            if (isset($filter->second_party)) {
                $second_party = mysqli_real_escape_string($tcon, $filter->second_party);
                if ($second_party != '') {
                    $second_party_query = " AND deal.second_party = '$second_party'  ";
                }
            }

            if (isset($filter->added_by)) {
                $added_by = mysqli_real_escape_string($tcon, $filter->added_by);
                if ($added_by != '') {
                    $added_by_query = " AND (  deal.created_by = '$added_by') ";
                }
            }
            $agent_join = '';
            if (isset($filter->agent)) {
                $agent = mysqli_real_escape_string($tcon, $filter->agent);
                if ($agent != '') {
                    $agent_join = "LEFT JOIN `deal_internal_share` ON deal.id = deal_internal_share.dealID  ";
                    $agent_query = " AND deal_internal_share.agentID = '$agent' ";
                }
            }

            if (isset($filter->type)) {
                $type = mysqli_real_escape_string($tcon, $filter->type);
                if ($type != '') {
                    $type_query = " AND (  deal.property_type = '$type') ";
                }
            }
            
            if (isset($filter->sp_type)) {
                $sp_type = mysqli_real_escape_string($tcon, $filter->sp_type);
                if ($sp_type != '') {
                    $sp_type_query = " AND (  sp_customer.customer_type = '$sp_type') ";
                }
            }

            if (isset($filter->commission_type)) {
                $commission_type = mysqli_real_escape_string($tcon, $filter->commission_type);
                if ($commission_type != '') {
                    $commission_type_query = " AND (  deal.commission_type = '$commission_type') ";
                }
            }

            if (isset($filter->start_date) and isset($filter->end_date)) {
                $start_date = mysqli_real_escape_string($tcon, $filter->start_date);
                $end_date = mysqli_real_escape_string($tcon, $filter->end_date);
                if ($start_date != '' and $end_date != '') {
                    $dated_query = " AND DATE(deal.deal_date) >= '" . $start_date . "' AND DATE(deal.deal_date)<= '" . $end_date . "' ";
                }
            }

            $ref_query = '';
            if (isset($filter->start_ref) and isset($filter->end_ref)) {
                $end_ref_ = mysqli_real_escape_string($tcon, $filter->end_ref);
                $start_ref_ = mysqli_real_escape_string($tcon, $filter->start_ref);

                $start_ref = explode('-', $start_ref_)[3];
                $end_ref = explode('-', $end_ref_)[3];

                if ($start_ref != '' and $end_ref != '') {
                    $ref_query = " AND CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(ref_number, '-', -1), '-', 1) AS UNSIGNED)
                    BETWEEN '$start_ref' AND '$end_ref' ";
                }
            }
            $price_query = '';
            if (isset($filter->start_price) and isset($filter->end_price)) {
                $end_price = mysqli_real_escape_string($tcon, $filter->end_price);
                $start_price = mysqli_real_escape_string($tcon, $filter->start_price);
                if ($start_price != '' and $end_price != '') {
                    $price_query = " AND (deal.purchase_price > " . $start_price . " AND deal.purchase_price < " . $end_price . " )";
                }
            }

            $commission_query = '';
            if (isset($filter->start_comm) and isset($filter->end_comm)) {
                $end_comm = mysqli_real_escape_string($tcon, $filter->end_comm);
                $start_comm = mysqli_real_escape_string($tcon, $filter->start_comm);
                if ($start_comm != '' and $end_comm != '') {
                    $commission_query = " AND (deal.commission_amount > " . $start_comm . " AND deal.commission_amount < " . $end_comm . " )";
                }
            }

            if (isset($filter->completion)) {
                $completion = mysqli_real_escape_string($tcon, $filter->completion);
                if ($completion != '') {
                    switch ($completion) {
                        case 'l30':
                            $completion_query = " AND deal.completion < '30' ";
                            break;
                        case 'b3050':
                            $completion_query = " AND deal.completion >= '30' AND  deal.completion < '50' ";
                            break;
                        case 'b5075':
                            $completion_query = " AND deal.completion >= '50' AND  deal.completion < '75' ";
                            break;
                        case 'a75':
                            $completion_query = " AND deal.completion >=75 ";
                            break;
                        default:
                            $completion_query = '';
                            break;
                    }
                }
            }

            if (isset($filter->fp_risk_rating)) {
                $fp_risk_rating = mysqli_real_escape_string($tcon, $filter->fp_risk_rating);
                if ($fp_risk_rating != '') {
                    if ($fp_risk_rating == 'no-data') {
                        $fp_risk_rating = '';
                    }
                    $fp_aml_join = " LEFT JOIN `aml_screening` aml1 ON aml1.refID = deal.first_party ";
                    $fp_risk_rating_query = " AND (  aml1.risk = '$fp_risk_rating') ";
                }
            }
            if (isset($filter->sp_risk_rating)) {
                $sp_risk_rating = mysqli_real_escape_string($tcon, $filter->sp_risk_rating);
                if ($sp_risk_rating != '') {
                    if ($sp_risk_rating == 'no-data') {
                        $sp_risk_rating = '';
                    }
                    $sp_aml_join = " LEFT JOIN `aml_screening` aml2 ON aml2.refID = deal.second_party ";
                    $sp_risk_rating_query = " AND (  aml2.risk = '$sp_risk_rating') ";
                }
            }

            if (isset($filter->category)) {
                $category = mysqli_real_escape_string($tcon, $filter->category);
                if ($category != '') {
                    $category_query = " AND (  deal.category = '$category') ";
                }
            }
             if (isset($filter->fy)) {
                $fy = mysqli_real_escape_string($tcon, $filter->fy);
                if ($fy != '') {
                    $fy_query = " AND YEAR(deal.deal_date) = '$fy' ";
                }
            }
            if (isset($filter->sp_is_resident)) {
                $sp_is_resident = mysqli_real_escape_string($tcon, $filter->sp_is_resident);
                if ($sp_is_resident != '') {
                    $sp_is_resident_query = " AND sp_customer.is_resident = '$sp_is_resident' ";
                }
            }
            if (isset($filter->sp_fund_source)) {
                $sp_fund_source = mysqli_real_escape_string($tcon, $filter->sp_fund_source);
                if ($sp_fund_source != '') {
                    $sp_fund_source_query = " AND sp_customer.fund_source = '$sp_fund_source' ";
                }
            }
        }
        
        
        //  if($cUser=='65c08952230b8'){
        //     $start_ref='1';
        //     $end_ref='86';
        //     $rest_mania=" AND CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(ref_number, '-', -1), '-', 1) AS UNSIGNED)
        //             BETWEEN '$start_ref' AND '$end_ref'   ";
        // }



        $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal`  LEFT JOIN `customer` AS fp_customer ON fp_customer.id = deal.first_party 
    LEFT JOIN `customer` AS sp_customer ON sp_customer.id = deal.second_party  " . $agent_join . " " . $fp_aml_join . " " . $sp_aml_join . " WHERE deal.deleted<>'1' " . $search_query . " ".$fy_query." " . $agent_query . " " . $party_query . " " . $category_query . " " . $added_by_query . " " . $completion_query . " " . $commission_type_query . " " . $location_query . " " . $type_query . "  " . $first_party_query . " " . $second_party_query . " " . $dated_query . " " . $branch_query . " " . $ref_query . " " . $price_query . " " . $unit_query . " " . $project_query . " " . $commission_query . " ".$sp_fund_source_query." ".$sp_is_resident_query." " . $fp_risk_rating_query . " ".$sp_nationality_query."
        ".$fp_nationality_query."".
         $sp_resident_query ."" . $sp_type_query . " " . $sp_risk_rating_query . "  ".$rest_mania." ");
        

        if ($count['count'] > 0) {
            $items = $dbase->queryToWhile_2("SELECT 
    deal.branch,
    deal.ref_number,
    user.gender,
    CONCAT(user.first_name, ' ', user.last_name) AS `created_by_name`,
    user.dp,
    deal.completion,
    deal.id,
    DATE(deal.deal_date) AS `deal_date`,
    deal.purchase_price,
    deal.commission_percentage,
    deal.commission_amount,
    deal.VAT_amount,
    deal.VAT_percentage,
    deal.final_VAT,
    deal.commission_type,
    deal.first_party,
    deal.second_party,
    deal.property_type AS `type`,
    deal.category,
    deal.unit_number,
    deal.property_usage,
    deal.location,
    deal.project AS `project_name`,
    deal.size_unit,
    deal.size,
    deal.building_name,
    deal.building_number,
    deal.plot_number,
    deal.bedroom,
    deal.created_by,
    deal.created_date,
    deal.modified_by,
    deal.modified_date,
    fp_customer.customer_type AS fp_type, 
    sp_customer.customer_type AS sp_type,
    sp_customer.is_resident AS sp_is_resident

FROM 
    `deal`  
    LEFT JOIN `user` ON user.userID = deal.created_by 
    LEFT JOIN `customer` AS fp_customer ON fp_customer.id = deal.first_party 
    LEFT JOIN `customer` AS sp_customer ON sp_customer.id = deal.second_party 
    " . $agent_join . " 
    " . $fp_aml_join . " 
    " . $sp_aml_join . " 

WHERE 
    deal.id <> '' 
    " . $fy_query . " 
    " . $search_query . " 
    " . $category_query . " 
    " . $sp_type_query . "
    ".$fp_nationality_query."
    ".$sp_nationality_query."
    ".$sp_resident_query."
    ".$sp_fund_source_query."
    ". $sp_is_resident_query ."
    " . $project_query . " 
    " . $location_query . " 
    " . $commission_query . " 
    " . $branch_query . " 
    " . $added_by_query . " 
    " . $first_party_query . " 
    " . $unit_query . " 
    " . $second_party_query . " 
    " . $agent_query . " 
    " . $dated_query . " 
    " . $ref_query . " 
    " . $commission_type_query . " 
    " . $price_query . "  
    " . $fp_risk_rating_query . " 
    " . $sp_risk_rating_query . " 
    " . $rest_mania . " 
    " . $type_query . " 
    " . $completion_query . " 
    " . $party_query . " 

GROUP BY 
    deal.id  

ORDER BY 
    CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(deal.ref_number, '-', -1), '-', 1) AS UNSIGNED) 
    " . $sort . "  

LIMIT 
    " . $from . " , " . $pagesize . ""
);

            $whole_array = [];
            foreach (array_filter($items) as $item_key => $item_val) {
                $first_party = $item_val['first_party'];
                $second_party = $item_val['second_party'];
                $first_party_query = $dbase->queryto_fetch_api("SELECT  `current_resident`,`nationality`,`name`,`phone_1`,`id`,`email`,`fund_source`,`customer_type` FROM `customer` WHERE `id`='$first_party' ");
                $second_party_query = $dbase->queryto_fetch_api("SELECT `current_resident`,`nationality`,`name`,`phone_1`,`id`,`email`,`fund_source`,`customer_type` FROM `customer` WHERE `id`='$second_party' ");
                $created_by_name = $item_val['created_by_name'];
                $dealID = $item_val['id'];
                
                $fp_joint_party=$dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `joint_party` WHERE `dealID`='$dealID' AND `type`='first_party' ");
                $sp_joint_party=$dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `joint_party` WHERE `dealID`='$dealID' AND `type`='second_party' ");

                $internal_share = $dbase->queryToWhile_2("SELECT CONCAT(user.first_name,' ',user.last_name) AS `name` FROM `deal_internal_share` LEFT JOIN `user` ON user.userID= deal_internal_share.agentID WHERE deal_internal_share.dealID='$dealID' ");

                $fp_doc = $dbase->queryto_fetch_api("SELECT  COUNT(*) AS `count` FROM `attachments` WHERE `refID`='$first_party' AND `doc_for`='customer' ");
                $sp_doc = $dbase->queryto_fetch_api("SELECT  COUNT(*) AS `count` FROM `attachments` WHERE `refID`='$second_party' AND `doc_for`='customer'  ");

                $first_party_passport = $dbase->queryto_fetch_api("SELECT  `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_name`, `file_format`, `screening`, `passport_type`, `doc_issued_date`, `doc_expiry_date`, `doc_issued_authority`, `doc_issued_country`, `issued_place`, `note`, `file_1`, `verified_by`, `verified_date`, `created_by`, `created_date`, `updated_user_type` FROM `attachments` WHERE `refID`='$first_party' AND `doc_for`='customer' AND `doc_type`='passport' ");
                $second_party_passport = $dbase->queryto_fetch_api("SELECT  `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_name`, `file_format`, `screening`, `passport_type`, `doc_issued_date`, `doc_expiry_date`, `doc_issued_authority`, `doc_issued_country`, `issued_place`, `note`, `file_1`, `verified_by`, `verified_date`, `created_by`, `created_date`, `updated_user_type` FROM `attachments` WHERE `refID`='$second_party' AND `doc_for`='customer' AND `doc_type`='passport' ");

                $first_party_id = $dbase->queryto_fetch_api("SELECT  `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_name`, `file_format`, `screening`, `passport_type`, `doc_issued_date`, `doc_expiry_date`, `doc_issued_authority`, `doc_issued_country`, `issued_place`, `note`, `file_1`, `verified_by`, `verified_date`, `created_by`, `created_date`, `updated_user_type` FROM `attachments` WHERE `refID`='$first_party' AND `doc_for`='customer' AND `doc_type`='emiratesid' ");
                $second_party_id = $dbase->queryto_fetch_api("SELECT  `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_name`, `file_format`, `screening`, `passport_type`, `doc_issued_date`, `doc_expiry_date`, `doc_issued_authority`, `doc_issued_country`, `issued_place`, `note`, `file_1`, `verified_by`, `verified_date`, `created_by`, `created_date`, `updated_user_type` FROM `attachments` WHERE `refID`='$second_party' AND `doc_for`='customer' AND `doc_type`='emiratesid' ");

                $first_party_visa = $dbase->queryto_fetch_api("SELECT  `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_name`, `file_format`, `screening`, `passport_type`, `doc_issued_date`, `doc_expiry_date`, `doc_issued_authority`, `doc_issued_country`, `issued_place`, `note`, `file_1`, `verified_by`, `verified_date`, `created_by`, `created_date`, `updated_user_type` FROM `attachments` WHERE `refID`='$first_party' AND `doc_for`='customer' AND `doc_type`='visa' ");
                $second_party_visa = $dbase->queryto_fetch_api("SELECT  `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_name`, `file_format`, `screening`, `passport_type`, `doc_issued_date`, `doc_expiry_date`, `doc_issued_authority`, `doc_issued_country`, `issued_place`, `note`, `file_1`, `verified_by`, `verified_date`, `created_by`, `created_date`, `updated_user_type` FROM `attachments` WHERE `refID`='$second_party' AND `doc_for`='customer' AND `doc_type`='visa' ");

                $fp_aml = $dbase->queryto_fetch_api("SELECT  `completion`,`score`,`risk` FROM `aml_screening` WHERE `refID`='$first_party' AND `type`='customer' ");
                $sp_aml = $dbase->queryto_fetch_api("SELECT  `completion`,`score`,`risk` FROM `aml_screening` WHERE `refID`='$second_party' AND `type`='customer' ");


                $second_party_screening = $dbase->queryto_fetch_api("SELECT  `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_name`, `file_format`, `screening`, `passport_type`, `doc_issued_date`, `doc_expiry_date`, `doc_issued_authority`, `doc_issued_country`, `issued_place`, `note`, `file_1`, `verified_by`, `verified_date`, `created_by`, `created_date`, `updated_user_type` FROM `attachments` WHERE `refID`='$second_party' AND `doc_type`='screening_report' ");

                $first_party_screening = $dbase->queryto_fetch_api("SELECT  `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_name`, `file_format`, `screening`, `passport_type`, `doc_issued_date`, `doc_expiry_date`, `doc_issued_authority`, `doc_issued_country`, `issued_place`, `note`, `file_1`, `verified_by`, `verified_date`, `created_by`, `created_date`, `updated_user_type` FROM `attachments` WHERE `refID`='$first_party' AND `doc_type`='screening_report' ");

                $second_party_payment_proof = $dbase->queryto_fetch_api("SELECT `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_name`, `file_format`, `screening`, `passport_type`, `doc_issued_date`, `doc_expiry_date`, `doc_issued_authority`, `doc_issued_country`, `issued_place`, `note`, `file_1`, `verified_by`, `verified_date`, `created_by`, `created_date`, `updated_user_type` FROM `attachments` WHERE `refID`='$second_party' AND `doc_type`='proof_of_payment' ");
                $first_party_payment_proof = $dbase->queryto_fetch_api("SELECT  `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_name`, `file_format`, `screening`, `passport_type`, `doc_issued_date`, `doc_expiry_date`, `doc_issued_authority`, `doc_issued_country`, `issued_place`, `note`, `file_1`, `verified_by`, `verified_date`, `created_by`, `created_date`, `updated_user_type` FROM `attachments` WHERE `refID`='$first_party' AND `doc_type`='proof_of_payment' ");

                $second_party_kyc = $dbase->queryto_fetch_api("SELECT `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_name`, `file_format`, `screening`, `passport_type`, `doc_issued_date`, `doc_expiry_date`, `doc_issued_authority`, `doc_issued_country`, `issued_place`, `note`, `file_1`, `verified_by`, `verified_date`, `created_by`, `created_date`, `updated_user_type` FROM `attachments` WHERE `refID`='$second_party' AND `doc_type`='kyc' ");
                $first_party_kyc = $dbase->queryto_fetch_api("SELECT  `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_name`, `file_format`, `screening`, `passport_type`, `doc_issued_date`, `doc_expiry_date`, `doc_issued_authority`, `doc_issued_country`, `issued_place`, `note`, `file_1`, `verified_by`, `verified_date`, `created_by`, `created_date`, `updated_user_type` FROM `attachments` WHERE `refID`='$first_party' AND `doc_type`='kyc' ");

$second_party_risk_tool = $dbase->queryto_fetch_api("SELECT  `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_name`, `file_format`, `screening`, `passport_type`, `doc_issued_date`, `doc_expiry_date`, `doc_issued_authority`, `doc_issued_country`, `issued_place`, `note`, `file_1`, `verified_by`, `verified_date`, `created_by`, `created_date`, `updated_user_type` FROM `attachments` WHERE `refID`='$second_party' AND `doc_type`='risk-assessment' ");
$first_party_risk_tool = $dbase->queryto_fetch_api("SELECT  `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_name`, `file_format`, `screening`, `passport_type`, `doc_issued_date`, `doc_expiry_date`, `doc_issued_authority`, `doc_issued_country`, `issued_place`, `note`, `file_1`, `verified_by`, `verified_date`, `created_by`, `created_date`, `updated_user_type` FROM `attachments` WHERE `refID`='$first_party' AND `doc_type`='risk-assessment' ");



                $first_party_array = array('aml' => $fp_aml, 'current_resident' => $first_party_query['current_resident'], 'name' => $first_party_query['name'], 'phone' => $first_party_query['phone_1'], 'email' => $first_party_query['email'], 'id' => $first_party_query['id'], 'passport' => $first_party_passport, 'national_id' => $first_party_id, 'visa' => $first_party_visa, 'nationality' => $first_party_query['nationality'], 'fund_source' => $first_party_query['fund_source'], 'screening_report' => $first_party_screening, 'risk_tool'=>$first_party_risk_tool, 'kyc' => $first_party_kyc, 'doc_count' => $fp_doc['count'],'type' => $first_party_query['customer_type']);

                $second_party_array = array('aml' => $sp_aml, 'current_resident' => $second_party_query['current_resident'], 'name' => $second_party_query['name'], 'phone' => $second_party_query['phone_1'], 'email' => $second_party_query['email'], 'id' => $second_party_query['id'], 'national_id' => $second_party_id, 'visa' => $second_party_visa, 'passport' => $second_party_passport, 'nationality' => $second_party_query['nationality'], 'fund_source' => $second_party_query['fund_source'], 'screening_report' => $second_party_screening, 'risk_tool'=>$second_party_risk_tool, 'kyc' => $second_party_kyc, 'doc_count' => $sp_doc['count'],'type' => $second_party_query['customer_type'],'sp_is_resident' => $item_val['sp_is_resident']);

                $deal_payment_proof = $dbase->queryto_fetch_api("SELECT  `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_name`, `file_format`, `screening`, `passport_type`, `doc_issued_date`, `doc_expiry_date`, `doc_issued_authority`, `doc_issued_country`, `issued_place`, `note`, `file_1`, `verified_by`, `verified_date`, `created_by`, `created_date`, `updated_user_type` FROM `attachments` WHERE `refID`='$dealID' AND `doc_type`='proof_of_payment' ");


                $temp_array = array(
                    'jfp'=>$fp_joint_party['count'],'jsp'=>$sp_joint_party['count'],
                    'deal_payment_proof' => $deal_payment_proof,
                    'first_party' => $first_party_array, 'second_party' => $second_party_array,
                    'internal_sharing' => array_filter($internal_share), 'commission_amount' => $item_val['commission_amount'], 'branch' => $item_val['branch'], 'unit_number' => $item_val['unit_number'], 'ref_number' => $item_val['ref_number'], 'gender' => $item_val['gender'], 'created_by_name' => $created_by_name, 'completion' => $item_val['completion'], 'deal_date' => $item_val['deal_date'], 'size' => $item_val['size'], 'size_unit' => $item_val['size_unit'], 'location' => $item_val['location'], 'project_name' => $item_val['project_name'], 'dp' => $item_val['dp'], 'id' => $item_val['id'], 'type' => $item_val['type'], 'created_date' => $item_val['created_date'], 'modified_date' => $item_val['modified_date'], 'commission_type' => $item_val['commission_type'], 'purchase_price' => $item_val['purchase_price'], 'category' => $item_val['category'], 'commission_amount' => $item_val['commission_amount'], 'commission_percentage' => $item_val['commission_percentage']

                );

                if ($temp_array != null) {
                    array_push($whole_array, $temp_array);
                }
            }
        }
        $column_pref = '';
        $expl_column = '';

        $column_pref = $dbase->queryto_fetch_api("SELECT `setting_value` FROM `setting_preference` WHERE `userID`='$cUser' AND `module`='aml_summary' AND `setting_type`='column' ");
        if (isset($column_pref['setting_value']) and $column_pref['setting_value'] != '') {
            $expl_column = array_filter(explode(',', $column_pref['setting_value']));
        }


        $response = array('list' => array_filter($whole_array), 'count' => $count['count'], 'CU' => $api_row, 'status' => 'success', 'columns' => $expl_column);
    }
}
echo json_encode($response);
