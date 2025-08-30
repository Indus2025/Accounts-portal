import { Component, OnInit, Inject } from '@angular/core';
import { FormGroup, FormBuilder } from '@angular/forms';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { NgbDateStruct } from '@ng-bootstrap/ng-bootstrap';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { GeneralService } from '../../../../_services/general.service';



@Component({
    selector: 'app-addrecvoucher',
    templateUrl: './addrecvoucher.component.html',
    styleUrls: ['./addrecvoucher.component.scss']
})
export class AddrecvoucherComponent implements OnInit {

    private sub: Subscription = new Subscription();
    validationForm1: FormGroup;

    selectedDate: NgbDateStruct;
    next_page_reload: any = ''
    rcv_date: any = '';
    max_date: Date = new Date()
    pay_mode_list: any = []
    pmode_id: any = 'cash'
    external_agent_list: any = []
    external_referral_list: any = []
    customer_list: any = []
    defualt_user_list: any = []
    external_other_list: any = []
    voucher_type_list: any = []
    addLoader: boolean = false
    other_user: boolean = false
    voucher_type: any = 'deal'
    bank_list: any = []
    // new
    final_amount: any = 0
    inv_list: any = []
    recv_amount: any = 0
    equal_amount: any = 0
    total_rem: any = 0
    equal_percentage: any = 0
    final_percentage: any = 0
    is_tally: boolean = false
    inv_list_bkp: any = []

    action: any = 'add'
    existing_data: any = {}
    cid: any = ''

    edit_mode: any = 'NO'
    edit_inv_list: any = []
    edit_inv_list_bkp: any = []
    errorval: any = null;
    loader: boolean = false
    VATChecked: boolean = true
    invoiceID: any = ''
    voucher_main_row: any = {}
    vat_percentage: any = false


    constructor(
        private formBuilder: FormBuilder,
        public read: ReadService,
        private generalService: GeneralService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<AddrecvoucherComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any
    ) {

        this.pay_mode_list = this.generalService.paymentModeList();
        this.voucher_type_list = this.generalService.voucherTypeList();
        this.voucher_type = this.data.type ? this.data.type : 'deal'
        this.invoiceID = this.data.invoiceID ? this.data.invoiceID : ''
        console.log(this.invoiceID)
    }

    ngOnInit(): void {


        this.getAssetData();
        this.action = this.data.action
        if (this.action && this.action == 'add') {
            this.inv_list = this.data.list
            this.inv_list_bkp = this.data.list
            this.validationForm1 = this.formBuilder.group({
                bank: [''],
                payment_mode: [''],
                total_amount: [''],
                rcv_date: [''],
                comment: [''],
                user_type: [''],
                user_id: [''],
                cheque_number: [''],
                cheque_date: [''],
                TT_number: [''],
                vat: [this.VATChecked]
            });
        } else if (this.action == 'edit') {
            this.is_tally = true
            this.existing_data = this.data.existing_data
            console.log(this.existing_data)
            this.cid = this.existing_data.id
            this.getItemList()
            this.setPmode(this.existing_data.payment_mode)
            this.recv_amount = this.existing_data.total_amount

            let paydate = this.read.convertDate(this.existing_data.payment_date, 'YYYY-MM-DD', 'DD/MM/YYYY')
            let cheque_date = this.read.convertDate(this.existing_data.cheque_date, 'YYYY-MM-DD', 'DD/MM/YYYY')

            this.validationForm1 = this.formBuilder.group({
                bank: [this.existing_data.bank],
                payment_mode: [this.existing_data.payment_mode],
                total_amount: [this.existing_data.total_amount],
                rcv_date: [paydate],
                comment: [this.existing_data.comment],
                user_type: [this.existing_data.user_type],
                user_id: [this.existing_data.user_data.id],
                cheque_number: [this.existing_data.cheque_number],
                cheque_date: [cheque_date],
                vat: [this.existing_data.vat],
                TT_number: [this.existing_data.TT_number]
            });



            if (this.existing_data.user_type == 'other') {
                this.form1?.['user_id'].patchValue(this.existing_data.user_data.name)
            }

        }


    }


    getAssetData() {
        this.loader = true
        let fields = new Array('external_agent', 'external_referral', 'customer', 'bank_list', 'external_other');
        this.read.assetList(fields).subscribe({
            complete: () => { },
            next: (res) => {
                this.external_agent_list = res.data_out.external_agents;
                this.external_referral_list = res.data_out.external_referral;
                this.external_other_list = res.data_out.external_other;
                this.customer_list = res.data_out.customer;
                this.bank_list = res.data_out.bank_list;
                this.setCtype(this.existing_data.user_type)
                this.loader = false
            }
        });

    }


    loopThru() {
        let full: any = []
        let temp = {}
        this.inv_list.forEach((element: any) => {
            temp = {
                invoiceID: element.invoiceID, invoice_number: element.invoice_number, ref_number: element.ref_number, invoice_date: element.invoice_date, invoice_amount: element.invoice_amount, remaining_to_claim: element.remaining_to_claim, claiming_now: 0, claiming_now_percentage: 0, voucher_percentage: 0
            }
            full.push(temp)
        });
        this.inv_list = full
    }


    delete(id: any) {
        let afterdel = this.inv_list.filter((person: { invoiceID: any; }) => person.invoiceID !== id);
        this.inv_list = afterdel
        this.syncLatest()
    }
    get form1() {
        return this.validationForm1.controls;
    }


    form1Submit() {

        // if (this.validationForm1.dirty  ) {
        if (this.form1?.['rcv_date'].value != '') {
            this.addLoader = true

            let date_ = ''
            if (this.form1?.['rcv_date'].value) {
                date_ = this.read.convertDate(this.form1?.['rcv_date'].value, 'DD/MM/YYYY', 'YYYY-MM-DD')
            }
            let cheq_date_ = ''
            if (this.form1?.['cheque_date'].value) {
                cheq_date_ = this.read.convertDate(this.form1?.['cheque_date'].value, 'DD/MM/YYYY', 'YYYY-MM-DD')
            }
            let mode = 'reciept_voucher_add'
            let c_id = '';
            let now_user = this.form1?.['user_id'].value
            if (this.action && this.action == 'edit') {
                c_id = this.cid
                mode = 'reciept_voucher_edit'
                now_user = this.existing_data.user_data.id

            }
            let sendData = {
                mode: mode,
                id: c_id,
                voucher_type: this.voucher_type,
                total_amount: this.form1?.['total_amount'].value,
                bank: this.form1?.['bank'].value,
                payment_mode: this.form1?.['payment_mode'].value,
                comment: this.form1?.['comment'].value,
                rcv_date: date_,
                user_type: this.form1?.['user_type'].value,
                user_id: this.form1?.['user_id'].value,
                cheque_number: this.form1?.['cheque_number'].value,
                cheque_date: cheq_date_,
                TT_number: this.form1?.['TT_number'].value,
                vat: this.form1?.['vat'].value,
                loop: this.inv_list,
                invoiceID: this.invoiceID
            }

            this.read.updateAnyAPI(sendData).subscribe({
                complete: () => { },
                next: (res) => {
                    this.addLoader = false
                    if (res.status == 'success') {
                        this.next_page_reload = 'success'
                        this.selRef.close(this.next_page_reload)
                    }
                }
            });
            // }


        }
    }

    setDate(event: any) {
        this.rcv_date = event.year + '-' + event.month + '-' + event.day
    }

    setPmode(event: any) {
        this.pmode_id = event
    }

    setCtype(event: any) {
        if (event == 'customer') {
            this.defualt_user_list = this.customer_list
            this.other_user = false
        }
        else if (event == 'agent') {
            this.defualt_user_list = this.external_agent_list
            this.other_user = false
        }
        else if (event == 'referral') {
            this.defualt_user_list = this.external_referral_list
            this.other_user = false
        } else if (event == 'other') {
            this.other_user = true
        }
    }


    //  ======= Calculation begin here =======



    setRecAmount(amount: any) {
        this.recv_amount = amount
        if (this.inv_list.length) {
            this.loopThru()
        }
    }


    calculateAmount(percentage: any, row: any) {

        let new_amount = this.recv_amount * (parseFloat(percentage) / 100)
        let remaining_cleaned = row.remaining_to_claim.toFixed(2)
        if (new_amount <= remaining_cleaned && percentage <= 100) {
            this.errorval = null
            row.claiming_now = new_amount
            row.claiming_now_percentage = percentage
            let new_voucher_percent = ((new_amount / row.invoice_amount) * 100).toFixed(2)
            row.voucher_percentage = new_voucher_percent
            this.inv_list[row.id]
            this.syncLatest()
        } else {
            this.errorval = 'Entered amount is greater than remaining against invoice '
            row.claiming_now = new_amount = 0
            row.claiming_now_percentage = 0
            this.final_percentage = 0
            this.final_amount = 0
        }
    }


    calculatePercentage(amount: any, row: any) {
        let new_percent = (amount / this.recv_amount) * 100
        let new_voucher_percent = ((amount / row.invoice_amount) * 100).toFixed(2)
        row.claiming_now = amount
        row.claiming_now_percentage = new_percent
        row.voucher_percentage = new_voucher_percent
        this.inv_list[row.id]
        this.syncLatest()
    }

    syncLatest() {
        this.final_amount = 0
        this.final_percentage = 0
        this.inv_list.forEach((element: any) => {
            this.final_amount = parseFloat(this.final_amount) + parseFloat(element.claiming_now)
            this.final_percentage = parseFloat(this.final_percentage) + parseFloat(element.claiming_now_percentage)
        });
        if (this.final_percentage == 100 && this.final_amount == this.recv_amount) {
            this.is_tally = true
        } else {
            this.is_tally = false
        }

    }

    //  ======= Calculation end here =======

    getItemList() {
        let sendData = { mode: 'get-rec-item-list', id: this.cid }
        this.read.invoiceData(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                this.addLoader = false
                if (res.status == 'success') {
                    this.edit_inv_list = res.list
                    this.edit_inv_list_bkp = res.list
                    this.inv_list = this.edit_inv_list_bkp
                    this.voucher_main_row = res.voucher_main_row
                    if (this.voucher_main_row.vat_percentage == 5) {
                        this.vat_percentage == true
                    } else {
                        this.vat_percentage = false
                    }
                }
            }
        });
    }

    edit() {
        this.is_tally = false
        this.edit_mode = 'YES'
        this.inv_list = this.edit_inv_list
        this.inv_list_bkp = this.edit_inv_list_bkp
        this.setRecAmount(this.existing_data.total_amount)
    }

    backMode() {
        this.edit_mode = 'NO'
        this.inv_list = []
        this.inv_list_bkp = []
    }

    clearAll() {
        this.inv_list = this.inv_list_bkp
        this.validationForm1.reset()
        this.syncLatest()
    }

    setVAT(event: Event): void {
        this.VATChecked = (event.target as HTMLInputElement).checked;

    }

    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }


    ngOnDestroy() { this.sub.unsubscribe(); }


}
