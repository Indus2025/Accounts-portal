<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
// header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail', 'items' => []);
$current_date = date("Y-m-d");

$pagesize = 200;
$page = 1;
$from = 0;
$sort = " DESC ";
$whole_array = [];


echo "<html><body>";


        $restric_query = '';
        // Agent logged In
        if ($cRank == '4') {
            $restric_query = " AND  ";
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


        $internal_agent_query = '';
        $search_query = '';
        $party_query = '';
        $category_query = '';
        $added_by_query = '';
        $completion_query = '';

        $dated_query = '';
        $type_query = '';
        $first_party_query = '';
        $second_party_query = '';
        $agent_query = '';
        $agent_join = '';
        $branch_query = '';
        $internal_agent = '';
        $commission_type_query = '';

        if (isset($data->filter)) {
            $filter = json_decode($data->filter);

            if (isset($filter->search)) {
                $keyw = mysqli_real_escape_string($tcon, $filter->search);
                if ($keyw != '') {
                    $search_query = " AND ( deal.ref_number = '$keyw' OR deal.location LIKE '%" . $keyw . "%' ) ";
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
                    $branch_query = " AND (  deal.branch = '$branch' OR deal.branch = '$branch' ) ";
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

            if (isset($filter->internal_agent)) {
                $internal_agent = mysqli_real_escape_string($tcon, $filter->internal_agent);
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

            if (isset($filter->category)) {
                $category = mysqli_real_escape_string($tcon, $filter->category);
                if ($category != '') {
                    $category_query = " AND (  deal.category = '$category') ";
                }
            }
        }




        $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal` " . $agent_join . " WHERE deal.deleted<>'1' " . $search_query . " " . $agent_query . " " . $party_query . " " . $category_query . " " . $added_by_query . " " . $completion_query . " " . $commission_type_query . " " . $type_query . " " . $first_party_query . " " . $second_party_query . " " . $dated_query . " " . $branch_query . " " . $ref_query . " " . $price_query . " ");

        if ($internal_agent != '') {
            $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  " . $agent_join . " WHERE deal.deleted<>'1' AND deal_internal_share.agentID ='$internal_agent' " . $search_query . " " . $commission_type_query . " " . $agent_query . " " . $party_query . " " . $category_query . " " . $added_by_query . " " . $completion_query . " " . $type_query . " " . $first_party_query . " " . $branch_query . " " . $second_party_query . " " . $dated_query . " " . $ref_query . " " . $price_query . " ");
        }


        if ($count['count'] > 0) {
            $items = $dbase->queryToWhile_2("SELECT deal.branch,deal.ref_number ,user.gender,user.last_name AS `created_by_lname`,user.first_name AS `created_by_fname`,user.dp ,deal.completion,deal.location AS `community_name` ,deal.id,DATE(deal.deal_date) AS `deal_date`, deal.purchase_price, deal.commission_percentage, deal.commission_amount, deal.VAT_amount, deal.VAT_percentage, deal.final_VAT, deal.commission_type, deal.first_party, deal.second_party, deal.property_type AS `type` , deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project AS `project_name` , deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom, deal.created_by, deal.created_date, deal.modified_by, deal.modified_date, deal.gross_commission FROM `deal` " . $agent_join . " LEFT JOIN `customer` ON customer.id= deal.first_party LEFT JOIN `user` ON user.userID=deal.created_by WHERE ( customer.is_resident='' OR customer.is_resident='non-resident' ) " . $search_query . " " . $category_query . " " . $branch_query . " " . $added_by_query . " " . $first_party_query . " " . $second_party_query . " " . $agent_query . " " . $dated_query . " " . $ref_query . " " . $commission_type_query . " " . $price_query . " " . $type_query . " " . $completion_query . " " . $party_query . " ");

            $whole_array = [];
            $total_internal_sharing = 0;
            $net_indus_commission = 0;
            foreach (array_filter($items) as $item_key => $item_val) {
                $first_party = $item_val['first_party'];
                $second_party = $item_val['second_party'];
                
                $first_party_query = $dbase->queryto_fetch_api("SELECT _country.nicename,customer.name,customer.phone_1,customer.id,customer.email,customer.nationality,customer.is_resident  FROM `customer` LEFT JOIN `_country` ON _country.iso =  customer.nationality WHERE customer.id='$first_party' ");
                
                $second_party_query = $dbase->queryto_fetch_api("SELECT _country.nicename,customer.name,customer.phone_1,customer.id,customer.email,customer.nationality,customer.is_resident FROM `customer` LEFT JOIN `_country` ON _country.iso =  customer.nationality WHERE customer.id='$second_party' ");


                $total_internal_sharing = 0;
                $net_indus_commission = 0;


                $created_by_name = $item_val['created_by_fname'] . ' ' . $item_val['created_by_lname'];
                $dealID = $item_val['id'];
                $invoice = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(`percentage`) AS `sum` FROM `invoices` WHERE invoices.dealID ='$dealID' AND invoices.is_valid<>'NO' ");
                $remaining_to_invoice_percentage = 100;
                if (isset($invoice['sum'])) {
                    $remaining_to_invoice_percentage = 100 - $invoice['sum'];
                }
                $external_share_sum = 0;
                $external_share_sum_query = $dbase->queryto_fetch_api("SELECT SUM(`share_amount`) AS `sum_amount` ,SUM(`VAT_amount`) AS `sum_vat` FROM `deal_external_share` WHERE `dealID`='$dealID'  ");
                if ($external_share_sum_query['sum_amount'] > 0) {
                    $external_share_sum = $external_share_sum_query['sum_amount'];
                }

                $other_external_exp = $dbase->queryto_fetch_api("SELECT  SUM(`amount`) AS `sum` FROM `other_expenses` WHERE `dealID`='$dealID'  ");

                $external_share_sum_total = $external_share_sum + $other_external_exp['sum'];


                $internal_share = $dbase->queryToWhile_2("SELECT  user.first_name,deal_internal_share.dealID, deal_internal_share.agentID, deal_internal_share.percentage_A_A, deal_internal_share.amount_A, deal_internal_share.percentage_A_I, deal_internal_share.amount_I FROM `deal_internal_share` LEFT JOIN `user` ON user.userID=deal_internal_share.agentID WHERE deal_internal_share.dealID='$dealID'  ");

                $internal_share_total = $dbase->queryto_fetch_api("SELECT SUM(`amount_I`) AS `indus_total`,SUM(`final_agent_amount`) AS `agent_total` FROM `deal_internal_share` WHERE dealID='$dealID'  ");

                $net_indus_commission = $internal_share_total['indus_total'];
                // after all the internal expenses
                $additional_expense_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `internal_expenses` WHERE `dealID`='$dealID' ORDER BY `id` DESC ");

                if ($additional_expense_sum['sum'] > 0 and $internal_share_total['indus_total'] > 0) {
                    $net_indus_commission = $internal_share_total['indus_total'] - $additional_expense_sum['sum'];
                }

                $total_internal_sharing = $internal_share_total['agent_total'] + $additional_expense_sum['sum'];


                $net_amount = 0;
                if (isset($item_val['commission_amount']) and isset($item_val['VAT_amount'])) {
                    $net_amount = (float) $item_val['commission_amount'] + (float) $item_val['VAT_amount'];
                }

                // echo $external_share_sum; echo",". $additional_expense_sum['sum']; echo",".  $internal_share_total['agent_total']; echo "--------------------";
                // find tally
                $is_tally = 0;
                if ($net_indus_commission > 0) {
                    $is_tally = $item_val['commission_amount'] - $external_share_sum_total;
                    $is_tally = $is_tally - $total_internal_sharing;
                    $is_tally =  $is_tally - $net_indus_commission;
                }

                $tally = $dbase->findTally($item_val['commission_amount'], $external_share_sum_total, $total_internal_sharing, $net_indus_commission);
                if($total_internal_sharing==0){
                    $tally='incomplete';
                }

                $temp_array = array('spn'=>$second_party_query['nicename'],'fpn'=>$first_party_query['nicename'],'tally' => $tally, 'net_indus' => $net_indus_commission, 'internal_share_total' => $internal_share_total['agent_total'] + $additional_expense_sum['sum'], 'commission_amount' => $item_val['commission_amount'], 'branch' => $item_val['branch'], 'internal_share' => array_filter($internal_share), 'external_sum' => $external_share_sum, 'net_amount' => $net_amount, 'vat_percentage' => $item_val['VAT_percentage'], 'unit_number' => $item_val['unit_number'], 'vat' => $item_val['VAT_amount'], 'ref_number' => $item_val['ref_number'], 'gender' => $item_val['gender'], 'created_by_name' => $created_by_name, 'completion' => $item_val['completion'], 'deal_date' => $item_val['deal_date'], 'sp_name' => $second_party_query['name'], 'fp_name' => $first_party_query['name'], 'size' => $item_val['size'], 'size_unit' => $item_val['size_unit'], 'location' => $item_val['community_name'], 'project_name' => $item_val['project_name'], 'id' => $item_val['id'], 'type' => $item_val['type'], 'created_date' => $item_val['created_date'], 'commission_type' => $item_val['commission_type'], 'purchase_price' => $item_val['purchase_price'], 'gross_commission' => $item_val['gross_commission'], 'category' => $item_val['category'], 'commission_amount' => $item_val['commission_amount'], 'commission_percentage' => $item_val['commission_percentage'], 'first_party_initial' => $first_party_query['initial'], 'first_party_phone' => $first_party_query['phone_1'], 'second_party_phone' => $second_party_query['phone_1'], 'first_party_email' => $first_party_query['email'], 'second_party_email' => $second_party_query['email'], 'first_party' => $first_party_query['id'],'f_is_resident'=>$first_party_query['is_resident'],'s_is_resident'=>$second_party_query['is_resident'], 'second_party' => $second_party_query['id'], 'invoice_percentage' => $invoice['sum'], 'remaining_to_invoice_percentage' => $remaining_to_invoice_percentage);
                if ($internal_agent != '') {
                    $internal_shares = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal_internal_share` WHERE `agentID` ='$internal_agent' AND `dealID`='$dealID' ");
                    if ($internal_shares['count'] == 0) {
                        $temp_array = null;
                    }
                }

                if ($temp_array != null) {
                    array_push($whole_array, $temp_array);
                }
            }
        }
        echo "<table border='1' cellpadding='5' >";
        echo "<tbody>";
        foreach(array_filter($whole_array) as $key => $mm ){
            
            
                 
            
            echo "<tr>";
            
            echo "<td>";
            echo $mm['ref_number'];
            echo "</td>";
            echo "<td>";
            echo $mm['fp_name'];
            echo "</td>";
            echo "<td>";
            echo $mm['fpn'];
            echo "<td>";
            echo ucfirst($mm['f_is_resident']);
            echo "</td>";
            
            echo "<td>";
            echo $mm['sp_name'];
            echo "</td>";
            echo "<td>";
            echo $mm['spn'];
            echo "</td>";
            echo "<td>";
            echo ucfirst($mm['s_is_resident']);
            echo "</td>";
          
            
            
            echo "<tr>";
            
        }
 echo "</tbody>";
 echo "</table>";
 
 echo "</html></body>";
 