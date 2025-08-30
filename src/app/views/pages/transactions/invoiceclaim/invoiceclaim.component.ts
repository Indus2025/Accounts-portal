import { Component, OnInit, Input, Output, EventEmitter } from '@angular/core';
import { Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { MatDialog } from '@angular/material/dialog';
import { AddrecvoucherComponent } from '../addrecvoucher/addrecvoucher.component';


@Component({
    selector: 'app-invoiceclaim',
    templateUrl: './invoiceclaim.component.html',
    styleUrls: ['./invoiceclaim.component.scss']
})
export class InvoiceclaimComponent implements OnInit {

    private sub: Subscription = new Subscription();
    @Input() type: any = 'invoice';
    @Input() id: any;
    @Output() changer: EventEmitter<any> = new EventEmitter();


    claim_list: any = []
    remaining_to_claim: any = 0
    invoiced_amount: any = 0
    invoice_data: any = {}
    VAT_remaining: any = 0
    claimed_amount: any = 0
    remaining_balance: any = 0
    without_VAT_amount: any = 0
    remaining_amount_without_VAT: any = 0
    total_percentage: any = 0
    deleteLoader: boolean = false


    constructor(

        private router: Router,
        private matDialog: MatDialog,
        public read: ReadService

    ) { }

    ngOnInit(): void {


        this.getInvoiceClaims();

    }

    getInvoiceClaims() {
        let sendData = { type: this.type, id: this.id, mode: 'voucher_list' };
        this.read.invoiceData(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {

                    this.claim_list = res.list
                    this.remaining_to_claim = res.remaining_balance
                    this.invoice_data = res.invoice_data
                    this.invoiced_amount = this.invoice_data.invoiced_amount
                    this.VAT_remaining = res.remaining_vat
                    this.claimed_amount = res.claimed_amount
                    this.remaining_balance = res.remaining_balance
                    this.remaining_amount_without_VAT = res.remaining_amount_without_VAT
                    this.total_percentage = res.total_percentage


                }
            }
        });
    }



    addNewClaim() {


        let list_ob = { remaining_to_claim: this.remaining_to_claim, invoice_number: this.invoice_data.invoice_number, invoice_amount: this.invoice_data.invoiced_amount, invoiceID: this.id, ref_number: this.invoice_data.ref_number, invoice_date: this.invoice_data.invoice_date, }
        let list = Array(list_ob);
        let sendData = { list: list, action: 'add', invoiceID: this.id }
        const dialogRef = this.matDialog.open(AddrecvoucherComponent, {
            disableClose: true,
            data: sendData,
            width: '70vw',
            hasBackdrop: false,
            position: { top: 20 + 'px' },
            panelClass: 'regular-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.getInvoiceClaims()
            }
        });


    }

    deleteClaim(id: any) {
        this.deleteLoader = true
        let sendData = { mode: 'delete-reciept-voucher', id: id }
        this.read.invoiceData(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.deleteLoader = false
                    this.getInvoiceClaims()
                    this.changer.emit('success');
                }
            }
        });
    }


    generatePDF(rcptID: any) {
        let URL = this.read.getURLs().base_url + 'plugins/pdf/try/receipt.php?si=false&id=' + rcptID
        window.open(URL, 'New Window', 'width=1000,height=1000,status=no,menubar=no')

    }


    ngOnDestroy() {
        this.sub.unsubscribe();
    }


}
