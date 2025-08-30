import { Component, OnInit, Inject } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialog, MatDialogRef } from '@angular/material/dialog';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { GeneralService } from '../../../../_services/general.service';
import { NewcustomerComponent } from '../../customers/newcustomer/newcustomer.component';
import { Router } from '@angular/router';
import { Validators, FormBuilder, FormGroup } from '@angular/forms';
import { ViewdealComponent } from '../viewdeal/viewdeal.component';

@Component({
    selector: 'app-convertdeal',
    templateUrl: './convertdeal.component.html',
    styleUrls: ['./convertdeal.component.scss']
})
export class ConvertdealComponent implements OnInit {

    private sub: Subscription = new Subscription();
    validationForm2: FormGroup;
    id: any = '';
    loader: boolean = false;
    validityLoader: boolean = false
    cdf_data: any = {};
    next_page_reloader: any = ''
    contact_check: any = false
    existing_user: any = []
    confirm_customer: boolean = false
    first_party: any = null
    second_party: any = null
    type: any = 'APP-INCOMPLETE'
    cdf_current_status: any = ''
    stage: any = 'party-data'
    CU: any = {}
    saveloader: boolean = false;
    category_array: any = []
    use_array: any = [{ title: 'Commercial', slug: 'commercial' }, { title: 'Residential', slug: 'residential' }]
    commission_type_array: any = [{ value: 'direct', title: 'Direct' }, { value: 'shared', title: 'Shared' }]
    category_selected: any = ''
    p_type_list: any = []
    community_list: any = []
    developer_list: any = []
    actual_commission_percentage: any = 0
    actual_commission_amount: any = 0
    vat_percentage: any = 0
    vat_amount: any = 0
    total_amount: any = 0
    property_price: any = 0
    dealID: any = null

    constructor(
        @Inject(MAT_DIALOG_DATA) public data: any,
        private dialogRef: MatDialogRef<ConvertdealComponent>,
        private matDialog: MatDialog,
        private router: Router,
        public readService: ReadService,
        public generalService: GeneralService,
        private formBuilder: FormBuilder
    ) {


    }

    ngOnInit(): void {


        if (this.data.id && this.data.id != '') {
            this.id = this.data.id;
            this.type = this.data.type;
            if (this.type == 'view-form') { this.stage = 'sharing-data' }
            this.cdf_data = this.data.cdf_data;
            this.cdf_current_status = this.cdf_data.status;
            this.property_price = this.cdf_data.purchase_price;
            if (this.cdf_data.dealID) {
                this.dealID = this.cdf_data.dealID
            }
            this.actual_commission_percentage = this.cdf_data.commission_percentage
            this.actual_commission_amount = this.cdf_data.commission_amount
            this.validateDetails(this.id)


            this.p_type_list = this.generalService.getTypeListJSON();


            this.validationForm2 = this.formBuilder.group({
                branch: [''],
                property_type: [this.cdf_data.property_type, [Validators.required]],
                maid_room: [''],
                category: [this.cdf_data.category, [Validators.required]],
                unit_number: [''],
                usage: [''],
                community: [''],
                location: [this.cdf_data.location, [Validators.required]],
                size: ['', [Validators.minLength(2), Validators.maxLength(19)]],
                size_unit: ['sqft'],
                building_name: [''],
                developer: [''],
                building_number: [''],
                contract_start_date: [''],
                premise_number: [''],
                security_deposit: [''],
                contract_end_date: [''],
                plot_number: [''],
                project: [''],
                bedroom: [''],
                deal_date: [''],
                property_price: [this.property_price],
                actual_commission: [this.actual_commission_percentage],
                actual_commission_amount: [this.actual_commission_amount],
                vat: [''],
                payment_mode: [''],
                vat_amount: [''],
                total_amount: [{ value: 0, disabled: false }],
                commission_type: ['']

            });

        }


    }



    validateDetails(cdfID: any) {
        this.validityLoader = true
        let sendData = { id: cdfID, mode: 'validate-cdf' }
        this.readService.accessCDFData(sendData).subscribe({
            complete: () => { this.validityLoader = false },
            next: res => {
                this.validityLoader = false;
                if (res.status == 'success') {
                    this.CU = res.CU
                    this.contact_check = res.contact_check
                    this.existing_user = res.existing_user
                }
            }
        });
    }

    addCustomer() {

        let prefill_data = { name: this.cdf_data.name, phone: this.cdf_data.phone, email: this.cdf_data.email, customer_type: 'individual' }
        let sendData = { prefill: prefill_data, parent_where: 'cdf' }
        const dialogRef = this.matDialog.open(NewcustomerComponent, {
            disableClose: true,
            data: sendData,
            width: '65vw',
            closeOnNavigation: true,
            panelClass: 'big-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result.id) {
                this.validateDetails(this.id)
                this.selectCustomer(result.id)
                this.confirm_customer = true
            }
        });

    }

    selectCustomer(id: any) {
        this.confirm_customer = true
        this.second_party = id
    }

    setUserPick(party: any, id: any) {
        if (party == 'second') {
            this.second_party = id
        }
        if (party == 'first') {
            this.first_party = id.id
        }
    }

    proceedParty() {
        this.stage = 'deal-data'
    }


    categorySet(event: any) {
        this.category_selected = event.id
    }

    // finance Calculation

    setPrice(event: { target: { value: any; }; }) {
        let myString = this.readService.convertBack(event.target.value);
        this.property_price = myString
        this.calculateActualComm(this.actual_commission_percentage)
    }

    calculateActualCommPercentage(event: any) {
        if (this.property_price > 0) {
            let amount = event
            if (amount > 0) {
                let percentage = ((amount / this.property_price) * 100)
                this.actual_commission_percentage = parseFloat(percentage.toFixed(10));
                this.actual_commission_amount = amount;
                this.calculateVAT(this.vat_percentage)
                this.vat_percentage = parseFloat(this.vat_percentage).toFixed(10)
            } else { this.actual_commission_percentage = 0; this.total_amount = 0; this.vat_percentage = 0; this.vat_amount = 0; }
        } else { this.actual_commission_percentage = 0; this.total_amount = 0; this.vat_percentage = 0; this.vat_amount = 0; }

    }

    calculateActualComm(event: any) {
        if (this.property_price > 0) {
            let percentage = event
            if (percentage > 0) {
                this.actual_commission_percentage = percentage;
                this.actual_commission_amount = ((percentage * this.property_price) / 100)
                let amt = this.actual_commission_amount
                this.calculateActualCommPercentage(amt);
                if (this.vat_percentage > 0) {
                    this.calculateVAT(this.vat_percentage)
                }
            } else {
                this.total_amount = 0;
                this.actual_commission_percentage = 0
                this.actual_commission_amount = 0
            }
        } else {
            this.total_amount = 0;
            this.actual_commission_amount = 0
            this.actual_commission_percentage = 0
        }
    }

    calculateVATPercentage(event: any) {
        if (this.property_price > 0) {
            let amount = event
            let percentage = ((amount / this.actual_commission_amount) * 100)
            this.vat_percentage = percentage
            this.vat_amount = amount
        }
    }

    calculateVAT(event: any) {
        if (this.property_price > 0) {
            let percentage = event
            this.vat_percentage = percentage
            this.vat_amount = ((percentage * this.actual_commission_amount) / 100)
            this.total_amount = parseFloat(this.vat_amount) + parseFloat(this.actual_commission_amount)
            this.total_amount = this.total_amount.toFixed(10)
        }
    }

    get form2() {
        return this.validationForm2.controls;
    }

    form2Submit() {
        if (this.CU.type == 'AD' || this.CU.type == 'AC') {

            if (this.validationForm2.invalid) {
                this.readService.alertMe('Error', 'Mandatory data missing', 'error');
                return;
            }
            let date = '';
            if (this.form2?.['deal_date']) {
                let date_ = this.form2?.['deal_date'].value
                date = this.readService.convertDate(date_, 'DD/MM/YYYY', 'YYYY-MM-DD')
            }
            let c_s_date = '';
            if (this.form2?.['contract_start_date']) {
                let c_s_date_ = this.form2?.['contract_start_date'].value
                c_s_date = this.readService.convertDate(c_s_date_, 'DD/MM/YYYY', 'YYYY-MM-DD')
            }
            let c_e_date = '';
            if (this.form2?.['contract_end_date']) {
                let c_e_date_ = this.form2?.['contract_end_date'].value
                c_e_date = this.readService.convertDate(c_e_date_, 'DD/MM/YYYY', 'YYYY-MM-DD')
            }

            this.saveloader = true
            let sendData = {
                cdfID: this.id,
                branch: this.form2?.['branch'].value,
                lms_id: this.cdf_data.leadID,
                premise_number: this.form2?.['premise_number'].value,
                source: 'LMS',
                property_type: this.form2?.['property_type'].value,
                maid_room: this.form2?.['maid_room'].value,
                category: this.form2?.['category'].value,
                unit_number: this.form2?.['unit_number'].value,
                usage: this.form2?.['usage'].value,
                location: this.form2?.['location'].value,
                contract_start_date: c_s_date,
                contract_end_date: c_e_date,
                project: this.form2?.['project'].value,
                payment_mode: this.form2?.['payment_mode'].value,
                security_deposit: this.form2?.['security_deposit'].value,
                community: this.form2?.['community'].value,
                size_unit: this.form2?.['size_unit'].value,
                size: this.form2?.['size'].value,
                building_name: this.form2?.['building_name'].value,
                developer: this.form2?.['developer'].value,
                building_number: this.form2?.['building_number'].value,
                plot_number: this.form2?.['plot_number'].value,
                bedroom: this.form2?.['bedroom'].value,
                deal_date: date,
                mode: 'convert-cdf',
                cdf_status: this.type,
                purchase_price: this.form2?.['property_price'].value,
                commission_percentage: this.actual_commission_percentage,
                commission_amount: this.actual_commission_amount,
                VAT_percentage: this.vat_percentage,
                VAT_amount: this.vat_amount,
                commission_type: this.form2?.['commission_type'].value,
                first_party: this.first_party, second_party: this.second_party
            }
            this.readService.accessCDFData(sendData).subscribe({
                complete: () => { this.saveloader = false },
                next: (res) => {
                    this.saveloader = false
                    if (res.status == 'success') {
                        this.stage = 'sharing-data'

                    }
                }
            });
        }
        else {
            this.readService.alertMe('Access Denied', 'You dont have permission. Please contact accouts department', 'error')
        }
    }



    viewDeal() {
        if (this.cdf_data.dealID) {
            const dialogRef = this.matDialog.open(ViewdealComponent, {
                disableClose: false,
                data: { id: this.dealID },
                minWidth: '80vw',
                hasBackdrop: true,
                closeOnNavigation: true,
                panelClass: 'normal-modal'
            });
            this.router.events
                .subscribe(() => {
                    dialogRef.close();
                });
            dialogRef.afterClosed().subscribe(result => {
                if (result == 'success') {
                }
            });
        }
    }




    manualDismiss() {
        this.dialogRef.close(this.next_page_reloader);
    }



    ngOnDestroy() {
        this.sub.unsubscribe();
    }

}
