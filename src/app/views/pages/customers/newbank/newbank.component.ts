import { Component, OnInit, Inject } from '@angular/core';
import { FormGroup, FormBuilder, Validators } from '@angular/forms';
import { Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';




@Component({
    selector: 'app-newbank',
    templateUrl: './newbank.component.html',
    styleUrls: ['./newbank.component.scss']
})
export class NewbankComponent implements OnInit {

    private sub: Subscription = new Subscription();



    id: any = ''
    mode: any = 'add';

    loader: boolean = false
    next_page_reload: any = ''
    addBank: FormGroup;

    submitLoader: boolean = false;
    userID: any = ''
    user_type: any = ''
    bankID: any = ''
    current_data: any = {}
    bank_list: any = [];

    constructor(
        private formBuilder: FormBuilder,
        private router: Router,
        private route: ActivatedRoute,
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<NewbankComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any
    ) {



    }

    ngOnInit(): void {

        this.mode = this.data.mode
        this.userID = this.data.userID
        this.user_type = this.data.user_type
        this.getAssetData();


        if (this.data.current_data) {
            this.current_data = this.data.current_data
            this.bankID = this.current_data.id
        }
        this.addBank = this.formBuilder.group({
            account_number: [this.current_data.account_number, [Validators.required, Validators.minLength(5), Validators.pattern(/^-?(0|[+1-9]\d*)?$/)]],
            account_name: [this.current_data.account_name, [Validators.required, Validators.minLength(3), Validators.maxLength(30)]],
            bank_name: [this.current_data.bank_name, [Validators.required, Validators.minLength(3), Validators.maxLength(30)]],
            branch_name: [this.current_data.branch_name, [Validators.required, Validators.minLength(3), Validators.maxLength(30)]],
            iban_number: [this.current_data.iban_number, [Validators.required, Validators.minLength(3), Validators.maxLength(30)]],
            swift: [this.current_data.swift, [Validators.minLength(3), Validators.maxLength(30)]],
            type_currency_account: [this.current_data.type_currency_account],
            account_type: [this.current_data.account_type]
        });

    }



    get UF() { return this.addBank.controls; }

    addSubmit() {
        if (this.user_type != '' && this.userID != '') {
            if (this.addBank.invalid) { console.log(this.addBank); return; }
            this.submitLoader = true;

            let sendData = {
                bankID: this.bankID, mode: 'add-bank', userID: this.userID, user_type: this.user_type,
                account_number: this.UF?.['account_number'].value, account_name: this.UF?.['account_name'].value, bank_name: this.UF?.['bank_name'].value, branch_name: this.UF?.['branch_name'].value, iban_number: this.UF?.['iban_number'].value, swift: this.UF?.['swift'].value, type_currency_account: this.UF?.['type_currency_account'].value, account_type: this.UF?.['account_type'].value
            }

            this.read.updateAnyAPI(sendData).subscribe({
                complete: () => { },
                next: (res) => {
                    this.submitLoader = false;
                    if (res.status == 'success') {
                        this.read.alertMe('Done', 'data updated succesfully!', 'success')
                        this.selRef.close('success');
                    } else {
                        this.read.alertMe('Error', 'Something went wrong, please reload and try again ', 'error')
                    }
                }
            });
        } else { this.read.alertMe('Error', 'Something went wrong, please reload and try again ', 'error') }
    }



    getAssetData() {
        let fields = new Array('bank_list');
        this.read.assetList(fields)
            .subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.bank_list = res.data_out.bank_list;
                    }
                }
            });
    }




    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
