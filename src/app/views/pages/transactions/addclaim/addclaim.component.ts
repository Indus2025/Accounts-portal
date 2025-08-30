import { Component, OnInit, Inject } from '@angular/core';
import { FormGroup, FormBuilder, Validators } from '@angular/forms';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { NgbDateStruct } from '@ng-bootstrap/ng-bootstrap';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { GeneralService } from '../../../../_services/general.service';



@Component({
    selector: 'app-addclaim',
    templateUrl: './addclaim.component.html',
    styleUrls: ['./addclaim.component.scss']
})
export class AddclaimComponent implements OnInit {

    private sub: Subscription = new Subscription();
    validationForm1: FormGroup;

    invoiceID: any = ''
    selectedDate: NgbDateStruct;
    next_page_reload: any = ''
    rcv_date: any = '';
    max_date: Date = new Date()
    pay_mode_list: any = []
    inv_status_list: any = []
    invoiced_amount: any = 0
    current_amount: any = 0
    amount_words: any = ''
    amount: any = 0
    pmode_id: any = 'cash'
    external_agent_list: any = []
    external_referral_list: any = []
    customer_list: any = []
    defualt_user_list: any = []
    final_amount: any = 0
    voucher_type_list: any = []
    invoiced_amount_without_VAT: any = 0
    remaining_amount_without_VAT: any = 0
    invoiced_VAT: any = 0
    remaining_vat: any = 0
    remaining_to_claim: any = 0
    addLoader: boolean = false
    other_user: boolean = false

    // new code
    current_vat_percentage: any = 0
    current_vat_amount: any = 0
    total_percentage: any = 0
    remaining_percentage: any = 0
    voucher_type: any = 'deal'
    onlyVAT: boolean = false
    bank_list: any = []

    constructor(
        private formBuilder: FormBuilder,
        private generalService:GeneralService,   
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<AddclaimComponent>,
        @Inject(MAT_DIALOG_DATA) public input_data: any
    ) {



    }

    ngOnInit(): void {

        this.pay_mode_list = this.generalService.paymentModeList();
        this.voucher_type_list = this.generalService.voucherTypeList();
        this.getAssetData();

        this.voucher_type = this.input_data.type ? this.input_data.type : 'deal'

        this.validationForm1 = this.formBuilder.group({
            status: ['', [Validators.required]],
            rcv_percentage: [''],
            rcv_amount: [''],
            bank: [''],
            vat_percentage: [0],
            vat_amount: [0],
            payment_mode: [''],
            rcv_date: [''],
            comment: [''],
            user_type: [''],
            user_id: [''],
            cheque_number: [''],
            cheque_date: [''],
            TT_number: ['']
        });



        if (this.input_data.invoiced_amount && this.voucher_type == 'deal') {
            this.invoiced_amount = this.input_data.invoiced_amount
            this.invoiceID = this.input_data.invoiceID

            this.remaining_to_claim = this.input_data.remaining_to_claim
            this.total_percentage = this.input_data.total_percentage
            this.remaining_percentage = 100;
            if (this.total_percentage > 0) {
                this.remaining_percentage = 100 - parseFloat(this.total_percentage)
            }
            this.invoiced_VAT = this.input_data.invoiced_VAT
            this.invoiced_amount_without_VAT = this.input_data.invoiced_amount_without_VAT
            this.remaining_amount_without_VAT = this.input_data.remaining_amount_without_VAT
            this.remaining_vat = this.input_data.VAT_remaining
            this.current_amount = this.invoiced_amount_without_VAT
            this.form1?.['rcv_percentage'].patchValue(this.remaining_percentage)
            this.form1?.['rcv_amount'].patchValue(this.remaining_amount_without_VAT)
            this.form1?.['vat_amount'].patchValue(this.remaining_vat)
            this.changeVATPercentage(this.invoiced_VAT);
            this.setAmount(this.remaining_amount_without_VAT)



            if (this.remaining_amount_without_VAT == 0 && this.remaining_vat > 0) {
                this.onlyVAT = true
            }

        }
        else if (this.voucher_type == 'general') {

            this.remaining_vat = 10000000000000000000;

        }



    }


    getAssetData() {
        let fields = new Array('external_agent', 'external_referral', 'customer', 'bank_list');
        this.read.assetList(fields)
            .subscribe(res => {
                if (res.status == 'success') {
                    this.external_agent_list = res.data_out.external_agents;
                    this.external_referral_list = res.data_out.external_referral;
                    this.customer_list = res.data_out.customer;
                    this.bank_list = res.data_out.bank_list;
                }
            },
                err => { console.log(err); });
    }




    setStatus(status: any) {
        if (status == 'fully_recieved') {
            this.form1?.['rcv_percentage'].patchValue(100)
            this.form1?.['rcv_amount'].patchValue(this.invoiced_amount)
        } else {
            this.form1?.['rcv_percentage'].reset()
            this.form1?.['rcv_amount'].reset()
        }
    }

    setAmount(amount: any) {
        let partial_amount = parseFloat(amount)
        this.amount = amount
        this.current_amount = amount

        if (amount == 0) {
            this.form1?.['status'].patchValue('pending')
            this.form1?.['rcv_percentage'].patchValue(0)
        }
        else if (partial_amount > 0) {
            let partial_percentage = (partial_amount / this.remaining_amount_without_VAT) * 100
            this.form1?.['rcv_percentage'].patchValue(partial_percentage)
            this.form1?.['status'].patchValue('partially_recieved')
            this.changeVATPercentage(this.form1?.['vat_percentage'].value);
        }
        else if (partial_amount == this.invoiced_amount) {
            this.form1?.['rcv_percentage'].patchValue(100)
            this.form1?.['status'].patchValue('fully_recieved')
            this.changeVATPercentage(this.form1?.['vat_percentage'].value);
        }
        else {
            this.form1?.['rcv_percentage'].reset()
            this.form1?.['status'].reset()
            this.form1?.['rcv_amount'].reset()
            this.form1?.['vat_amount'].reset()
            this.form1?.['vat_percentage'].reset()
        }
    }

    setPercentage(percent_: any) {

        let percent = parseFloat(percent_)
        if (percent == 100) {
            this.form1?.['status'].patchValue('fully_recieved')
            this.form1?.['rcv_amount'].patchValue(this.remaining_amount_without_VAT)
            this.amount = parseFloat(this.remaining_amount_without_VAT)
            this.current_amount = this.amount
            this.changeVATPercentage(this.form1?.['vat_percentage'].value);
        }
        else if (percent < 100 && percent > 0) {


            this.form1?.['status'].patchValue('partially_recieved')
            let partial_amount = ((parseFloat(this.remaining_amount_without_VAT) * percent) / 100)

            this.form1?.['rcv_amount'].patchValue(partial_amount)

            this.current_amount = this.amount
            console.log(this.amount)
            this.amount = partial_amount
            this.changeVATPercentage(parseFloat(this.form1?.['vat_percentage'].value));
        }
        else if (percent == 0) {
            this.form1?.['rcv_amount'].patchValue(0)
            this.form1?.['status'].patchValue('pending')
            this.current_amount = 0
        }
    }


    changeVATPercentage(percentage_: any) {
        let percentage = parseFloat(percentage_)
        if (percentage <= 10 || this.voucher_type == 'general') {

            let cum = this.form1?.['rcv_amount'].value
            let vat_amount = (parseFloat(cum) * (percentage / 100))
            

            if (vat_amount <= this.remaining_vat) {
                this.current_vat_percentage = percentage;
                this.form1?.['vat_amount'].patchValue(vat_amount)
                this.current_vat_amount = vat_amount;
            } else {
                this.form1?.['vat_percentage'].reset()
                this.form1?.['vat_amount'].reset()
            }
        }
    }

    changeVATAmount(amount: any) {
        if (amount >= 0) {
            if (amount <= this.remaining_vat || this.voucher_type == 'general') {
                this.current_vat_amount = amount;
                let partial_percentage = (parseFloat(amount) / this.current_amount) * 100
                this.form1?.['vat_percentage'].patchValue(partial_percentage)
                this.current_vat_percentage = partial_percentage;
            }
            else {
                this.form1?.['vat_percentage'].reset()
                this.form1?.['vat_amount'].reset()
            }
        }
    }

    get form1() {
        return this.validationForm1.controls;
    }



    form1Submit() {

        if (this.validationForm1.dirty) {
            if (this.form1?.['rcv_date'].value != '' && (this.form1?.['rcv_amount'].value > 0 || this.form1?.['vat_amount'].value > 0)) {

                this.addLoader = true


                let date_ = ''
                if (this.form1?.['rcv_date'].value) {
                    date_ = this.read.convertDate(this.form1?.['rcv_date'].value, 'DD/MM/YYYY', 'YYYY-MM-DD')
                }
                let cheq_date_ = ''
                if (this.form1?.['cheque_date'].value) {
                    cheq_date_ = this.read.convertDate(this.form1?.['cheque_date'].value, 'DD/MM/YYYY', 'YYYY-MM-DD')
                }

                let cr_percent = this.form1?.['rcv_percentage'].value
                let final_percentage = cr_percent * this.remaining_percentage / 100



                let sendData = {
                    voucher_type: this.voucher_type,
                    invoiceID: this.invoiceID,
                    mode: 'invoice_claim_add',
                    bank: this.form1?.['bank'].value,
                    payment_mode: this.form1?.['payment_mode'].value,
                    status: this.form1?.['status'].value,
                    comment: this.form1?.['comment'].value,
                    rcv_percentage: final_percentage,
                    rcv_amount: this.form1?.['rcv_amount'].value,
                    vat_percentage: this.form1?.['vat_percentage'].value,
                    vat_amount: this.form1?.['vat_amount'].value,
                    rcv_date: date_,
                    user_type: this.form1?.['user_type'].value,
                    user_id: this.form1?.['user_id'].value,
                    cheque_number: this.form1?.['cheque_number'].value,
                    cheque_date: cheq_date_,
                    TT_number: this.form1?.['TT_number'].value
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


    setDate(event: any) {
        this.rcv_date = event.year + '-' + event.month + '-' + event.day
    }

    setPmode(event: any) {
        this.pmode_id = event.id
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

    syncAmount(current_vat_amount: any, amount: any) {
        let temp = parseFloat(current_vat_amount) + parseFloat(amount)
        return temp.toFixed(3);
    }

    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
