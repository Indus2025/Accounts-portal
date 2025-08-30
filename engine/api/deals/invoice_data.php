<?php

use function PHPSTORM_META\type;

include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail');
$full_date = date("Y-m-d H:i");

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $keyw_query = '';
        if (isset($data->send)) {
            $filter = json_decode($data->send);

            if (isset($filter->mode)) {

                if ($filter->mode == 'last_invoice_id') {
                    $id_check = $dbase->queryto_fetch_api("SELECT MAX(`id`) AS `maxid` FROM `invoices` ");
                    if (isset($id_check['maxid'])) {
                        $mxid = $id_check['maxid'];
                    } else {
                        $mxid = 0;
                    }
                    $response = array('last_invoice_id' => $mxid, 'status' => 'success');
                }



                if ($filter->mode == 'check-ref') {

                    if (isset($filter->ref)) {

                        $ref = mysqli_real_escape_string($tcon, $filter->ref);
                        $ref_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `COUNT` FROM `invoices`  WHERE invoices.invoice_number ='$ref' ");
                        if (isset($ref_check['COUNT']) and $ref_check['COUNT'] == 0) {
                            $response = array('status' => 'success', 'valid' => 'YES');
                        } else {
                            $response = array('status' => 'success', 'valid' => 'NO');
                        }
                    }
                }

                if ($filter->mode == 'check-edit-ref') {

                    if (isset($filter->ref) and isset($filter->id)) {

                        $ref = mysqli_real_escape_string($tcon, $filter->ref);
                        $id = mysqli_real_escape_string($tcon, $filter->id);
                        $ref_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `COUNT` FROM `invoices`  WHERE invoices.invoice_number ='$ref' AND invoices.id <>'$id' AND invoices.invoice_number <>'' ");
                        if (isset($ref_check['COUNT']) and $ref_check['COUNT'] == 0) {
                            $response = array('status' => 'success', 'valid' => 'YES');
                        } else {
                            $response = array('status' => 'success', 'valid' => 'NO');
                        }
                    }
                }





                if ($filter->mode == 'view_invoice') {

                    if (isset($filter->invoiceID) and $filter->invoiceID != '') {

                        $invoiceID = mysqli_real_escape_string($tcon, $filter->invoiceID);

                        $invoice_data = $dbase->queryto_fetch_api("SELECT invoices.TRN,invoices.address,invoices.user_type,invoices.to_user,invoices.amount,invoices.total_amount,invoices.vat_percentage,invoices.vat_amount,invoices.invoice_type,bank_details.iban_number,bank_details.swift,invoices.status,bank_details.bank_name,bank_details.account_number,bank_details.account_name,bank_details.branch_name,invoices.id, invoices.invoice_number, invoices.percentage, invoices.note, invoices.invoice_date, invoices.due_date, invoices.dealID, invoices.bank_account FROM `invoices` LEFT JOIN `bank_details` ON invoices.bank_account = bank_details.id  WHERE invoices.id ='$invoiceID' ");
                        $indus_bank = $dbase->queryto_fetch_api("SELECT bank_details.iban_number,bank_details.swift,bank_details.bank_name,bank_details.account_number,bank_details.account_name,bank_details.branch_name FROM `bank_details`  WHERE bank_details.user_type ='indus' ");

                        $dealID = mysqli_real_escape_string($tcon, $invoice_data['dealID']);
                        $list = $dbase->queryToWhile_2("SELECT invoices.status,bank_details.bank_name,bank_details.account_number,bank_details.account_name,bank_details.branch_name,invoices.id, invoices.invoice_number, invoices.percentage, invoices.note, invoices.invoice_date, invoices.due_date, invoices.dealID, invoices.bank_account FROM `invoices` LEFT JOIN `bank_details` ON invoices.bank_account = bank_details.id  WHERE invoices.dealID ='$dealID' ORDER BY DATE(invoices.invoice_date) DESC,TIME(invoices.invoice_date) DESC  ");

                        $deal_row = $dbase->queryto_fetch_api("SELECT deal.branch,deal.id,deal.branch,deal.source,deal.lms_id,deal.community,deal.ref_number, deal.first_party, deal.second_party, deal.property_type, deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project AS `project_name` , deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom,deal.purchase_price,deal.commission_percentage,deal.deal_date,deal.VAT_percentage,deal.commission_type,deal.VAT_amount,deal.final_VAT,deal.commission_amount,deal.gross_commission FROM `deal` WHERE deal.id = '$dealID' ");

                        $to_user = $invoice_data['to_user'];
                        if ($invoice_data['user_type'] == 'other') {
                            $invoice_to_data = $dbase->queryto_fetch_api("SELECT `name`,`phone`,`address`,`id` FROM `external_user` WHERE `id` = '$to_user' ");
                        } else {
                            $invoice_to_data = $dbase->queryto_fetch_api("SELECT `initial`,`TRN`,`phone_1` AS `phone` ,`email`,`name`,`address_1` AS `address` ,DATE(`date_of_birth`) AS `date_of_birth`,`id`,`customer_type`,`nationality`,`gender`,`address_1`,`address_2` FROM `customer` WHERE `id` = '$to_user' ");
                        }

                        $secon_party = $deal_row['second_party'];
                        $second_party = $dbase->queryto_fetch_api("SELECT `TRN`,`phone_1`,`email`,`address_1`,DATE(`date_of_birth`) AS `date_of_birth`,`name`,`id`,`customer_type`,`nationality`,`gender`,`address_1`,`address_2` FROM `customer` WHERE `id` = '$secon_party' ");


                        $deal_data = array('deal' => $deal_row, 'second_party' => $second_party);
                        $deal_invoice_list = $dbase->queryToWhile_2("SELECT invoices.amount,invoices.status,invoices.id, invoices.invoice_number, invoices.percentage, invoices.note, invoices.invoice_date, invoices.due_date FROM `invoices`  WHERE invoices.dealID ='$dealID' AND invoices.id <> '$invoiceID' ");

                        $invoice_list = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(invoices.percentage) AS `sum` FROM `invoices` WHERE invoices.id ='$invoiceID'  ");
                        $invoice_count = $invoice_list['count'];
                        $invoice_sum = $invoice_list['sum'];


                        $overview = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(`percentage`) AS `sum` FROM `invoices` WHERE invoices.dealID ='$dealID'  ");
                        
                        $sign_users = $dbase->queryToWhile_2("SELECT CONCAT(user.first_name,' ',user.last_name) AS `name`,user.job,user.userID FROM `user` WHERE user.type ='AC' OR user.userID ='63c5221ce33f5' ");

                        $response = array(
                            'sign_users'=>array_filter($sign_users),
                            'to_data' => $invoice_to_data,
                            'invoice_sum' => $invoice_sum,
                            'invoice_count' => $invoice_count,
                            'indus_bank' => $indus_bank, 'status' => 'success', 'deal_invoices' => array_filter($deal_invoice_list), 'invoice_data' => $invoice_data, 'deal_data' => $deal_data, 'list' => array_filter($list), 'overview' => $overview
                        );
                    }
                }



                if ($filter->mode == 'edit_invoice_data') {

                    if (isset($filter->id) && isset($filter->type)) {



                        $type = mysqli_real_escape_string($tcon, $filter->type);
                        $id = mysqli_real_escape_string($tcon, $filter->id);
                        if ($type == 'ref_number'  && isset($filter->ref)) {
                            $ref = mysqli_real_escape_string($tcon, $filter->ref);
                            if ($ref != '') {

                                $ref_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `COUNT`,`dealID` FROM `invoices` WHERE invoices.invoice_number ='$ref' ");
                                if (isset($ref_check['COUNT']) and $ref_check['COUNT'] == 0) {
                                    $dealID = $ref_check['dealID'];
                                    $dbase->execute("UPDATE `invoices` SET `invoice_number`='$ref' WHERE `id`='$id' ");
                                    $response = array('status' => 'success');
                                    $dbase->updateAccountsCalc($dealID, 'invoice');
                                }
                            }
                        }


                        if ($type == 'date'  && isset($filter->date)) {
                            $date = mysqli_real_escape_string($tcon, $filter->date);
                            if ($date != '') {
                                $dbase->execute("UPDATE `invoices` SET `invoice_date`='$date' WHERE `id`='$id' ");
                                $response = array('status' => 'success');
                            }
                        }
                    }
                }



                // flagged
                if ($filter->mode == 'delete-reciept-voucher') {

                    if (isset($filter->id)) {
                        $id = mysqli_real_escape_string($tcon, $filter->id);
                        $check_voucher = $dbase->queryto_fetch_api("SELECT `recieptID`,`refID`,`type` FROM `reciept_voucher_item` WHERE `id`='$id' ");
                        $recieptID = $check_voucher['recieptID'];
                        $voucher_data = $dbase->queryto_fetch_api("SELECT COUNT(*) as `count` FROM `reciept_voucher_item` WHERE `recieptID`='$recieptID' ");

                        $dbase->execute("DELETE FROM `reciept_voucher_item` WHERE `id`='$id' ");

                        if (isset($voucher_data['count']) and $voucher_data['count'] == 1) {
                            $dbase->execute("DELETE FROM `reciept_voucher` WHERE `id`='$recieptID' ");
                        }
                        $response = array('status' => 'success');
                    }
                }

                // flagged
                if ($filter->mode == 'delete-invoice') {

                    if (isset($filter->invoice)) {
                        $invoiceID = mysqli_real_escape_string($tcon, $filter->invoice);
                        $check_voucher = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`amount`,`recieptID` FROM `reciept_voucher_item` WHERE `refID`='$invoiceID' AND `type`='invoice' ");
                        $ref_check = $dbase->queryto_fetch_api("SELECT `dealID` FROM `invoices` WHERE invoices.id ='$invoiceID' ");
                        $dealID = $ref_check['dealID'];
                        if (isset($check_voucher['count']) and $check_voucher['count'] > 0) {
                            $recieptID = $check_voucher['recieptID'];
                            $amount = $check_voucher['amount'];
                            $voucher_data = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`total_amount` FROM `reciept_voucher` WHERE `id`='$recieptID'  ");
                            $final_amount = $voucher_data['total_amount'] - $amount;
                            $dbase->execute("UPDATE `reciept_voucher` SET `total_amount`='$final_amount' WHERE `id`='$recieptID'  ");
                            $dbase->execute("DELETE FROM `reciept_voucher_item` WHERE `refID`='$invoiceID' AND `type`='invoice' ");
                        }
                        $dbase->execute("DELETE FROM `invoices` WHERE `id`='$invoiceID' ");
                        $dbase->updateAccountsCalc($dealID, 'invoice');
                        $response = array('status' => 'success');
                    }
                }
                
                
                
                 if ($filter->mode == 'edit-full-invoice-2') {

                    $send = $filter;
                    $invoice_number = (isset($send->invoice_number) && $send->invoice_number != '') ? mysqli_real_escape_string($tcon, $send->invoice_number) : '';

                    if ($invoice_number != '' and isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $ref_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `COUNT` FROM `invoices` LEFT JOIN `bank_details` ON invoices.bank_account = bank_details.id  WHERE invoices.invoice_number ='$invoice_number' AND invoices.id<>'$id' ");

                        if (isset($ref_check['COUNT']) and $ref_check['COUNT'] == 0) {


                            $trn = (isset($send->trn) && $send->trn != '') ? mysqli_real_escape_string($tcon, $send->trn) : '';
                            $address = (isset($send->invoice_address) && $send->invoice_address != '') ? mysqli_real_escape_string($tcon, $send->invoice_address) : '';
                            $bank_account = (isset($send->bank_account) && $send->bank_account != '') ? mysqli_real_escape_string($tcon, $send->bank_account) : '';
                            $percentage = (isset($send->percentage) && $send->percentage != '') ? mysqli_real_escape_string($tcon, $send->percentage) : '';
                            $note = (isset($send->note) && $send->note != '') ? mysqli_real_escape_string($tcon, $send->note) : '';
                            $invoice_date = (isset($send->invoice_date) && $send->invoice_date != '') ? mysqli_real_escape_string($tcon, $send->invoice_date) : '';
                            $invoice_type = (isset($send->invoice_type) && $send->invoice_type != '') ? mysqli_real_escape_string($tcon, $send->invoice_type) : '';
                            $invoicing_amount = (isset($send->invoicing_amount) && $send->invoicing_amount > 0) ? mysqli_real_escape_string($tcon, $send->invoicing_amount) : '';
                            $vat_amount = (isset($send->vat_amount) && $send->vat_amount > 0) ? mysqli_real_escape_string($tcon, $send->vat_amount) : '';
                            $vat_percentage = (isset($send->vat_percentage) && $send->vat_percentage > 0) ? mysqli_real_escape_string($tcon, $send->vat_percentage) : '';
                            $total_invoicing_amount = (isset($send->total_invoicing_amount) && $send->total_invoicing_amount > 0) ? mysqli_real_escape_string($tcon, $send->total_invoicing_amount) : '';

                            // $to_user_id = '';
                            // $invoice_to = (isset($send->invoice_to) && $send->invoice_to != '') ? mysqli_real_escape_string($tcon, $send->invoice_to) : '';
                            // if ($invoice_to == 'other' && isset($send->user_name) && $send->user_name != '') {
                            //     $user_type = 'other';
                            //     $user_name = mysqli_real_escape_string($tcon, $send->user_name);
                            //     $to_user_id = $dbase->execute_return_id("INSERT INTO `external_user` (`type`, `name`, `created_date`, `created_by`, `last_updated`, `last_updated_by`, `status`) VALUES ('other','$user_name','$full_date','$cUser','$full_date','$cUser','ACT') ");
                            // } else {
                            //     $user_type = 'customer';
                            //     $to_user_id = $invoice_to;
                            // }



                            // if ($to_user_id != '') {
                                $total_check = $dbase->queryto_fetch_api("SELECT SUM(`percentage`) AS `sum`,`dealID` FROM `invoices` WHERE `id` = '$id'  ");
                                $exist_check = $dbase->queryto_fetch_api("SELECT SUM(`percentage`) AS `sum` FROM `invoices` WHERE `id` = '$id'  ");

                                $total_percentage = ($total_check['sum'] - $exist_check['sum']) + $percentage;
                                $dealID = $total_check['dealID'];


                                if (isset($exist_check['count'])  and $total_percentage > 100) {
                                } else {
                                    $dbase->execute("UPDATE `invoices` SET `TRN`='$trn',`address`='$address',`total_amount`='$total_invoicing_amount',`vat_percentage`='$vat_percentage',`vat_amount`='$vat_amount',`invoice_type`='$invoice_type',`amount`='$invoicing_amount',`invoice_number`='$invoice_number', `percentage`='$percentage', `note`='$note', `invoice_date`='$invoice_date', `bank_account`='$bank_account' WHERE `id`='$id' ");
                                    // flagged
                                    $check_claim = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `invoice_claim` WHERE `invoiceID`='$id' ");
                                    if (isset($check_claim['count']) and $check_claim['count'] > 0) {

                                        // $check_claim = $dbase->queryToWhile_2("SELECT `percentage`, `amount`, `vat_percentage`, `vat_amount`, `total_amount`, `payment_mode`, `payment_date`, `TT_number`, `bank`, `cheque_number`, `cheque_date`, `comment`, `created_date`, `created_by`, `status` FROM `invoice_claim` WHERE `invoiceID`='$id' ");

                                        $dbase->execute("DELETE FROM `invoice_claim` WHERE `invoiceID`='$id' ");
                                    }


                                    $dbase->updateAccountsCalc($dealID, 'invoice');

                                    $response = array('status' => 'success', 'id' => $id);
                                // }
                            }
                        }
                    }
                }
                
                
                


                if ($filter->mode == 'edit-full-invoice') {

                    $send = $filter;
                    $invoice_number = (isset($send->invoice_number) && $send->invoice_number != '') ? mysqli_real_escape_string($tcon, $send->invoice_number) : '';

                    if ($invoice_number != '' and isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $ref_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `COUNT` FROM `invoices` LEFT JOIN `bank_details` ON invoices.bank_account = bank_details.id  WHERE invoices.invoice_number ='$invoice_number' AND invoices.id<>'$id' ");

                        if (isset($ref_check['COUNT']) and $ref_check['COUNT'] == 0) {


                            $trn = (isset($send->trn) && $send->trn != '') ? mysqli_real_escape_string($tcon, $send->trn) : '';
                            $address = (isset($send->invoice_address) && $send->invoice_address != '') ? mysqli_real_escape_string($tcon, $send->invoice_address) : '';
                            $bank_account = (isset($send->bank_account) && $send->bank_account != '') ? mysqli_real_escape_string($tcon, $send->bank_account) : '';
                            $percentage = (isset($send->percentage) && $send->percentage != '') ? mysqli_real_escape_string($tcon, $send->percentage) : '';
                            $note = (isset($send->note) && $send->note != '') ? mysqli_real_escape_string($tcon, $send->note) : '';
                            $invoice_date = (isset($send->invoice_date) && $send->invoice_date != '') ? mysqli_real_escape_string($tcon, $send->invoice_date) : '';
                            $invoice_type = (isset($send->invoice_type) && $send->invoice_type != '') ? mysqli_real_escape_string($tcon, $send->invoice_type) : '';
                            $invoicing_amount = (isset($send->invoicing_amount) && $send->invoicing_amount > 0) ? mysqli_real_escape_string($tcon, $send->invoicing_amount) : '';
                            $vat_amount = (isset($send->vat_amount) && $send->vat_amount > 0) ? mysqli_real_escape_string($tcon, $send->vat_amount) : '';
                            $vat_percentage = (isset($send->vat_percentage) && $send->vat_percentage > 0) ? mysqli_real_escape_string($tcon, $send->vat_percentage) : '';
                            $total_invoicing_amount = (isset($send->total_invoicing_amount) && $send->total_invoicing_amount > 0) ? mysqli_real_escape_string($tcon, $send->total_invoicing_amount) : '';

                            $to_user_id = '';
                            $invoice_to = (isset($send->invoice_to) && $send->invoice_to != '') ? mysqli_real_escape_string($tcon, $send->invoice_to) : '';
                            if ($invoice_to == 'other' && isset($send->user_name) && $send->user_name != '') {
                                $user_type = 'other';
                                $user_name = mysqli_real_escape_string($tcon, $send->user_name);
                                $to_user_id = $dbase->execute_return_id("INSERT INTO `external_user` (`type`, `name`, `created_date`, `created_by`, `last_updated`, `last_updated_by`, `status`) VALUES ('other','$user_name','$full_date','$cUser','$full_date','$cUser','ACT') ");
                            } else {
                                $user_type = 'customer';
                                $to_user_id = $invoice_to;
                            }



                            if ($to_user_id != '') {
                                $total_check = $dbase->queryto_fetch_api("SELECT SUM(`percentage`) AS `sum`,`dealID` FROM `invoices` WHERE `id` = '$id'  ");
                                $exist_check = $dbase->queryto_fetch_api("SELECT SUM(`percentage`) AS `sum` FROM `invoices` WHERE `id` = '$id'  ");

                                $total_percentage = ($total_check['sum'] - $exist_check['sum']) + $percentage;
                                $dealID = $total_check['dealID'];


                                if (isset($exist_check['count'])  and $total_percentage > 100) {
                                } else {
                                    $dbase->execute("UPDATE `invoices` SET `TRN`='$trn',`address`='$address',`user_type`='$user_type',`total_amount`='$total_invoicing_amount',`vat_percentage`='$vat_percentage',`vat_amount`='$vat_amount',`invoice_type`='$invoice_type',`amount`='$invoicing_amount',`to_user`='$to_user_id',`invoice_number`='$invoice_number', `percentage`='$percentage', `note`='$note', `invoice_date`='$invoice_date', `bank_account`='$bank_account' WHERE `id`='$id' ");
                                    // flagged
                                    $check_claim = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `invoice_claim` WHERE `invoiceID`='$id' ");
                                    if (isset($check_claim['count']) and $check_claim['count'] > 0) {

                                        // $check_claim = $dbase->queryToWhile_2("SELECT `percentage`, `amount`, `vat_percentage`, `vat_amount`, `total_amount`, `payment_mode`, `payment_date`, `TT_number`, `bank`, `cheque_number`, `cheque_date`, `comment`, `created_date`, `created_by`, `status` FROM `invoice_claim` WHERE `invoiceID`='$id' ");

                                        $dbase->execute("DELETE FROM `invoice_claim` WHERE `invoiceID`='$id' ");
                                    }


                                    $dbase->updateAccountsCalc($dealID, 'invoice');

                                    $response = array('status' => 'success', 'id' => $id);
                                }
                            }
                        }
                    }
                }


                // for edit only
                if ($filter->mode == 'get-rec-item-list') {


                    if (isset($filter->id)) {
                        $id = mysqli_real_escape_string($tcon, $filter->id);


                        $list = $dbase->queryToWhile_2("SELECT invoices.percentage AS `invoice_percentage`,invoices.id AS `invoiceID`,invoices.invoice_date,invoices.total_amount AS `invoice_amount` ,deal.ref_number,invoices.invoice_number,reciept_voucher_item.id , reciept_voucher_item.type, reciept_voucher_item.refID, reciept_voucher_item.voucher_percentage AS `claiming_now_percentage`  , reciept_voucher_item.amount AS `claiming_now`  , reciept_voucher_item.recieptID FROM `reciept_voucher_item` LEFT JOIN `invoices` ON invoices.id=reciept_voucher_item.refID LEFT JOIN `deal` ON deal.id=invoices.dealID WHERE reciept_voucher_item.recieptID ='$id'  ");

                        $temp_array = [];
                        $whole_array = [];
                        foreach (array_filter($list) as $key => $item_val) {

                            $invoiceID = $item_val['refID'];
                            $claim_row = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum`,SUM(`percentage`) AS `percent_sum` FROM `reciept_voucher_item` WHERE `refID`='$invoiceID' ");

                            $claimed_amount = $claim_row['sum'];

                            $current_amount = $item_val['claiming_now'];

                            $remaining_to_claim = ($item_val['invoice_amount'] - $claimed_amount) + $current_amount;
                            $claimed_percentage = $claim_row['percent_sum'];

                            $temp_array = array('voucher_percentage' => $item_val['claiming_now_percentage'], 'claimed_percentage' => $claimed_percentage, 'claimed_amount' => $claimed_amount, 'remaining_to_claim' => $remaining_to_claim, 'invoice_amount' => $item_val['invoice_amount'], 'invoice_date' => $item_val['invoice_date'], 'invoice_number' => $item_val['invoice_number'], 'invoiceID' => $item_val['invoiceID'], 'invoice_percentage' => $item_val['invoice_percentage'], 'ref_number' => $item_val['ref_number'], 'claiming_now' => $item_val['claiming_now'], 'claiming_now_percentage' => $item_val['claiming_now_percentage']);
                            array_push($whole_array, $temp_array);
                        }
                        $response = array('status' => 'success', 'list' => array_filter($whole_array));
                    }
                }





                if ($filter->mode == 'voucher_list') {

                    if (isset($filter->id)) {
                        if ($filter->id != '') {

                            $id = mysqli_real_escape_string($tcon, $filter->id);


                            $list = $dbase->queryToWhile_2("SELECT reciept_voucher.payment_date,reciept_voucher_item.amount AS `total_amount` ,reciept_voucher.payment_mode,reciept_voucher.comment,reciept_voucher_item.id , reciept_voucher_item.type, reciept_voucher_item.refID, reciept_voucher_item.percentage, reciept_voucher_item.amount, reciept_voucher_item.recieptID FROM `reciept_voucher_item` LEFT JOIN `reciept_voucher` ON reciept_voucher_item.recieptID=reciept_voucher.id WHERE reciept_voucher_item.refID ='$id' AND reciept_voucher_item.type ='invoice' ");

                            $invoice_data = $dbase->queryto_fetch_api("SELECT deal.ref_number, invoices.amount,invoices.vat_percentage,invoices.vat_amount,invoices.total_amount as `invoiced_amount` ,invoices.invoice_number, invoices.dealID FROM `invoices` LEFT JOIN `deal` ON deal.id = invoices.dealID WHERE invoices.id ='$id'");

                            $claim_row = $dbase->queryto_fetch_api("SELECT SUM(reciept_voucher_item.amount) AS `total_amount_sum` , SUM(reciept_voucher_item.percentage) AS `total_percentage` FROM `reciept_voucher_item` WHERE reciept_voucher_item.refID='$id' AND reciept_voucher_item.type ='invoice' ");

                            $claimed_amount = $claim_row['total_amount_sum'];
                            $remaining_balance = $invoice_data['invoiced_amount'] - $claimed_amount;
                            $total_percentage = $claim_row['total_percentage'];

                            // $total_vat_rcvd = $claim_row['vat_sum'];
                            // $total_vat = $invoice_data['vat_amount'];
                            // $remaining_vat = $total_vat - $total_vat_rcvd;
                            // $remaining_amount_without_VAT = $invoice_data['amount'] - $claim_row['without_VAT_amount'];



                            $response = array(
                                'status' => 'success',
                                'list' => array_filter($list),
                                'claimed_amount' => $claimed_amount,
                                'remaining_balance' => $remaining_balance,
                                'invoice_data' => $invoice_data,
                                // 'remaining_vat' => $remaining_vat,
                                // 'remaining_amount_without_VAT' => $remaining_amount_without_VAT,
                                'total_percentage' => $total_percentage
                            );
                        }
                    }
                }
            }
        }
    }
}


echo json_encode($response);
