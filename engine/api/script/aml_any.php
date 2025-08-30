<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
// header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
// header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$current_date = date("Y-m-d");

$items = $dbase->queryToWhile_2("SELECT aml_screening.score,aml_screening.risk,customer.id,customer.name,customer.nationality FROM `customer` LEFT JOIN `aml_screening` ON aml_screening.refID = customer.id WHERE customer.nationality='IR' OR customer.nationality='MM' OR customer.nationality='SO' OR customer.nationality='KP' ");


foreach(array_filter($items) as $cus_key => $cus_vasl ){

 $userID=$cus_vasl['id']; echo "---";
 $nationality=$cus_vasl['nationality']; echo "---";
 $risk=$cus_vasl['risk']; echo "---";
 $score=$cus_vasl['score']; echo "---";
 $name = $cus_vasl['name'];


echo $query="UPDATE `aml_screening` SET `risk`='high' ,`score`='100' WHERE `refID`='$userID' ";
$dbase->execute($query);

echo "<br>";

    
}



exit;
$pagesize = 20;
$page = 1;
$from = 0;
$sort = " DESC ";
$whole_array = [];
$current_year = date('Y');
$fy = $current_year;
$whole_array = [];
$current_year = date('Y');
$fy = $current_year;
$fy_query = " AND YEAR(deal.deal_date) = '$fy' ";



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
        $branch_query = '';
        $commission_type_query = '';
        $unit_query = '';
        $project_query = '';
        $fp_risk_rating_query = '';
        $fp_aml_join = '';
        $sp_risk_rating_query = '';
        $sp_type_query = '';
        $sp_is_resident_query='';
        $sp_aml_join = '';
        $agent_join = "LEFT JOIN `deal_internal_share` ON deal.id = deal_internal_share.dealID  ";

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
    deal.deal_date,
    fp_customer.customer_type AS fp_type, 
    sp_customer.customer_type AS sp_type,
    sp_customer.is_resident AS sp_is_resident

FROM 
    `deal`  
    LEFT JOIN `user` ON user.userID = deal.created_by 
    LEFT JOIN `customer` AS fp_customer ON fp_customer.id = deal.first_party 
    LEFT JOIN `customer` AS sp_customer ON sp_customer.id = deal.second_party 
  

WHERE 
    deal.id <> '' 

GROUP BY 
    deal.id  

ORDER BY 
    CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(deal.ref_number, '-', -1), '-', 1) AS UNSIGNED) 
    " . $sort . "  
"
);

            $whole_arrayb = [];
            foreach (array_filter($items) as $item_key => $item_val) {
                $first_party = $item_val['first_party'];
                $second_party = $item_val['second_party'];
                $first_party_query = $dbase->queryto_fetch_api("SELECT  `current_resident`,`nationality`,`name`,`phone_1`,`id`,`email`,`fund_source`,`customer_type` FROM `customer` WHERE `id`='$first_party' ");
                $second_party_query = $dbase->queryto_fetch_api("SELECT `current_resident`,`nationality`,`name`,`phone_1`,`id`,`email`,`fund_source`,`customer_type` FROM `customer` WHERE `id`='$second_party' ");
                $dealID = $item_val['id'];
                
                
                $internal_share = $dbase->queryToWhile_2("SELECT CONCAT(user.first_name,' ',user.last_name) AS `name` FROM `deal_internal_share` LEFT JOIN `user` ON user.userID= deal_internal_share.agentID WHERE deal_internal_share.dealID='$dealID' ");

                $fp_doc = $dbase->queryto_fetch_api("SELECT  COUNT(*) AS `count` FROM `attachments` WHERE `refID`='$first_party' AND `doc_for`='customer' ");
                $sp_doc = $dbase->queryto_fetch_api("SELECT  COUNT(*) AS `count` FROM `attachments` WHERE `refID`='$second_party' AND `doc_for`='customer'  ");

                $first_party_passport = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1` FROM `attachments` WHERE `refID`='$first_party' AND `doc_for`='customer' AND `doc_type`='passport' ");
                $second_party_passport = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1` FROM `attachments` WHERE `refID`='$second_party' AND `doc_for`='customer' AND `doc_type`='passport' ");

                $first_party_id = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1` FROM `attachments` WHERE `refID`='$first_party' AND `doc_for`='customer' AND `doc_type`='emiratesid' ");
                $second_party_id = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1` FROM `attachments` WHERE `refID`='$second_party' AND `doc_for`='customer' AND `doc_type`='emiratesid' ");

                $first_party_visa = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1` FROM `attachments` WHERE `refID`='$first_party' AND `doc_for`='customer' AND `doc_type`='visa' ");
                $second_party_visa = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1` FROM `attachments` WHERE `refID`='$second_party' AND `doc_for`='customer' AND `doc_type`='visa' ");

                $fp_aml = $dbase->queryto_fetch_api("SELECT  `completion`,`score`,`risk` FROM `aml_screening` WHERE `refID`='$first_party' AND `type`='customer' ");
                $sp_aml = $dbase->queryto_fetch_api("SELECT  `completion`,`score`,`risk` FROM `aml_screening` WHERE `refID`='$second_party' AND `type`='customer' ");


                $second_party_screening = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1` FROM `attachments` WHERE `refID`='$second_party' AND `doc_type`='screening_report' ");

                $first_party_screening = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1` FROM `attachments` WHERE `refID`='$second_party' AND `doc_type`='screening_report' ");

                $second_party_payment_proof = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1` FROM `attachments` WHERE `refID`='$second_party' AND `doc_type`='proof_of_payment' ");
                $first_party_payment_proof = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1` FROM `attachments` WHERE `refID`='$first_party' AND `doc_type`='proof_of_payment' ");

                $second_party_kyc = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1` FROM `attachments` WHERE `refID`='$second_party' AND `doc_type`='kyc' ");
                $first_party_kyc = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1` FROM `attachments` WHERE `refID`='$first_party' AND `doc_type`='kyc' ");


                $first_party_array = array('aml' => $fp_aml, 'current_resident' => $first_party_query['current_resident'], 'name' => $first_party_query['name'], 'phone' => $first_party_query['phone_1'], 'email' => $first_party_query['email'], 'id' => $first_party_query['id'], 'passport' => $first_party_passport, 'national_id' => $first_party_id, 'visa' => $first_party_visa, 'nationality' => $first_party_query['nationality'], 'fund_source' => $first_party_query['fund_source'], 'screening_report' => $first_party_screening, 'kyc' => $first_party_kyc, 'doc_count' => $fp_doc['count'],'type' => $first_party_query['customer_type']);

                $second_party_array = array('aml' => $sp_aml, 'current_resident' => $second_party_query['current_resident'], 'name' => $second_party_query['name'], 'phone' => $second_party_query['phone_1'], 'email' => $second_party_query['email'], 'id' => $second_party_query['id'], 'national_id' => $second_party_id, 'visa' => $second_party_visa, 'passport' => $second_party_passport, 'nationality' => $second_party_query['nationality'], 'fund_source' => $second_party_query['fund_source'], 'screening_report' => $second_party_screening, 'kyc' => $second_party_kyc, 'doc_count' => $sp_doc['count'],'type' => $second_party_query['customer_type'],'sp_is_resident' => $item_val['sp_is_resident']);

                $deal_payment_proof = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1` FROM `attachments` WHERE `refID`='$dealID' AND `doc_type`='proof_of_payment' ");

                 $agent_temp='';$agent_1='';$i=0;
                foreach(array_filter($internal_share) as $intsh_k => $intsh_v ){
                    $i=$i+1;
                    if($i==1){
                    $agent_1=$intsh_v['name'];
                    }
                    if($i==2){
                    $agent_2=$intsh_v['name'];
                    }
                    if($i==3){
                    $agent_3=$intsh_v['name'];
                    }
                    if($i==4){
                    $agent_4=$intsh_v['name'];
                    }
                    $agent_temp .= $intsh_v['name'].'='.$intsh_v['agent_amount'];
                }
                
                $is_passport='N/A';
                if(isset($second_party_array['passport'])){
                $is_passport = 'YES';
                }
                $is_visa='N/A';
                if(isset($second_party_array['visa'])){
                $is_visa = 'YES';
                }
                $if_ppf= $deal_payment_proof['id'];
                
                $is_kyc='N/A';
                if(isset($second_party_array['kyc'])){
                if($second_party_array['kyc']['id']){
                $is_kyc = 'YES';
                }
                }
                
                $is_screen='N/A';
                if(isset($second_party_array['screening_report'])){
                if($second_party_array['screening_report']['id']){
                $is_screen = 'YES';
                }
                }
                
                 $is_eid='N/A';
                if(isset($second_party_array['national_id'])){
                if($second_party_id['id']){
                $is_eid = 'YES';
                }
                }
                
              
              
                $temp_array = array(
                    '# Ref Number'=>$item_val['ref_number'],
                    '1st Party'=>$first_party_query['name'],
                    '2nd Party'=>$second_party_query['name'],
                    'Purchase Price'=>$item_val['purchase_price'],
                    'Commission'=>$item_val['commission_amount'],
                    'Deal date'=>$item_val['deal_date'],
                    'Agent 1'=>$agent_1,
                    'Agent 2'=>$agent_2,
                    'Agent 3'=>$agent_3,
                    'Agent 4'=>$agent_4,
                    'kyc'=>$is_kyc,
                    'Second party screening report'=>$is_screen,
                    'Second party fund source'=>$second_party_array['fund_source'],
                    'Second party passport'=>$is_passport,
                    'Second party visa'=>$is_visa,
                    'Branch'=>$item_val['branch'],
                    'Emirates ID'=>$is_eid,  
                    'Payment Proof'=>$if_ppf,
                    'Category'=>$item_val['category'],
                    'Comm.type'=>$item_val['commission_type'],
                    'Type'=>$item_val['type']
                    );
              
              
              
              

                if ($temp_array != null) {
                    array_push($whole_arrayb, $temp_array);
                }
            }
        
              $json_data = json_encode($whole_arrayb);
        

     
    


  $whole_array = json_decode($json_data, true);

// Check if data is available
if (!empty($whole_array)) {
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="data.csv"');

    // Open the output stream
    $output = fopen('php://output', 'w');

    // Extract the keys of the first element as CSV headers
    fputcsv($output, array_keys($whole_array[0]));

    // Add data rows
    foreach ($whole_array as $row) {
        fputcsv($output, $row);
    }

    // Close the output stream
    fclose($output);
    exit;
} else {
    echo "No data available for export.";
}
            
