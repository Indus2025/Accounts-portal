<?php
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

                        $invoice_data = $dbase->queryto_fetch_api("SELECT invoices.user_type,invoices.to_user,invoices.amount,invoices.total_amount,invoices.vat_percentage,invoices.vat_amount,invoices.invoice_type,bank_details.iban_number,bank_details.swift,invoices.status,bank_details.bank_name,bank_details.account_number,bank_details.account_name,bank_details.branch_name,invoices.id, invoices.invoice_number, invoices.percentage, invoices.note, invoices.invoice_date, invoices.due_date, invoices.dealID, invoices.bank_account FROM `invoices` LEFT JOIN `bank_details` ON invoices.bank_account = bank_details.id  WHERE invoices.id ='$invoiceID' ");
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

                        $response = array(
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

                                $ref_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `COUNT` FROM `invoices` WHERE invoices.invoice_number ='$ref' ");
                                if (isset($ref_check['COUNT']) and $ref_check['COUNT'] == 0) {

                                    $dbase->execute("UPDATE `invoices` SET `invoice_number`='$ref' WHERE `id`='$id' ");
                                    $response = array('status' => 'success');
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




                if ($filter->mode == 'delete-claim') {

                    if (isset($filter->id)) {
                        $id = mysqli_real_escape_string($tcon, $filter->id);
                        $check_claim = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `invoice_claim` WHERE `id`='$id' ");

                        if (isset($check_claim['count']) and $check_claim['count'] > 0) {
                            $dbase->execute("DELETE FROM `invoice_claim` WHERE `id`='$id' ");
                            $response = array('status' => 'success');
                        }
                    }
                }


                if ($filter->mode == 'delete-invoice') {

                    if (isset($filter->invoice)) {
                        $invoiceID = mysqli_real_escape_string($tcon, $filter->invoice);
                        $check_claim = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `invoice_claim` WHERE `invoiceID`='$invoiceID' ");

                        if (isset($check_claim['count']) and $check_claim['count'] > 0) {
                            $dbase->execute("DELETE FROM `invoice_claim` WHERE `invoiceID`='$invoiceID' ");
                        }
                        $dbase->execute("DELETE FROM `invoices` WHERE `id`='$invoiceID' ");
                        $response = array('status' => 'success');
                    }
                }


                if ($filter->mode == 'edit-full-invoice') {

                    $send = $filter;


                    $invoice_number = (isset($send->invoice_number) && $send->invoice_number != '') ? mysqli_real_escape_string($tcon, $send->invoice_number) : '';

                    if ($invoice_number != '' and isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $ref_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `COUNT` FROM `invoices` LEFT JOIN `bank_details` ON invoices.bank_account = bank_details.id  WHERE invoices.invoice_number ='$invoice_number' AND invoices.id<>'$id' ");



                        if (isset($ref_check['COUNT']) and $ref_check['COUNT'] == 0) {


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



                                if (isset($exist_check['count'])  and $total_percentage > 100) {
                                } else {
                                    $dbase->execute("UPDATE `invoices` SET `user_type`='$user_type',`total_amount`='$total_invoicing_amount',`vat_percentage`='$vat_percentage',`vat_amount`='$vat_percentage',`invoice_type`='$invoice_type',`amount`='$invoicing_amount',`to_user`='$to_user_id',`invoice_number`='$invoice_number', `percentage`='$percentage', `note`='$note', `invoice_date`='$invoice_date', `bank_account`='$bank_account' WHERE `id`='$id' ");

                                    $check_claim = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `invoice_claim` WHERE `invoiceID`='$id' ");
                                    if (isset($check_claim['count']) and $check_claim['count'] > 0) {

                                        // $check_claim = $dbase->queryToWhile_2("SELECT `percentage`, `amount`, `vat_percentage`, `vat_amount`, `total_amount`, `payment_mode`, `payment_date`, `TT_number`, `bank`, `cheque_number`, `cheque_date`, `comment`, `created_date`, `created_by`, `status` FROM `invoice_claim` WHERE `invoiceID`='$id' ");

                                        $dbase->execute("DELETE FROM `invoice_claim` WHERE `invoiceID`='$id' ");
                                    }

                                    $response = array('status' => 'success', 'id' => $id);
                                }
                            }
                        }
                    }
                }






                if ($filter->mode == 'claim_list') {

                    if (isset($filter->id) && isset($filter->type)) {
                        if ($filter->id != '') {

                            $type = mysqli_real_escape_string($tcon, $filter->type);
                            $id = mysqli_real_escape_string($tcon, $filter->id);

                            $list = $dbase->queryToWhile_2("SELECT invoice_claim.id,invoice_claim.created_date,invoice_claim.comment,invoice_claim.payment_mode,invoice_claim.percentage,invoice_claim.payment_date,invoice_claim.total_amount, invoices.invoice_number, invoices.dealID FROM `invoice_claim` LEFT JOIN `invoices` ON invoices.id= invoice_claim.invoiceID WHERE invoice_claim.invoiceID ='$id' AND invoices.is_valid<>'NO' ORDER BY DATE(invoice_claim.created_date) ASC,TIME(invoice_claim.created_date) ASC  ");

                            $invoice_data = $dbase->queryto_fetch_api("SELECT invoices.amount,invoices.vat_percentage,invoices.vat_amount,invoices.total_amount as `invoiced_amount` ,invoices.invoice_number, invoices.dealID FROM `invoices`  WHERE invoices.id ='$id'");

                            $claim_row = $dbase->queryto_fetch_api("SELECT SUM(`vat_percentage`) AS `total_vat_used`,SUM(`amount`) AS `without_VAT_amount` ,SUM(`vat_amount`) AS `vat_sum` ,SUM(`total_amount`) AS `total_amount_sum`,SUM(`percentage`) AS `total_percentage` FROM `invoice_claim` WHERE `invoiceID`='$id' ");

                            $claimed_amount = $claim_row['total_amount_sum'];
                            $remaining_balance = $invoice_data['invoiced_amount'] - $claimed_amount;


                            $total_percentage = $claim_row['total_percentage'];
                            $total_vat_rcvd = $claim_row['vat_sum'];
                            $total_vat = $invoice_data['vat_amount'];
                            $remaining_vat = $total_vat - $total_vat_rcvd;
                            $remaining_amount_without_VAT = $invoice_data['amount'] - $claim_row['without_VAT_amount'];



                            $response = array(
                                'status' => 'success',
                                'list' => array_filter($list),
                                'claimed_amount' => $claimed_amount,
                                'remaining_balance' => $remaining_balance,
                                'invoice_data' => $invoice_data,
                                'remaining_vat' => $remaining_vat,
                                'remaining_amount_without_VAT' => $remaining_amount_without_VAT,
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
