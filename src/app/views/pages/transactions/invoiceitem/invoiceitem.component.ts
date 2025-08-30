import { Component, OnInit, Inject, ViewChild } from '@angular/core';
import { FormControl, FormGroup, FormBuilder, Validators } from '@angular/forms';
import { Observable, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';




@Component({
    selector: 'app-Invoiceitem',
    templateUrl: './Invoiceitem.component.html',
    styleUrls: ['./Invoiceitem.component.scss']
})
export class InvoiceitemComponent implements OnInit {

    private sub: Subscription = new Subscription();



    id: any = ''
    mode: any = 'add';

    loader: boolean = false
    next_page_reload: any = ''
    invoiceForm: FormGroup;

    submitLoader: boolean = false;
    dealID: any = ''
    invoiceID: any = ''
    current_data: any = {}
    nextID: any = ''
    add_row: boolean = false
    deal_list: any = []
    customer_list: any = []

    constructor(
        private formBuilder: FormBuilder,
        private router: Router,
        private route: ActivatedRoute,
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<InvoiceitemComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any
    ) {




    }

    ngOnInit(): void {

        this.mode = this.data.mode
        this.invoiceID = this.data.invoiceID

        this.getDealList()
        this.searchCustomer('')

        this.invoiceForm = this.formBuilder.group({

            commission_payable: [],
            percentage: [],
            dealID: [],
            purchaser: [],
            invoiceID: [],
            commission_amount: [],
            after_discount: []


        });


    }



    get UF() { return this.invoiceForm.controls; }

    addSubmit() {

        let dataOut = {
            commission_payable: this.UF?.['commission_payable'].value,
            dealID: this.UF?.['dealID'].value,
            percentage: this.UF?.['to'].value,
            purchaser: this.UF?.['purchaser'].value,
            invoiceID: this.UF?.['invoiceID'].value
        }
        this.selRef.close(dataOut)


    }


    getDealList() {
        this.loader = true;
        let sendData = { mode: 'deal_list' };
        this.read.generalReadAPI(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.deal_list = res.deal_list
                }
                this.loader = false;
            }
        });
    }


    searchCustomer(event: any) {
        let search = event;

        let sendData = { key: search, mode: 'search_customer' }
        this.read.generalReadAPI(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.customer_list = res.data;
                }
            }
        });


    }


    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
