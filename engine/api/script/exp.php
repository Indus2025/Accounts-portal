<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
$csvFileName = 'export.csv';


            $items = $dbase->queryToWhile_2("SELECT deal.branch,deal.ref_number ,user.gender,CONCAT(user.first_name,' ',user.last_name) AS `created_by_name`,user.dp ,deal.completion ,deal.id,DATE(deal.deal_date) AS `deal_date`, deal.purchase_price, deal.commission_percentage, deal.commission_amount, deal.VAT_amount, deal.VAT_percentage, deal.final_VAT, deal.commission_type, deal.first_party, deal.second_party, deal.property_type AS `type` , deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project AS `project_name` , deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom, deal.created_by, deal.created_date, deal.modified_by, deal.modified_date FROM `deal`  LEFT JOIN `user` ON user.userID=deal.created_by WHERE YEAR(deal.deal_date)='2023' GROUP BY deal.second_party ORDER BY DATE(deal.deal_date) ASC " );

                     $header = array('Ref',	'Name'	,'Nationality'	,'Residency'	,'Risk Rating','Risk Score','AML Parameter Completion',	'Property Value','Passport',	'Visa','Screening',	'KYC'	,'Source Of Fund',	'Emirates ID','AML Risk Ratings');

            $whole_array = [];
            foreach (array_filter($items) as $item_key => $item_val) {
                $second_party = $item_val['second_party'];
                $created_by_name = $item_val['created_by_name'];
                $dealID = $item_val['id'];

 $second_party_query = $dbase->queryto_fetch_api("SELECT `fund_source`,`work_location`,`current_resident`,`industry`,`customer_type`,`current_resident`,`nationality`,`name`,`phone_1`,`id`,`email`,`fund_source`,`employment_type`,`birth_place` FROM `customer` WHERE `id`='$second_party' ");
                $sp_doc = $dbase->queryto_fetch_api("SELECT  COUNT(*) AS `count` FROM `attachments` WHERE `refID`='$second_party' AND `doc_for`='customer'  ");

                $second_party_passport = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1` FROM `attachments` WHERE `refID`='$second_party' AND `doc_for`='customer' AND `doc_type`='passport' ");

                $second_party_id = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1` FROM `attachments` WHERE `refID`='$second_party' AND `doc_for`='customer' AND `doc_type`='emiratesid' ");

                $second_party_visa = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1` FROM `attachments` WHERE `refID`='$second_party' AND `doc_for`='customer' AND `doc_type`='visa' ");

                $sp_aml = $dbase->queryto_fetch_api("SELECT  `completion`,`score`,`risk` FROM `aml_screening` WHERE `refID`='$second_party' AND `type`='customer' ");


                $second_party_screening = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1`,`screening` FROM `attachments` WHERE `refID`='$second_party' AND `doc_type`='screening_report' ");
                
$second_party_nationalID = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1`,`screening` FROM `attachments` WHERE `refID`='$second_party' AND `doc_type`='id' ");


                $second_party_payment_proof = $dbase->queryto_fetch_api("SELECT  `id`,`doc_number`, `file_1` FROM `attachments` WHERE `refID`='$second_party' AND `doc_type`='proof_of_payment' ");

                $second_party_kyc = $dbase->queryto_fetch_api("SELECT  COUNT(*) AS `COUNT`, `id`,`doc_number`, `file_1`,`doc_name` FROM `attachments` WHERE `refID`='$second_party' AND `doc_type`='kyc' ");
                
                $nationality=$second_party_query['nationality'];
                $nationa_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$nationality' ");
                $ress=$second_party_query['current_resident'];
                $res_data=$dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$ress' ");
                

  $second_party_array = array('aml' => $sp_aml, 'current_resident' => $res_data['nicename'], 'name' => $second_party_query['name'], 'phone' => $second_party_query['phone_1'], 'email' => $second_party_query['email'], 'id' => $second_party_query['id'], 'national_id' => $second_party_id, 'passport' => $second_party_passport, 'nationality' => $second_party_query['nationality'], 'fund_source' => $second_party_query['fund_source'], 'screening_report' => $second_party_screening, 'kyc' => $second_party_kyc, 'doc_count' => $sp_doc['count']);

if($second_party_kyc['COUNT']>0){
    $kyc='Updated';
}else{
    $kyc='N/A';
}

if($second_party_screening['screening']=='screened'){
$scrd="Screened, PEP not Identified, not on relevant List";    
}else{
    $scrd='N/A';
    if($second_party_query['customer_type']=='individual'){
 $scrd="Screened, PEP not Identified, not on relevant List";      
}
}

$employment_type= $second_party_query['employment_type'];
$employ_data = $dbase->queryto_fetch_api("SELECT `risk_score`,`title` FROM `_employment_type` WHERE `id`='$employment_type'  ");

$industry= $second_party_query['industry'];
$industry_data = $dbase->queryto_fetch_api("SELECT `risk_score`,`title` FROM `_industry` WHERE `id`='$industry'  ");

$birth_place = $second_party_query['birth_place'];
$birth_place_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$birth_place' ");

$current_resident = $second_party_query['current_resident'];
$current_resident_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$current_resident' ");

$work_location = $second_party_query['work_location'];
$work_location_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$work_location' ");

 $screening = 0;
 $screening = $dbase->screenScore($second_party_screening);
        
 $fund_source = 'other';
            if (isset($second_party_query['fund_source']) and $second_party_query['fund_source'] != '') {
                $fund_source = $second_party_query['fund_source'];
            }
            $fund_source_risk = $dbase->fundSourceScore($fund_source);        
        

$risk_param="Nationality : ".$nationa_data['nicename']."(".$nationa_data['risk_score'].") \n Employment type :  ".$employ_data['title']."(".$employ_data['risk_score'].") \n Industry : ".$industry_data['title']." (".$industry_data['risk_score'].") \n Birth Place : ".$birth_place_data['nicename']." (".$birth_place_data['risk_score'].") \n Residence : ".$current_resident_data['nicename']." (".$current_resident_data['risk_score'].") \n Work Location : ".$work_location_data['nicename']." (".$work_location_data['risk_score'].") \n  Screening :  ".$screening."\n Fund Source : ".$fund_source." (".$fund_source_risk.") ";



                $temp_array = array(
                   'Ref' => $item_val['ref_number'],
                   'Client Name' => $second_party_query['name'],
                   'Nationality' => $nationa_data['nicename'],
                   'Residency' => $res_data['nicename'],
                   'Risk Rating' => ucfirst($sp_aml['risk']),
                   'Risk Score' => ucfirst($sp_aml['score']),
                   'AML Parameter Completion' => ucfirst($sp_aml['completion']),
                   'Property Value' => $item_val['purchase_price'],
                //   'Phone' => $second_party_query['phone_1'],
                    'Passport'=>$second_party_passport['doc_number'],
                    'Visa'=>$second_party_visa['doc_number'],
                    'Screening Report'=>$scrd,
                    'KYC'=>$kyc,
                    'Source of Fund'=>ucfirst($second_party_query['fund_source']),'EID'=>$second_party_id['doc_number'],
                    'EID'=>$second_party_id['doc_number'],
                    'Params'=>$risk_param
                    // 'National ID'=>$second_party_nationalID['doc_number']

                );

                if ($temp_array != null) {
                    array_push($whole_array, $temp_array);
                }

        }




// Set headers for file download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $csvFileName . '"');


// Open output stream
$output = fopen('php://output', 'w');
fputcsv($output, $header);
// Write data to the CSV file
foreach ($whole_array as $row) {
    fputcsv($output, $row);
}

// Close output stream
fclose($output);

// Terminate script to prevent additional output
exit();

?>