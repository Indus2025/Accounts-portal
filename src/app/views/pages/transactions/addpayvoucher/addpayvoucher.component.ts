import { Component, OnInit, Inject } from '@angular/core';
import { FormGroup, FormBuilder } from '@angular/forms';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { NgbDateStruct } from '@ng-bootstrap/ng-bootstrap';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { GeneralService } from '../../../../_services/general.service';



@Component({
    selector: 'app-addpayvoucher',
    templateUrl: './addpayvoucher.component.html',
    styleUrls: ['./addpayvoucher.component.scss']
})
export class AddpayvoucherComponent implements OnInit {

    private sub: Subscription = new Subscription();
    validationForm1: FormGroup;

    selectedDate: NgbDateStruct;
    next_page_reload: any = ''
    pay_date: any = '';
    max_date: Date = new Date()
    pay_mode_list: any = []
    external_agent_list: any = []
    external_referral_list: any = []
    customer_list: any = []
    defualt_user_list: any = []
    pmode_id: any = 'cash';
    bank_list: any = []
    addLoader: boolean = false
    dealID: any = ''
    category: any = ''
    type: any = ''
    payID: any = '';
    dfeault_amount: any = 0
    type_of_pay: any = ''
    already_paid: any = [];
    internal_external: any = ''
    pay_data_total: any = {}
    pay_data_total_amount: any = 0;
    pay_data_total_amount_balance: any = 0
    internal_agent_list: any = []
    external_other_list: any = []
    next_ref: any = ''
    recon_date: any = ''
    action: any = 'add'
    edit_data: any = {}
    id: any = '';

    constructor(
        private formBuilder: FormBuilder,
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<AddpayvoucherComponent>,
        @Inject(MAT_DIALOG_DATA) public input_data: any,
        private generalService: GeneralService
    ) {


        this.payID = this.input_data.payID
        this.dealID = this.input_data.id
        this.category = this.input_data.category
        this.type_of_pay = this.input_data.type_of_pay
        this.internal_external = this.input_data.internal_external

    }

    ngOnInit(): void {

        this.pay_mode_list = this.generalService.paymentModeList();
        this.getAssetData();
        this.getVouchers();

        this.validationForm1 = this.formBuilder.group({
            ref: [''],
            bank: [''],
            pay_amount: [this.dfeault_amount],
            payment_mode: [''],
            pay_date: [''],
            comment: [''],
            user_type: [''],
            user_id: [''],
            paid_by: [''],
            cheque_number: [''],
            cheque_date: [''],
            TT_number: [''],
            cheque_name: [''],
            reconciliation: ['']
        });



    }


    getAssetData() {
        let fields = new Array('external_agent', 'external_referral', 'customer', 'bank_list', 'internal_agent', 'external_other');
        this.read.assetList(fields)
            .subscribe(res => {
                if (res.status == 'success') {
                    this.external_agent_list = res.data_out.external_agents;
                    this.internal_agent_list = res.data_out.internal_agent;
                    this.external_referral_list = res.data_out.external_referral;
                    this.external_other_list = res.data_out.external_other;
                    this.customer_list = res.data_out.customer;
                    this.bank_list = res.data_out.bank_list;
                }
            },
                err => { console.log(err); });
    }


    getVouchers() {
        let sendData = { mode: 'check_payment_voucher', dealID: this.dealID, type_of_pay: this.type_of_pay, payID: this.payID }
        this.read.generalReadAPI(sendData).subscribe({
            complete: () => { },
            next: res => {
                if (res.status == 'success') {
                    this.already_paid = res.pay_data
                    this.dfeault_amount = res.default_amount
                    this.next_ref = res.next_ref
                    this.form1?.['ref'].patchValue(this.next_ref)
                    this.pay_data_total = res.pay_data_total
                    this.pay_data_total_amount = this.pay_data_total.total ? parseFloat(this.pay_data_total.total) : 0
                    this.pay_data_total_amount_balance = parseFloat(this.dfeault_amount) - parseFloat(this.pay_data_total_amount)
                    this.form1?.['pay_amount'].patchValue(this.pay_data_total_amount_balance)
                }
            }
        });
    }


    get form1() {
        return this.validationForm1.controls;
    }



    form1Submit() {

        if (this.validationForm1.dirty) {
            if (this.form1?.['pay_date'].value != '' && this.form1?.['pay_amount'].value > 0) {

                this.addLoader = true
                let date_ = ''
                if (this.form1?.['pay_date'].value) {
                    date_ = this.read.convertDate(this.form1?.['pay_date'].value, 'DD/MM/YYYY', 'YYYY-MM-DD')
                }
                let cheq_date_ = ''
                if (this.form1?.['cheque_date'].value) {
                    cheq_date_ = this.read.convertDate(this.form1?.['cheque_date'].value, 'DD/MM/YYYY', 'YYYY-MM-DD')
                }
                let reconciliation_ = ''
                if (this.form1?.['reconciliation'].value) {
                reconciliation_ = this.read.convertDate(this.form1?.['reconciliation'].value, 'DD/MM/YYYY', 'YYYY-MM-DD')
                }

                let sendData = {
                    id: this.id,
                    action: this.action,
                    ref: this.form1?.['ref'].value,
                    payID: this.payID,
                    internal_external: this.internal_external,
                    type_of_pay: this.type_of_pay,
                    mode: 'add-payment-voucher',
                    bank: this.form1?.['bank'].value,
                    payment_mode: this.form1?.['payment_mode'].value,
                    comment: this.form1?.['comment'].value,
                    pay_amount: this.form1?.['pay_amount'].value,
                    pay_date: date_,
                    user_type: this.form1?.['user_type'].value,
                    user_id: this.form1?.['user_id'].value,
                    cheque_number: this.form1?.['cheque_number'].value,
                    cheque_name: this.form1?.['cheque_name'].value,
                    cheque_date: cheq_date_,
                    TT_number: this.form1?.['TT_number'].value,
                    category: this.category,
                    dealID: this.dealID,
                    paid_by: this.form1?.['paid_by'].value,
                    reconciliation: reconciliation_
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
            }
        }

    }

    openPaid(data: any) {


        this.action = 'edit';
        this.edit_data = data
        this.id = this.edit_data.id
        this.setCtype(this.edit_data.user_type)
        this.setPmode(this.edit_data.payment_mode)
        let date_ = ''
        if (this.edit_data.payment_date) {
            date_ = this.read.convertDate(this.edit_data.payment_date, 'YYYY-MM-DD', 'DD/MM/YYYY')
        }
        let cheq_date_ = ''
        if (this.edit_data.cheque_date) {
            cheq_date_ = this.read.convertDate(this.edit_data.cheque_date, 'YYYY-MM-DD', 'DD/MM/YYYY')
        }
        let reconciliation_ = ''
        if (this.edit_data.reconciliation) {
            reconciliation_ = this.read.convertDate(this.edit_data.reconciliation, 'YYYY-MM-DD', 'DD/MM/YYYY')
        }

        this.validationForm1 = this.formBuilder.group({
            ref: [this.edit_data.ref],
            bank: [this.edit_data.bank],
            pay_amount: [this.edit_data.total_amount],
            payment_mode: [this.edit_data.payment_mode],
            pay_date: [date_],
            comment: [this.edit_data.comment],
            user_type: [this.edit_data.user_type],
            user_id: [this.edit_data.user_id],
            paid_by: [this.edit_data.paid_by],
            cheque_number: [this.edit_data.cheque_number],
            cheque_date: [cheq_date_],
            TT_number: [this.edit_data.TT_number],
            cheque_name: [this.edit_data.cheque_name],
            reconciliation: [reconciliation_]
        });
    }

    deletePay(id: any) {
        if (id != '') {
            let sendData = { mode: 'delete-payment-voucher', id: id }
            this.read.updateAnyAPI(sendData).subscribe({
                complete: () => { },
                next: (res) => {
                    this.addLoader = false
                    if (res.status == 'success') {
                        this.already_paid = this.already_paid.filter((person: { id: any; }) => person.id !== id);
                        this.getVouchers();
                        this.next_page_reload = 'success'
                    }
                }
            });
        }
    }


    setPmode(event: any) {
        this.pmode_id = event
    }

    setCtype(event: any) {
        if (event == 'customer') {
            this.defualt_user_list = this.customer_list
        }
        else if (event == 'agent') {
            this.defualt_user_list = this.external_agent_list
        }
        else if (event == 'internal_agent') {
            this.defualt_user_list = this.internal_agent_list
        }
        else if (event == 'referral') {
            this.defualt_user_list = this.external_referral_list
        }
        else if (event == 'other') {
            this.defualt_user_list = this.external_other_list
        }
    }

    clearForm() {
        this.id = null
        this.action = 'add';
        this.validationForm1.reset();
        this.form1?.['pay_amount'].patchValue(this.pay_data_total_amount_balance)
        this.form1?.['ref'].patchValue(this.next_ref)
    }


    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
