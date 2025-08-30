import { Component, OnInit, Inject, ViewChild } from '@angular/core';
import { FormGroup, FormBuilder, Validators } from '@angular/forms';
import { Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { NgbDateStruct } from '@ng-bootstrap/ng-bootstrap';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';



@Component({
    selector: 'app-addchequerequest',
    templateUrl: './addchequerequest.component.html',
    styleUrls: ['./addchequerequest.component.scss']
})
export class AddchequerequestComponent implements OnInit {


    validationForm1: FormGroup;
    private sub: Subscription = new Subscription();
    loader: boolean = false
    next_page_reload: any = ''
    today: Date = new Date();

    external_agent_list: any = []
    external_referral_list: any = []
    customer_list: any = []
    bank_list: any = []
    defualt_user_list: any = ''
    other_user: boolean = false
    CU: any = {}
    stage: any = 1
    id: any = ''
    doc_reloader: any = ''
    addLoader: any = false
    new_amount_row: boolean = false
    cheque_list: any = []


    constructor(
        private formBuilder: FormBuilder,
        private router: Router,
        private route: ActivatedRoute,
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<AddchequerequestComponent>,
        @Inject(MAT_DIALOG_DATA) public input_data: any

    ) { }

    ngOnInit(): void {

        this.getAssetData();


        this.validationForm1 = this.formBuilder.group({
            type: ['general', [Validators.required]],
            amount: [''],
            request_note: [''],
            user_type: [''],
            user_id: ['']
        });



    }


    getAssetData() {
        this.loader = true
        let fields = new Array('external_agent', 'external_referral', 'customer', 'bank_list');
        this.read.assetList(fields)
            .subscribe({
                next: (res) => {
                    this.loader = false
                    if (res.status == 'success') {
                        this.external_agent_list = res.data_out.external_agents;
                        this.external_referral_list = res.data_out.external_referral;
                        this.customer_list = res.data_out.customer;
                        this.bank_list = res.data_out.bank_list;
                        this.CU = res.CU
                    }
                }
            });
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
        }
        else if (event == 'other') {
            this.other_user = true
        }
    }


    get form1() {
        return this.validationForm1.controls;
    }


    form1Submit() {

        if (this.validationForm1.dirty) {
            this.addLoader = true
            let sendData = {
                mode: 'add_cheque_request',
                amount: this.getTotalAmount(),
                type: 'general',
                request_note: this.form1?.['request_note'].value,
                user_type: this.form1?.['user_type'].value,
                user_id: this.form1?.['user_id'].value,
                cheque_list: this.cheque_list
            }
            console.log(sendData);
            this.read.updateAnyAPI(sendData).subscribe({
                complete: () => { },
                next: (res) => {
                    this.addLoader = false
                    if (res.status == 'success') {
                        this.stage = 2
                        this.id = res.id
                        this.next_page_reload = 'success'
                        // this.selRef.close(this.next_page_reload)
                    }
                }
            });
        }
    }

    addtoList(date: any, amount: any) {
        if (date && amount) {
            this.cheque_list.push({
                date: date,
                amount: amount
            });
            this.new_amount_row = false
        }
    }

    clearItem(index: any) {
        this.cheque_list.splice(index, 1);
    }

    docCheck(event: any) {
        if (event == 'success') {
            this.doc_reloader = Date.now()
        }
    }


    addNewRow() {
        this.new_amount_row = !this.new_amount_row
    }

    getTotalAmount(): number {
        return this.cheque_list.reduce((sum: number, item: { amount: string; }) => {
            const amt = parseFloat(item.amount);
            return sum + (isNaN(amt) ? 0 : amt);
        }, 0);
    }

    manualDismiss() {
        this.selRef.close(this.next_page_reload);
    }

    ngOnDestroy() {
        this.sub.unsubscribe();
    }



}
