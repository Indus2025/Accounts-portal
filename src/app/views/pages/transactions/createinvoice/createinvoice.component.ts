import { Component, OnInit, Inject } from '@angular/core';
import { FormGroup, FormBuilder, Validators } from '@angular/forms';
import { Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { InvoiceviewComponent } from '../invoiceview/invoiceview.component';



@Component({
    selector: 'app-createinvoice',
    templateUrl: './createinvoice.component.html',
    styleUrls: ['./createinvoice.component.scss']
})
export class CreateinvoiceComponent implements OnInit {

    private sub: Subscription = new Subscription();


    loader: boolean = false
    next_page_reload: any = ''
    invoiceForm: FormGroup;

    submitLoader: boolean = false;
    dealID: any = ''
    current_year: any = new Date().getFullYear();
    nextID: any = ''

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


    constructor(
        private formBuilder: FormBuilder,
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<CreateinvoiceComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any,
        private router: Router,
        public route: ActivatedRoute,
        private matdialog: MatDialog
    ) {


        this.read.checkPermiss('transaction_write')

    }

    ngOnInit(): void {


        this.invoiceForm = this.formBuilder.group({
            user_id: ['', [Validators.required]],
            user_name: [''],
            trn: [''],
            ref: ['', [Validators.required]],
            bank_account: ['63', [Validators.required]],
            invoicing_amount: [0, [Validators.required]],
            invoicing_percentage: [0, [Validators.required]],
            note: [''],
            invoice_address: [''],
            invoice_date: ['', [Validators.required]],
            invoice_type: ['TAX INVOICE']
        });


        this.dealID = this.data.dealID
        this.remaining_to_invoice = this.data.remaining_to_invoice
        this.total_amount = this.data.total_amount
        this.first_party = this.data.first_party
        this.commission_percentage = this.data.commission_percentage
        this.purchase_price = this.data.purchase_price
        this.vat_percentage = this.data.vat_percentage
        this.commission_amount = this.data.commission_amount



        this.final_percentage = ((this.commission_percentage / 100) * (this.remaining_to_invoice / 100)) * 100

        this.calculateAmount(this.remaining_to_invoice)
        this.getAssetData()
        this.getLastInvoiceID({ mode: 'last_invoice_id' })
        this.checkDealParties()


    }




    get UF() { return this.invoiceForm.controls; }
    addSubmit() {


        if (this.invoiceForm.invalid || !this.ref_valid) { return; }
        this.submitLoader = true;

        let i_date_ = ''
        if (this.UF?.['invoice_date'].value) {
            i_date_ = this.read.convertDate(this.UF?.['invoice_date'].value, 'DD/MM/YYYY', 'YYYY-MM-DD')
        }

        let sendData = {
            user_name: this.UF?.['user_name'].value,
            invoice_to: this.UF?.['user_id'].value,
            trn: this.UF?.['trn'].value,
            dealID: this.dealID,
            mode: 'add-invoice',
            invoicing_amount: this.UF?.['invoicing_amount'].value,
            invoice_type: this.UF?.['invoice_type'].value,
            invoice_number: this.UF?.['ref'].value,
            bank_account: this.UF?.['bank_account'].value,
            percentage: this.UF?.['invoicing_percentage'].value,
            note: this.UF?.['note'].value,
            invoice_date: i_date_,
            vat_amount: this.vat_amount,
            invoice_address: this.UF?.['invoice_address'].value,
            vat_percentage: this.vat_percentage,
            total_invoicing_amount: this.total_invoicing_amount
        }

        this.read.updateAnyAPI(sendData).subscribe({
            next: (res) => {
                this.submitLoader = false;
                if (res.id && res.status == 'success') {
                    this.openInvoice(res.id)
                    this.selRef.close('success')
                } else {
                    this.read.alertMe('Error', 'Something went wrong, please reload and try again ', 'error')
                }
            }
        });

    }


    checkInvRef(ref: any) {
        if (ref != '') {
            let sendData = { mode: 'check-ref', ref: ref }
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
        let sendData = { mode: 'deal_parties', dealID: this.dealID }
        this.read.generalReadAPI(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.parties_list = res.list
                    let oth_arr = { name: 'Other', id: 'other' }
                    this.parties_list.push(oth_arr)
                }
            }
        });
    }


    setUser(type: any) {
        let default_trn = type.TRN
        let default_address = type.address_2
        if (type.address_2 && type.address_2 != '') {
            default_address = type.address_2
        }
        if (type.address_1 && type.address_1 != '') {
            default_address = default_address + ' ' + type.address_1
        }
        this.UF?.['trn'].patchValue(default_trn)
        this.UF?.['invoice_address'].patchValue(default_address)
        if (type.id == 'other') {
            this.other_user = true
        } else {
            this.other_user = false
        }
    }

    getLastInvoiceID(send: any) {
        let sendData = send
        this.read.invoiceData(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.nextID = parseInt(res.last_invoice_id) + 1
                    this.setShortName()
                }
            }
        });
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


    setShortName() {
        if (this.nextID != '') {
            this.ref = 'INV-' + this.current_year + '-' + this.nextID
            this.UF?.['ref'].patchValue(this.ref)
            this.checkInvRef(this.ref)
        }
    }

    calculateAmount(percentage: any) {

        this.final_percentage = ((this.commission_percentage / 100) * (parseFloat(percentage) / 100)) * 100
        if (percentage <= this.remaining_to_invoice) {

            this.invoicing_amount = (this.final_percentage * this.purchase_price) / 100
            this.vat_amount = ((this.vat_percentage * this.invoicing_amount) / 100)
            this.UF?.['invoicing_percentage'].patchValue(percentage)
            this.UF?.['invoicing_amount'].patchValue(this.invoicing_amount)
            this.total_invoicing_amount = parseFloat(this.invoicing_amount) + parseFloat(this.vat_amount)
            this.total_invoicing_amount = this.total_invoicing_amount
        } else {
            this.UF?.['invoicing_amount'].reset()
            this.UF?.['invoicing_percentage'].reset()
            this.read.alertMe('Percentage exceed', 'Your are trying to invoicing more than the remaining percentage ', 'error')
        }
    }


    calculatePercent(amount: any) {


        if (this.invoicing_percentage <= this.remaining_to_invoice) {
            this.invoicing_percentage = (amount / this.commission_amount) * 100
            this.vat_amount = ((this.vat_percentage * amount) / 100)
            this.UF?.['invoicing_amount'].patchValue(amount)
            this.UF?.['invoicing_percentage'].patchValue(this.invoicing_percentage)
            this.total_invoicing_amount = parseFloat(amount) + parseFloat(this.vat_amount)
            this.total_invoicing_amount = this.total_invoicing_amount
        } else {
            this.UF?.['invoicing_percentage'].reset()
            this.UF?.['invoicing_amount'].reset()
            this.read.alertMe('Percentage exceed', 'Your are trying to invoicing more than the remaining percentage ', 'error')
        }
    }


    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }




    openInvoice(id: any) {
        let sendData = {
            invoiceID: id
        }
        const dialogRef = this.matdialog.open(InvoiceviewComponent, {
            disableClose: true,
            data: sendData,
            width: '30vw',
            hasBackdrop: false,
            position: { right: 0 + 'px', top: 0 + 'px' },
            panelClass: 'big-modal'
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


    ngOnDestroy() { this.sub.unsubscribe(); }


}
