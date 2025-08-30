<?php
require_once('tcpdf_include.php');
include "../../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;

if (isset($_GET['id']) && isset($_GET['sign_user']) ) {

    $sign_user = mysqli_real_escape_string($tcon, $_GET['sign_user']);
    
    $sign_user_data = $dbase->queryto_fetch_api("SELECT CONCAT(user.first_name,' ',user.last_name) AS `name`,user.job,user.id FROM `user` WHERE user.userID='$sign_user' ");
    if($sign_user_data['id']=='34'){
        $abj_sign='images/sign-abj.png';
    }elseif($sign_user_data['id']=='10'){
        $abj_sign='images/sign-jibi.png';
    }
    
    
    $invoiceID = mysqli_real_escape_string($tcon, $_GET['id']);
    $address='';$top_break='<br><br><br><br><br><br><br><br>';
    $sign_need = 'false';$footer_html='';
    if (isset($_GET['si'])) {
        $sign_need = mysqli_real_escape_string($tcon, $_GET['si']);
    }
    $sign_html = '<tr>
  <td align="left"><span style="font-size:10px;color:#777;" >Authorized Signature</span><br>'.$sign_user_data['name'].'<br>'.$sign_user_data['job'].' </td>  
  <td align="right"></td>  
 </tr>';


 $logo_top='';
    if ($sign_need == 'true') {
        $sign_html='';
        $top_break='<br>';
        $logo_top='<img src="images/indus.png" width="140" >';
        $footer_html = '';
        $sign_html = '<tr>
  <td align="left"> <img src="'.$abj_sign.'" width="120"> <br><span style="font-size:10px;color:#777;" >Authorized Signature</span><br>'.$sign_user_data['name'].'<br>'.$sign_user_data['job'].' </td>  
      <td align="right"><img src="images/stamp.png" width="120" >  </td>  
 </tr>';
    }

    $invoice_data = $dbase->queryto_fetch_api("SELECT invoices.TRN,invoices.address,invoices.user_type,invoices.to_user,invoices.amount,invoices.total_amount,invoices.vat_percentage,invoices.VAT_amount AS `vat_amount` ,invoices.invoice_type,bank_details.iban_number,bank_details.swift,invoices.status,bank_details.bank_name,bank_details.account_number,bank_details.account_name,bank_details.branch_name,invoices.id, invoices.invoice_number, invoices.percentage, invoices.note, invoices.invoice_date, invoices.due_date, invoices.dealID, invoices.bank_account FROM `invoices` LEFT JOIN `bank_details` ON invoices.bank_account = bank_details.id  WHERE invoices.id ='$invoiceID' ");
    $indus_bank = $dbase->queryto_fetch_api("SELECT bank_details.iban_number,bank_details.swift,bank_details.bank_name,bank_details.account_number,bank_details.account_name,bank_details.branch_name FROM `bank_details`  WHERE bank_details.user_type ='indus' ");
    $dealID = mysqli_real_escape_string($tcon, $invoice_data['dealID']);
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

    if ($deal_row['branch'] == 'BDO' or $deal_row['branch'] == 'Both' or $deal_row['branch'] == '') {
        $address = 'Burdubai, Dubai, UAE, PO:118163';
    }
    if ($deal_row['branch'] == 'DMCC') {
        $address = '4H Almas Tower, JLT <br> (Cluster G), Dubai, UAE, PO:118163';
    }

    $trn = '';
    if (isset($invoice_to_data['TRN'])  and $invoice_to_data['TRN'] != '') {
        $trn = ' <br>(' . $invoice_to_data["TRN"] . ')';
    }
    $optional_TRN = $invoice_to_data['TRN'];
    if (isset($invoice_data['TRN']) and $invoice_data['TRN'] != '') {
        $optional_TRN = ''.$invoice_data['TRN'];
    }
    $trn = $optional_TRN;
    if ($trn != '') {
        $trn = '<br>TRN:' . $trn;
    }
    $property_data = '';
    if ($deal_row['building_name'] != '') {
        $property_data = $deal_row['building_name'];
    }
    if ($deal_row['building_name'] == '') {
        $property_data = $deal_row['project_name'];
    }

    if ($deal_row['category'] == 'offplan' or $deal_row['category'] == 'sale' or $deal_row['category'] == 'resale') {
        $user_title = 'Purchaser';
    }
    if ($deal_row['category'] == 'rent') {
        $user_title = 'Tenant';
    }

    $final_percentage = (($deal_row['commission_percentage']) / 100) * (($invoice_data['percentage']) / 100) * 100;




    // create new PDF document
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);






    // set document information
    $pdf->setCreator(PDF_CREATOR);
    $pdf->setAuthor('Indus Real Estate LLC');
    $pdf->setTitle('Invoice');
    $pdf->setSubject('Invoice');
    $pdf->setKeywords('Invoice, Indus Real Estate LLC');


    // set header and footer fonts
    $pdf->setHeaderFont(array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
    $pdf->setFooterFont(array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);






    $pdf->setDefaultMonospacedFont(PDF_FONT_MONOSPACED);

    $pdf->setMargins(5, 10, 5);
    $pdf->setHeaderMargin(PDF_MARGIN_HEADER);
    $pdf->setFooterMargin(PDF_MARGIN_FOOTER);

    $pdf->setAutoPageBreak(TRUE, 0);


    $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);


    // set some language-dependent strings (optional)
    if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
        require_once(dirname(__FILE__) . '/lang/eng.php');
        $pdf->setLanguageArray($l);
    }



    // set font
    $pdf->setFont('helvetica', '', 10);
    $pdf->AddPage();



    $html = '<body>
<style>
	h1 {
		color: black;
		font-family: arial;
		font-size: 16pt;
		text-decoration: underline;
	}
    
    </style>
<table>
<tr>
  <td align="left"></td><td align="center" style="vertical-align: middle;" ><h1 style="text-align:center;text-transform:uppercase;font-size:21px;" >' . $invoice_data["invoice_type"] . '</h1></td>
  <td align="right" ></td>
 </tr> 
 </table>';
    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Ln(0);
    $html = '
 <table>
<tr>
  <td align="left">
      '.$logo_top.$top_break.'<span style="font-weight:bolder;font-size:13px;line-height:25px;" ><br>Indus Real Estate LLC
  </span><br><span style="margin-bottom:0px" >' . $address . '</span><br></td><td align="center" style="vertical-align: middle;" ></td>
  <td align="right" ><span style="color:#000;font-size:13px;line-height:25px;" >' . $dbase->dateAnyFormat($invoice_data["invoice_date"], 'd M Y') . '</span><br><span style="color:#000;font-size:13px;font-weight:normal;" > Ref:' . $deal_row["ref_number"] . '</span>
  </td>
 </tr>
 <tr><td colspan="3" align="left"><span style="font-weight:bold" >To :</span> ' . $invoice_to_data["name"]. $trn . '</td></tr>
 <tr><td colspan="3" align="left">' . $invoice_data["address"] . '</td></tr>
 </table>';
    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Ln(5);
    $html = '<table>
 <tr>
  <td colspan="2" align="left"></td>
  <td align="right" ><span style="font-weight:bold;" >Invoice Number :</span> ' . $invoice_data["invoice_number"] . '<br></td>
 </tr>
 </table>
 <table class="item-table" border="0" cellpadding="3" style="font-size:11px;" >
 <thead>
 <tr style="background-color:#2475e7;color:#fff;" >
  <th>Property</th>
  <th>' . $user_title . '</th>
  <th>Value</th>
  <th>Comm%</th>
  <th>Claiming%</th>
  <th>Payable</th>
 </tr>
 </thead>
 <tbody>
 <tr>
  <td style="font-size:11px;" >' . $property_data . ' - Unit:' . $deal_row['unit_number'] . '</td>
  <td style="border-left:1px solid #ccc;" >' . $second_party['name'] . '</td>
  <td style="border-left:1px solid #ccc;" >' . number_format($deal_row['purchase_price'], 2) . '</td>
  <td style="border-left:1px solid #ccc;" >' . number_format($deal_row['commission_percentage'], 2) . '</td>
  <td style="border-left:1px solid #ccc;" >' . $final_percentage . '</td>
  <td style="border-left:1px solid #ccc;" >' . number_format($invoice_data['amount'], 2) . '</td>
 </tr>

 <tr>
  <td colspan="4" style="border-top:1px solid #ccc;" >Value Added Tax (VAT) , TRN : 100015989500003 </td>    
  <td style="border-top:1px solid #ccc;">' . number_format($invoice_data['vat_percentage'], 2) . '%</td>  
  <td style="border-top:1px solid #ccc;" >' . number_format($invoice_data['vat_amount'], 2) . '</td>
 </tr>

 <tr style="background-color:#f0f0f0;" >
  <td colspan="4" style="font-size:16px;" > Total : </td>      
  <td colspan="2" align="right" ><span style="font-size:20px;" >' . number_format($invoice_data['total_amount'], 2) . '</span></td>
 </tr>

 <tr style="background-color:#fff;" >
 <td style="font-size:16px;" > </td>      
 <td colspan="5" align="right" ><span style="font-size:13px;text-transform:capitalize;" >' . $dbase->convertAmountToWords(round($invoice_data['total_amount'], 2)) . '</span></td>
</tr>

 </tbody>
 </table>
 <table>
 <tr><td></td><td></td></tr>
 <tr>  
  <td colspan="3" ><span style="font-weight:bold;" >Note :</span> ' . $invoice_data['note'] . '
</td>  
 </tr>
 <tr><td></td><td></td></tr>
 <tr>
  <td colspan="2" align="left" style="font-weight:bold;color:#2475e7;font-size:15px;" >Account Details</td>  
  <td></td>
 </tr>
 <tr><td></td><td></td></tr>
 </table>
 <table>
 <tbody>
 <tr>
 <td>
 <table style="font-size:11px;" width="350" >
 <tbody>
 <tr>
  <td>Beneficiary</td>  
  <td>' . $indus_bank['account_name'] . '</td>
 </tr>
 <tr>
  <td>Bank Name</td>  
  <td>' . $indus_bank['bank_name'] . '</td>
 </tr>
 <tr>
  <td>Account Number</td>  
  <td>' . $indus_bank['account_number'] . '</td>
 </tr>
 <tr>
  <td>Branch</td>  
  <td>' . $indus_bank['branch_name'] . '</td>
 </tr>

 <tr>
  <td>Swift </td>  
  <td>' . $indus_bank['swift'] . '</td>
 </tr>
 
 <tr>
  <td>IBAN Number</td>  
  <td>' . $indus_bank['iban_number'] . '</td>
 </tr>
 <tr>
  <td>TRN </td>  
  <td>100015989500003</td>
 </tr>
 </tbody>
 </table>
 </td>
 <td>
 <table style="font-size:11px;" cellpadding="3" >
 <tbody>
 <tr>
  <td style="border-bottom:1px solid #ccc;" >Total Commission</td>  
  <td align="right" style="border-bottom:1px solid #ccc;" >AED ' . number_format($deal_row['commission_amount'], 2) . '</td>
 </tr>
 <tr>
  <td style="border-bottom:1px solid #ccc;">Claiming %</td>  
  <td align="right" style="border-bottom:1px solid #ccc;" >' . number_format($invoice_data['percentage'], 2) . '%</td>
 </tr>
 <tr>
  <td>Claiming Amount</td>  
  <td align="right">AED ' . number_format($invoice_data['total_amount'], 2) . '</td>
 </tr>
 </tbody>
 </table>
 </td>
 </tr>
  <tr><td></td><td></td></tr>' . $sign_html . '
 <tr><td></td><td></td></tr>
 </tbody>
 </table>
 <table><tbody> <tr><td>
 ' . $footer_html . '</td></tr></tbody></table>
 ';

$imageFile = 'images/footer.png';

// Get the page height
$pageHeight = $pdf->getPageHeight();
$pageWidth = $pdf->getPageWidth();


// Get image dimensions (optional if needed)
list($imgWidth, $imgHeight) = getimagesize($imageFile);

// Define image width and adjust height proportionally if needed
$imageWidth = 200; // Width in mm
$imageHeight = ($imgHeight / $imgWidth) * $imageWidth; // Keep aspect ratio

// Calculate the Y position to place the image at the bottom
$bottomY = $pageHeight - $imageHeight - 10; // 10 is the margin from the bottom
if ($sign_need == 'true') {
// Place the image at the bottom of the page
$pdf->Image($imageFile, ($pageWidth - $imageWidth) / 2, $bottomY, $imageWidth, $imageHeight, '', '', '', false, 300);
}



    $pdf->writeHTML($html, true, false, true, false, '');
    // $pdf->Ln(10);




    // Set the Y position to the bottom of the page
    $pdf->SetY(-40);


    $imageY = $pdf->getPageHeight() - 30; // Adjust the 50 to your desired margin

    // Set the image file path
    $imagePath = 'images/footer.png';

    // Add the image to the page
    // $pdf->Image($imagePath, 0, $imageY, 220);

    $pdf->lastPage();
    $pdf->Output('invoice.pdf', 'I');
}
