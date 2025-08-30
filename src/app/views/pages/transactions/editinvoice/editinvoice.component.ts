import { Component, OnInit, Inject } from '@angular/core';
import { FormGroup, FormBuilder, Validators } from '@angular/forms';
import { Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';



@Component({
    selector: 'app-editinvoice',
    templateUrl: './editinvoice.component.html',
    styleUrls: ['./editinvoice.component.scss']
})
export class EditinvoiceComponent implements OnInit {

    private sub: Subscription = new Subscription();


    loader: boolean = false
    next_page_reload: any = ''
    invoiceForm: FormGroup;
    submitLoader: boolean = false;
    dealID: any = ''
    invoiceID: any = ''
    total_amount: any = 0
    bank_accounts: any = []
    ref: any = ''
    invoicing_amount: any = 0
    first_party: any = {}
    remaining_to_invoice: any = 0
    invoicing_percentage: any = 0
    commission_percentage: any = 0
    final_percentage: any = 0
    purchase_price: any = 0
    vat_percentage: any = 0
    vat_amount: any = 0
    commission_amount: any = 0
    total_invoicing_amount: any = 0
    ref_valid: boolean = false
    parties_list: any = []
    other_user: boolean = false
    deal_data: any = {}
    invoice_data: any = {}
    user_type: any = ''
    user_id: any = ''

    constructor(
        private formBuilder: FormBuilder,
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<EditinvoiceComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any,
        private router: Router,
        public route: ActivatedRoute
    ) {

        this.read.checkPermiss('invoice_write')


    }

    ngOnInit(): void {



        this.invoice_data = this.data.invoice_data
        this.user_type = this.invoice_data.user_type
        this.user_id = this.invoice_data.user_id
        this.deal_data = this.data.deal_data
        this.dealID = this.invoice_data.dealID
        this.invoiceID = this.invoice_data.id
        this.total_amount = this.deal_data.total_amount
        this.first_party = this.invoice_data.first_party
        this.commission_percentage = this.deal_data.commission_percentage
        this.commission_amount = this.deal_data.commission_amount
        this.purchase_price = this.deal_data.purchase_price
        this.vat_percentage = this.invoice_data.vat_percentage
        this.vat_amount = this.invoice_data.vat_amount
        this.total_invoicing_amount = this.invoice_data.total_amount

        let i_date_ = ''
        if (this.invoice_data.invoice_date) {
            i_date_ = this.read.convertDate(this.invoice_data.invoice_date, 'YYYY-MM-DD', 'DD/MM/YYYY')
        }

        let optional_TRN = '';
        if (this.invoice_data.TRN) {
            optional_TRN = this.invoice_data.TRN
        }


        console.log(this.invoice_data.to_user)
        this.invoiceForm = this.formBuilder.group({
            ref: [this.invoice_data.invoice_number, [Validators.required]],
            trn: [optional_TRN],
            bank_account: [this.invoice_data.bank_account, [Validators.required]],
            invoicing_amount: [this.invoice_data.amount, [Validators.required]],
            invoicing_percentage: [this.invoice_data.percentage, [Validators.required]],
            note: [this.invoice_data.note],
            invoice_date: [i_date_, [Validators.required]],
            invoice_type: [this.invoice_data.invoice_type],
            invoice_address: [this.invoice_data.address],
            user_id: [],
            user_name: []
        });



        this.checkInvRef(this.invoice_data.invoice_number)
        this.getAssetData()
        this.checkDealParties()


    }




    get UF() { return this.invoiceForm.controls; }
    addSubmit() {


        if (this.invoiceForm.invalid) { return; }
        this.submitLoader = true;

        let i_date_ = ''
        if (this.UF?.['invoice_date'].value) {
            i_date_ = this.read.convertDate(this.UF?.['invoice_date'].value, 'DD/MM/YYYY', 'YYYY-MM-DD')
        }

        let sendData = {
            user_name: this.UF?.['user_name'].value,
            user_type: this.user_type,
            invoice_to: this.UF?.['user_id'].value,
            trn: this.UF?.['trn'].value,
            invoiceID: this.invoiceID,
            id: this.invoiceID,
            dealID: this.dealID,
            mode: 'edit-full-invoice-2',
            invoicing_amount: this.UF?.['invoicing_amount'].value,
            invoice_type: this.UF?.['invoice_type'].value,
            invoice_number: this.UF?.['ref'].value,
            bank_account: this.UF?.['bank_account'].value,
            percentage: this.UF?.['invoicing_percentage'].value,
            note: this.UF?.['note'].value,
            invoice_address: this.UF?.['invoice_address'].value,
            invoice_date: i_date_,
            vat_amount: this.vat_amount,
            vat_percentage: this.vat_percentage,
            total_invoicing_amount: this.total_invoicing_amount
        }

        this.read.invoiceData(sendData).subscribe({
            next: (res) => {
                this.submitLoader = false;
                if (res.id && res.status == 'success') {
                    this.selRef.close('success')
                } else {
                    this.read.alertMe('Error', 'Something went wrong, please reload and try again ', 'error')
                }
            }
        });

    }


    checkInvRef(ref: any) {
        if (ref != '') {
            let sendData = { mode: 'check-edit-ref', ref: ref, id: this.invoiceID }
            this.read.invoiceData(sendData).subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        if (res.valid && res.valid == 'YES') {
                            this.ref_valid = true
                        } else {
                            this.ref_valid = false
                        }
                    }
                }
            });
        }
    }

    checkDealParties() {
        let sendData = { mode: 'deal_parties', dealID: this.dealID, type: 'edit', 'invoiceID': this.invoiceID }
        this.read.generalReadAPI(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.parties_list = res.list
                    let oth_arr = { name: 'Other', id: 'other' }
                    this.parties_list.push(oth_arr)
                    this.selectUser()
                }
            }
        });
    }

    selectUser() {
        if (this.user_type == 'other') {
            this.UF?.['user_id'].patchValue(this.user_id)
        }
    }

    setUser(type: any) {

        if (type.id == 'other') {
            this.other_user = true
        } else {
            this.other_user = false
        }
    }

    getAssetData() {
        let fields = new Array('indus_bank_accounts');
        this.read.assetList(fields)
            .subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.bank_accounts = res.data_out.indus_bank_accounts
                    }
                }
            });
    }



    calculateAmount(percentage: any) {

        this.final_percentage = ((this.commission_percentage / 100) * (parseFloat(percentage) / 100)) * 100
        // if (percentage <= this.remaining_to_invoice) {

        this.invoicing_amount = (this.final_percentage * this.purchase_price) / 100
        console.log(this.invoicing_amount, this.final_percentage, this.purchase_price,)
        this.vat_amount = ((this.vat_percentage * this.invoicing_amount) / 100)
        this.UF?.['invoicing_percentage'].patchValue(percentage)
        this.UF?.['invoicing_amount'].patchValue(this.invoicing_amount)
        this.total_invoicing_amount = parseFloat(this.invoicing_amount) + parseFloat(this.vat_amount)
        this.total_invoicing_amount = this.total_invoicing_amount
        // } 
        // else {
        //     this.UF?.['invoicing_amount'].reset()
        //     this.UF?.['invoicing_percentage'].reset()
        //     this.read.alertMe('Percentage exceed', 'Your are trying to invoicing more than the remaining percentage ', 'error')
        // }
    }


    calculatePercent(amount: any) {


        // if (this.invoicing_percentage <= this.remaining_to_invoice) {
        // this.invoicing_percentage = (amount / this.commission_amount) * 100
        // this.vat_amount = ((this.vat_percentage * amount) / 100)
        // this.UF?.['invoicing_amount'].patchValue(amount)
        // this.UF?.['invoicing_percentage'].patchValue(this.invoicing_percentage)
        // this.total_invoicing_amount = parseFloat(amount) + parseFloat(this.vat_amount)
        // this.total_invoicing_amount = this.total_invoicing_amount
        // }

        // else {
        //     this.UF?.['invoicing_percentage'].reset()
        //     this.UF?.['invoicing_amount'].reset()
        //     this.read.alertMe('Percentage exceed', 'Your are trying to invoicing more than the remaining percentage ', 'error')
        // }
    }


    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }


    ngOnDestroy() { this.sub.unsubscribe(); }


}
