<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
// header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
// header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include "../LMS/db/mBase.php";
$mbase = new mBase();
$mcon = $mbase->con;

echo "<pre>";

$items = $mbase->queryToWhile_2("SELECT user.id,user.userID,`email` FROM `user` WHERE `masterEmpID`='' ");
  
  foreach (array_filter($items) as $item_key => $item_val) {
      
      $id= $item_val['id'];
      $userID= $item_val['userID'];
      $email= $item_val['email'];
      
      $masterID_query = $dbase->queryto_fetch_api("SELECT `userID`,`id`,`first_name`,`type` FROM `user` WHERE `email`='$email' ");
      $masterID=$masterID_query['userID'];
      $type=$masterID_query['type'];
      $first_name=$masterID_query['first_name'];
      
        if($masterID!=''){
            
    //   echo $email; echo "---"; echo $masterID; echo "---"; echo $type; echo "<br>";   

        // $mbase->execute("UPDATE `user` SET `masterEmpID`='$masterID' WHERE `id`='$id' ");
        echo "UPDATE `user` SET `masterEmpID`='$masterID' WHERE `id`='$email' " ; echo "----"; echo $first_name; echo "<br>";   
        // $mbase->execute("UPDATE `user` SET `masterEmpID`='$masterID' WHERE `email`='$email' ");

        }
      
  }







































exit;



$whole_array = [];

        $search_query = '';
        $party_query = '';
        $category_query = '';
        $update_dated_query = '';
        $added_by_query = '';
        $completion_query = '';
        $location_query = '';
        $dated_query = '';
        $commission_query = '';
        $tally_query = '';
        $type_query = '';
        $first_party_query = '';
        $second_party_query = '';
        $agent_query = '';
        $agent_join = '';
        $branch_query = '';
        $invoice_query = '';
        $commission_type_query = '';
        $unit_query = '';
        $project_query = '';
        $gross_query = '';
        $lms_id_query = '';
        $lms_con_query = '';
        $com_rec_query = '';
        $cancelled_query = '';
        $rest_mania = '';
        $lead_source_query = '';
        $payout_query = '';
         $agent_join = "LEFT JOIN `deal_internal_share` ON deal.id = deal_internal_share.dealID  ";

    
        
            $items = $dbase->queryToWhile_2("SELECT deal.lead_source,deal.cancelled,deal_accounts_calc.commission_received,deal.lms_id,deal_accounts_calc.external_share,deal_accounts_calc.net_indus,deal_accounts_calc.internal_share,deal_accounts_calc.invoice,deal_accounts_calc.tally,deal.branch,deal.ref_number ,user.gender,CONCAT(user.first_name,' ',user.last_name) AS `created_by_name`,user.dp ,deal.completion ,deal.id,DATE(deal.deal_date) AS `deal_date`, deal.purchase_price, deal.commission_percentage, deal.commission_amount, deal.VAT_amount, deal.VAT_percentage, deal.final_VAT, deal.commission_type, deal.first_party, deal.second_party, deal.property_type AS `type` , deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project AS `project_name` , deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom, deal.created_by, deal.created_date, deal.modified_by, deal.modified_date, deal.gross_commission FROM `deal` LEFT JOIN `deal_accounts_calc` ON deal.id=deal_accounts_calc.dealID " . $agent_join . "  LEFT JOIN `user` ON user.userID=deal.created_by WHERE deal.deleted<>'1' AND deal.id<>''  GROUP BY deal.id ");

            $whole_array = [];
            foreach (array_filter($items) as $item_key => $item_val) {


                $first_party = $item_val['first_party'];
                $second_party = $item_val['second_party'];
                $first_party_query = $dbase->queryto_fetch_api("SELECT `initial`,`name`,`phone_1`,`id`,`email` FROM `customer` WHERE `id`='$first_party' ");
                $second_party_query = $dbase->queryto_fetch_api("SELECT `name`,`phone_1`,`id`,`email` FROM `customer` WHERE `id`='$second_party' ");
                $created_by_name = $item_val['created_by_name'];
                $dealID = $item_val['id'];
                $remaining_to_invoice_percentage = 0;
                if (isset($item_val['invoice'])) {
                    $remaining_to_invoice_percentage = 100 - $item_val['invoice'];
                }

                $internal_share = $dbase->queryToWhile_2("SELECT CONCAT(user.first_name,' ',user.last_name) AS `name`,deal_internal_share.final_agent_amount AS `agent_amount` FROM `deal_internal_share` LEFT JOIN `user` ON user.userID= deal_internal_share.agentID WHERE deal_internal_share.dealID='$dealID' ");
                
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
                
                
                // $agent_temp_2='';$agent_2='';$i=1;
                // if(sizeof($internal_share)==1){
                // foreach(array_filter($internal_share) as $intsh_k2 => $intsh_v2 ){
                //     $i=1+1;
                //     if($i==2){
                //     $agent_2=$intsh_v2['name'];
                //     }
                // }
                // }
                // $agent_temp_3='';$agent_3='';$r=1;
                // if(sizeof($internal_share)>2){
                //  foreach(array_filter($internal_share) as $intsh_k3 => $intsh_v3 ){
                //     $r=1+1;
                //     if($r==3){
                //     $agent_3=$intsh_v3['name'];
                //     }
                // }
                // }
                
                // $agent_temp_4='';$agent_4='';$s=1;
                // if(sizeof($internal_share)>3){
                //  foreach(array_filter($internal_share) as $intsh_k4 => $intsh_v4 ){
                //     $s=1+1;
                //     if($s==4){
                //     $agent_4=$intsh_v4['name'];
                //     }
                // }
                // }
                
                $leadID = $item_val['lms_id'];
                $lead_query = $mbase->queryto_fetch_api("SELECT _source.name,_source.short FROM `lead` LEFT JOIN `_source` ON _source.short = lead.source WHERE lead.id='$leadID' ");
                $lead_source = $lead_query['name'];

 

                $temp_array = array(
                    '# Ref Number'=>$item_val['ref_number'],
                    '1st Party'=>$first_party_query['name'],
                    '2nd Party'=>$second_party_query['name'],
                    'Deal Date'=>$item_val['deal_date'],
                    'Comm.type'=>$item_val['commission_type'],
                    'Category'=>$item_val['category'],
                    'Unit number'=>$item_val['unit_number'],
                    'Branch'=>$item_val['branch'],
                    'Purchase Price'=> $item_val['purchase_price'],
                    'Commission'=>$item_val['commission_amount'],
                    'Total ext. share'=>$item_val['external_share'],
                    'Internal share'=>$item_val['internal_share'],
                    'Net Indus comm'=>$item_val['net_indus'],
                    'Invoice'=>$item_val['invoice'],
                    'Commission Received'=>$item_val['commission_received'],
                    'Agent 1 '=>$agent_1,
                    'Agent 2 '=>$agent_2,
                    'Agent 3 '=>$agent_3,
                    'Agents'=>$agent_temp,
                    'Location'=>$item_val['location'],
                    'Project'=>$item_val['project'],
                    'property_type'=>$item_val['type'],
                    'Last Update'=>$item_val['modified_date'],
                    'Lead Source'=>$lead_source
                    );

                if ($temp_array != null) {
                    array_push($whole_array, $temp_array);
                }
            }
        
        
            $json_data = json_encode($whole_array);
            
            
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
            
        
    


