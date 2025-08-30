<?php
require_once('tcpdf_include.php');
include "../../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;


if (isset($_GET['id'])) {


    $id = mysqli_real_escape_string($tcon, $_GET['id']);

    $sign_need = 'false';

    $sign_html = '';




    $customer_data = $dbase->queryto_fetch_api("SELECT customer.city,customer.zip,_country.nicename,customer.current_resident,customer.current_employer,customer.birth_place,customer.work_location,customer.premium,customer.fund_source,customer.emirate,customer.is_resident,_industry.risk_score AS `industry_risk` ,_employment_type.risk_score AS `employment_risk` ,_employment_type.title AS `employment_title` ,_industry.title AS `industry_title` ,_country.risk_rating,_country.risk_score AS `country_risk`,customer.employment_type,customer.industry,customer.ref_number,customer.trn,customer.email,customer.phone_2,customer.initial,customer.designation,customer.address_2,customer.address_1,customer.name ,customer.phone_1,customer.email_2,customer.id,customer.customer_type,DATE(customer.date_of_birth) AS `date_of_birth` ,customer.nationality,customer.gender FROM `customer` LEFT JOIN `_employment_type` ON _employment_type.id = customer.employment_type LEFT JOIN `_industry` ON _industry.id = customer.industry LEFT JOIN `_country` ON _country.iso = customer.nationality WHERE customer.id='$id' ");

    $sign_array = $dbase->queryto_fetch_api("SELECT attachments.file_format, attachments.file_1 FROM `attachments` LEFT JOIN `attachment_types` ON attachment_types.slug=attachments.doc_type WHERE attachments.doc_for='customer' AND attachments.refID='$id' AND  attachments.doc_type='sign' ");

    $customer_sign_html="<br><br><br><br>";
    $customer_sign_ = (isset($sign_array['file_1'])?$sign_array['file_1']:'');
    if ($customer_sign_ != '') {
        $customer_sign = '../../../uploads/' . $customer_sign_;
        $customer_sign_html = '<img src="' . $customer_sign . '" width="120" >';
    }

    $passport_details = $dbase->queryto_fetch_api("SELECT attachments.issued_place,_country.nicename AS `doc_issued_country_name` ,attachments.passport_type,attachment_types.slug, attachments.doc_number, attachments.doc_issued_date, attachments.created_date,attachments.doc_expiry_date, attachments.doc_issued_authority, attachments.doc_issued_country,attachment_types.title AS `doc_name` ,attachments.id FROM `attachments` LEFT JOIN `attachment_types` ON attachment_types.slug=attachments.doc_type LEFT JOIN `_country` ON _country.iso=attachments.doc_issued_country WHERE attachments.doc_for='customer' AND attachments.doc_type='passport' AND attachments.refID='$id' GROUP BY  attachments.id ORDER BY DATE(`created_date`) DESC , TIME(`created_date`) DESC ");

    if (!isset($passport_details['doc_number'])) {
        $passport_details = [];
    }

    $nationalID_details = $dbase->queryto_fetch_api("SELECT attachments.issued_place,_country.nicename AS `doc_issued_country_name`,attachment_types.slug, attachments.doc_number, attachments.doc_issued_date, attachments.created_date,attachments.doc_expiry_date, attachments.doc_issued_authority, attachments.doc_issued_country,attachment_types.title AS `doc_name` ,attachments.id FROM `attachments` LEFT JOIN `attachment_types` ON attachment_types.slug=attachments.doc_type LEFT JOIN `_country` ON _country.iso=attachments.doc_issued_country WHERE attachments.doc_for='customer' AND attachments.doc_type='nationalid' AND attachments.refID='$id' GROUP BY  attachments.id ORDER BY DATE(`created_date`) DESC , TIME(`created_date`) DESC ");
    if (!isset($nationalID_details['doc_number'])) {
        $nationalID_details = [];
    }



    $work_location = $customer_data['work_location'];
    $work_location_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$work_location' ");

    $birth_place = $customer_data['birth_place'];
    $birth_place_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$birth_place' ");


    $current_resident = $customer_data['current_resident'];
    $current_resident_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$current_resident' ");

    $bottom_cell_border = array(
        'B' => array('width' => 0.1, 'color' => array(100, 100, 100), 'dash' => 0, 'cap' => 'butt'),
    );






    // create new PDF document
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

    // set document information
    $pdf->setCreator(PDF_CREATOR);
    $pdf->setAuthor('Indus Real Estate LLC');
    $pdf->setTitle('KYC');
    $pdf->setSubject('KYC');
    $pdf->setKeywords('KYC, Indus Real Estate LLC');


    // set header and footer fonts
    $pdf->setHeaderFont(array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
    $pdf->setFooterFont(array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(true);




    $pdf->setDefaultMonospacedFont(PDF_FONT_MONOSPACED);

    $pdf->setMargins(15, 15, 15);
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
  <td align="left">
  <img src="images/indus.png" width="70" >
  </td><td align="center" style="vertical-align: middle;" ><h1 style="text-align:center;text-transform:uppercase;font-size:21px;" >K.Y.C FORM</h1></td>
  <td align="right" ></td>
 </tr> 
 </table>';
    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Ln(5);
    $html = '
<table >
 <tr>
 <td align="left" style="border-bottom:1px solid #f0f0f0;font-size:14px;line-height:30px;color:#0a5b97" ><span style="font-weight:bold;" >Personal Information</span></td> 
 </tr>
 <tr><td align="left" ></td> </tr>
 </table>
<table class="item-table" border="0" cellpadding="5" style="font-size:12px;" >
 <tbody>
 <tr>
  <td>Fullname :<strong>' . $customer_data['name'] . '</strong> </td>
  <td>Gender :<strong>' . ucfirst($customer_data['gender']) . '</strong> </td>  
</tr>

<tr>
<td >Nationality :<strong>' . $customer_data['nicename'] . '</strong> </td>
<td>Country of Birth :<strong>' . $birth_place_data['nicename'] . '</strong> </td>  
</tr>

<tr>
<td>Date of Birth :<strong>' . $customer_data['date_of_birth'] . '</strong> </td>
<td>Country of Residence :<strong>' . $current_resident_data['nicename'] . '</strong> </td>  
</tr>
 </tbody>
 </table>
 <table>
 <tr><td align="left" ></td> </tr>
 <tr>
 <td align="left" style="border-bottom:1px solid #f0f0f0;font-size:14px;line-height:30px;color:#0a5b97" ><span style="font-weight:bold;" >Address Details</span></td> 
 </tr>
 <tr><td align="left" ></td> </tr>
 </table>
 <table class="item-table" border="0" cellpadding="5" style="font-size:12px;" >
 <tbody>
 <tr>
  <td colspan="3" >Current Address :<strong> ' . $customer_data['address_1'] . '</strong> </td>  
</tr>

<tr>
<td colspan="3">Address as per ID :<strong> ' . $customer_data['address_2'] . '</strong> </td>
</tr>
<tr>
<td >City :<strong>' . $customer_data['city'] . '</strong> </td>
<td>State/Emirate :<strong>' . $customer_data['emirate'] . '</strong> </td>  
<td>ZIP/Post :<strong>' . $customer_data['zip'] . '</strong> </td>  
</tr>

<tr>
<td colspan="3">Country :<strong>' . $customer_data['nicename'] . '</strong> </td>
</tr>

 </tbody>
 </table>
 <table>
 <tr><td align="left" ></td> </tr>
 <tr>
 <td align="left" style="border-bottom:1px solid #f0f0f0;font-size:14px;line-height:30px;color:#0a5b97" ><span style="font-weight:bold;" >Contact Details</span></td> 
 </tr>
 <tr><td align="left" ></td> </tr>
 </table>
 <table class="item-table" border="0" cellpadding="5" style="font-size:12px;" >
 <tbody>
 <tr>
  <td>Phone :<strong>' . $customer_data['phone_1'] . '</strong> </td>
  <td>Alt Phone :<strong>' . $customer_data['phone_2'] . '</strong> </td>  
</tr>
<tr>
  <td>Email :<strong>' . $customer_data['email'] . '</strong> </td>
  <td>Alt Email :<strong>' . $customer_data['email_2'] . '</strong> </td>  
</tr>
 </tbody>
 </table>

 <table>
 <tr><td align="left" ></td> </tr>
 <tr>
 <td align="left" style="border-bottom:1px solid #f0f0f0;font-size:14px;line-height:30px;color:#0a5b97" ><span style="font-weight:bold;" >Identification Details</span></td> 
 </tr>
 <tr><td align="left" ></td> </tr>
 </table>
 <table class="item-table" border="0" cellpadding="5" style="font-size:12px;" >
 <tbody>
 <tr>
  <td>Passport Number :<strong>' . (isset($passport_details['doc_number']) ? $passport_details['doc_number'] : 'nill') . '</strong> </td>
  <td>Passport type :<strong>' . (isset($passport_details['passport_type']) ? ucfirst($passport_details['passport_type']) : 'nill') . '</strong> </td>  
</tr>
<tr>
  <td>Issued Date :<strong>' . (isset($passport_details['doc_issued_date']) ? $passport_details['doc_issued_date'] : 'nill') . '</strong> </td>
  <td>Expiry :<strong>' . (isset($passport_details['doc_expiry_date']) ? $passport_details['doc_expiry_date'] : 'nill') . '</strong> </td>  
</tr>
<tr>
  <td>Country of Issue :<strong>' . (isset($passport_details['doc_issued_country_name']) ? $passport_details['doc_issued_country_name'] : 'nill') . '</strong> </td>
  <td>Place of Issue :<strong>' . (isset($passport_details['issued_place']) ? $passport_details['issued_place'] : 'nill') . '</strong> </td>  
</tr>
 </tbody>
 </table>


 <table>
 <tr><td align="left" ></td> </tr>
 <tr>
 <td align="left" style="border-bottom:1px solid #f0f0f0;font-size:14px;line-height:30px;color:#0a5b97" ><span style="font-weight:bold;" >Emirates / National ID Details (if Emirates ID is not available)
 </span></td> 
 </tr>
 <tr><td align="left" ></td> </tr>
 </table>
 <table class="item-table" border="0" cellpadding="5" style="font-size:12px;" >
 <tbody>
 <tr>
  <td>National ID No. :<strong>' . (isset($nationalID_details['doc_number']) ? $nationalID_details['doc_number'] : 'nill') . '</strong> </td>
  <td>Expiry :<strong>' . (isset($nationalID_details['doc_expiry_date']) ? $nationalID_details['doc_expiry_date'] : 'nill') . '</strong> </td>  
</tr>
<tr>
  <td>Issued Authority :<strong>' . (isset($nationalID_details['doc_issued_authority']) ? $nationalID_details['doc_issued_authority'] : 'nill') . '</strong> </td>
  <td>Country :<strong>' . (isset($nationalID_details['doc_issued_country_name']) ? $nationalID_details['doc_issued_country_name'] : 'nill')  . '</strong> </td>  
</tr>

 </tbody>
 </table>


 
 <table>
 <tr><td align="left" ></td> </tr>
 <tr>
 <td align="left" style="border-bottom:1px solid #f0f0f0;font-size:14px;line-height:30px;color:#0a5b97" ><span style="font-weight:bold;" >Ultimate Beneficiary Owner (UBO)
 </span></td> 
 </tr>
 <tr><td align="left" ></td> </tr>
 </table>
 <table class="item-table" border="0" cellpadding="5" style="font-size:12px;" >
 <tbody>
 <tr>
  <td>Are you the Ultimate Beneficiary Owner of this property?  :<strong></strong> </td>  
</tr>
<tr>
<td>If not, provide the name of the UBO  :<strong></strong> </td>  
</tr>
 </tbody>
 </table>
';

    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Ln(10);


    $pdf->AddPage();

    $html = '
<table>
<tr><td align="left" ></td> </tr>
<tr>
<td align="left" style="border-bottom:1px solid #f0f0f0;font-size:14px;line-height:30px;color:#0a5b97" ><span style="font-weight:bold;" >Employement/Business Information
</span></td> 
</tr>
<tr><td align="left" ></td> </tr>
</table>
<table class="item-table" border="0" cellpadding="5" style="font-size:12px;" >
<tbody>
<tr>
 <td colspan="2" >Employer Name :<strong> ' . $customer_data['current_employer'] . '</strong> </td>  
</tr>

<tr>
<td colspan="2">Employer Address :<strong></strong> </td>
</tr>
<tr>
<td >Designation :<strong>' . $customer_data['designation'] . '</strong> </td>
<td>Nature of Entity :<strong>' . $customer_data['employment_title'] . '</strong> </td>  
</tr>

<tr>
<td colspan="3">Countries of Operation :<strong></strong> </td>
</tr>

</tbody>
</table>




<table>
<tr><td align="left" ></td> </tr>
<tr>
<td align="left" style="border-bottom:1px solid #f0f0f0;font-size:14px;line-height:30px;color:#0a5b97" ><span style="font-weight:bold;" >Employement/Business Information
</span></td> 
</tr>
<tr><td align="left" ></td> </tr>
</table>
<table class="item-table" border="0" cellpadding="5" style="font-size:12px;" >
<tbody>
<tr>
 <td >Name of Business :<strong> </strong> </td>  
 <td >Years in Business :<strong> </strong> </td>  
</tr>

<tr>
<td colspan="2">Employer Address :<strong></strong> </td>
</tr>
<tr>
<td>Countries of Operation :<strong></strong> </td>
<td>Nature of Entity :<strong>' . $customer_data['employment_title'] . '</strong> </td>  
</tr>

<tr>
<td colspan="3">Business Address :<strong></strong> </td>
</tr>

</tbody>
</table>




<table>
<tr><td align="left" ></td> </tr>
<tr>
<td align="left" style="border-bottom:1px solid #f0f0f0;font-size:14px;line-height:30px;color:#0a5b97" ><span style="font-weight:bold;" >Financial Details
</span></td> 
</tr>
<tr><td align="left" ></td> </tr>
</table>
<table class="item-table" border="0" cellpadding="5" style="font-size:12px;" >
<tbody>
<tr>
 <td >Source of Funds / Wealth :<strong>' . $customer_data['fund_source'] . '</strong> </td>  
</tr>
<tr>
<td>Specific :<strong></strong> </td></tr>
</tbody>
</table>



<table>
<tr><td align="left" ></td> </tr>
<tr>
<td align="left" style="border-bottom:1px solid #f0f0f0;font-size:14px;line-height:30px;color:#0a5b97" ><span style="font-weight:bold;" >DECLARATION
</span></td> 
</tr>
<tr><td align="left" ></td> </tr>
</table>
<table class="item-table" border="0" cellpadding="5" style="font-size:12px;" >
<tbody>
<tr><td>I hereby acknowledge and declare that all the information provided in this Know Your Customer (KYC) form is true and complete and I undertake to inform you of any changes.</td></tr>
<tr><td>I hereby give unconditional and irrevocable written consent to Indus Real Estate, its subsidiaries, agents and authorized staff and any third- party service providers for disclosure, sharing, usage, processing and searching of my information and records as required by UAE Anti Money Laundering and Combatting of Terrorism Laws.</td></tr>
<tr><td>I agree that any duplication and any copy, photocopy, electronic data, or facsimile which have been made as a copy from this original consent by means of photocopying, image scanning, or recording in whatever forms shall be deemed as an evidence of consent with the same effect as its original.</td></tr>
<tr><td>I shall indemnify and hold Indus Real Estate safe from any claims howsoever arising from as a result of such sharing, searching, usage, processing or disclosure of account information and data.</td></tr>
</tbody>
</table>



<table>
<tr><td align="left" ></td> </tr>
<tr>
<td align="left" style="border-bottom:1px solid #f0f0f0;font-size:14px;line-height:30px;" ><span style="font-weight:bold;" >
</span></td> 
</tr>
<tr><td align="left" ></td> </tr>
</table>


<table class="item-table" border="0" cellpadding="5" style="font-size:12px;" >
<tbody>
<tr><td><br><br> Signature: ' . $customer_sign_html . ' </td></tr>
<tr><td> Name : <strong>' . $customer_data['name'] . '</strong> </td></tr>
<tr><td> Date :</td></tr>
</tbody>
</table>


';


    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Ln(10);
    // Set the Y position to the bottom of the page
    $pdf->SetY(-40);


    $imageY = $pdf->getPageHeight() - 30; // Adjust the 50 to your desired margin

    // Set the image file path
    $imagePath = 'images/footer.png';

    // Add the image to the page
    $pdf->Image($imagePath, 0, $imageY, 220);

    $pdf->lastPage();
    $pdf->Output('Receipt_Voucher_ref.pdf', 'I');
}
