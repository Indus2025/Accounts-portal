import { Component, OnInit, Inject } from '@angular/core';
import { Observable, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { DealinvoicesComponent } from '../dealinvoices/dealinvoices.component';
import { EditinvoiceComponent } from '../editinvoice/editinvoice.component';




@Component({
    selector: 'app-invoice',
    templateUrl: './invoice.component.html',
    styleUrls: ['./invoice.component.scss']
})
export class InvoiceComponent implements OnInit {

    private sub: Subscription = new Subscription();



    id: any = ''

    loader: boolean = false
    next_page_reload: any = ''

    dealID: any = ''
    invoiceID: any = ''

    first_party: any = {}
    second_party: any = {}
    deal_data: any = {}
    property: any = ''
    total_amount: any = 0
    invoices_overview: any = {}
    view_invoice_data: any = {}
    deal: any = {}
    window_minimized: boolean = false
    deal_invoices: any = []
    from: any = ''
    indus_bank: any = {}
    signature_mode: boolean = false
    inwords: any = 0
    print_mode: any = false
    final_percentage: any = 0
    invoice_count: any = 0
    invoice_sum: any = 0
    to_user_data: any = {}
    edit_mode: any = ''
    ref_valid: boolean = false
    checkLoader: boolean = false
    saveLoader: boolean = false
    deleteLoader: boolean = false
    optional_TRN: any = '';
    sign_users: any = []
    selected_sign_user: any = { name: 'Abhijith Rajendran', job: 'Accounts & Compliance Assistant',userID:'63eb2fe68d1bc' }

    constructor(
        private router: Router,
        private route: ActivatedRoute,
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<InvoiceComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any
    ) {




    }

    ngOnInit(): void {

        this.from = this.data.from
        this.invoiceID = this.data.invoiceID
        this.viewInvoice(this.invoiceID)


    }





    viewInvoice(id: any) {
        this.loader = true
        let sendData = { mode: 'view_invoice', invoiceID: id }
        this.read.invoiceData(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.loader = false
                    this.deal_data = res.deal_data
                    this.deal = res.deal_data.deal
                    this.indus_bank = res.indus_bank
                    this.dealID = this.deal.id
                    this.second_party = this.deal_data.second_party
                    this.to_user_data = res.to_data
                    this.sign_users = res.sign_users
                    this.deal_invoices = res.deal_invoices
                    this.invoice_count = res.invoice_count
                    this.invoice_sum = res.invoice_sum

                    if (this.deal.building_name) {
                        this.property = this.deal.building_name
                    } if (this.deal.project_name) {
                        this.property = this.deal.project_name
                    }

                    this.view_invoice_data = res.invoice_data
                    this.optional_TRN = this.view_invoice_data.TRN
                    let mms = parseInt(this.view_invoice_data.total_amount)
                    if (this.view_invoice_data.total_amount && typeof mms === 'number') {
                        this.inwords = this.read.convertAmountToWords(mms.toFixed(2))
                    }

                    this.final_percentage = ((parseFloat(this.deal.commission_percentage) / 100) * (parseFloat(this.view_invoice_data.percentage) / 100)) * 100
                    this.final_percentage = this.final_percentage.toFixed(3)
                }
            }
        });
    }




    showInvoices() {

        const dialogRef = this.mdialog.open(DealinvoicesComponent, {
            disableClose: true,
            hasBackdrop: true,
            data: { list: this.deal_invoices },
            width: '500px',
            closeOnNavigation: true,
            position: { left: 45 + 'vw', bottom: 0 + 'px', },
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
        });

    }


    closeNicely() {
        this.selRef.close({ nextpage: this.next_page_reload, minimized: this.window_minimized })
    }

    minimizeWindow() {
        this.window_minimized = !this.window_minimized
    }

    signMode(e: any) {
        this.signature_mode = !this.signature_mode
    }
    printMode(e: any) {
        this.print_mode = !this.print_mode
    }


    editInvoice(mode: any, value: any) {
        if (mode == 'ref_number') {
            this.checkInvRef(value)
        }
        if (mode == 'date') {
            if (value != '') {
                let i_date_ = this.read.convertDate(value, 'DD/MM/YYYY', 'YYYY-MM-DD')
                let send = { mode: 'edit_invoice_data', type: 'date', date: i_date_, id: this.invoiceID }
                this.updateInvoice(send)
            }
        }
    }

    checkInvRef(ref: any) {
        if (ref != '') {
            this.checkLoader = true
            let sendData = { mode: 'check-ref', ref: ref }
            this.read.invoiceData(sendData).subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.checkLoader = false
                        if (res.valid && res.valid == 'YES') {
                            this.ref_valid = true
                            let send = { mode: 'edit_invoice_data', type: 'ref_number', ref: ref, id: this.invoiceID }
                            this.updateInvoice(send)
                        } else {
                            this.ref_valid = false
                            this.read.alertMe('Error', 'Invoice reference number already used ', 'error');
                        }
                    }
                }
            });
        }
    }

    updateInvoice(inv_data: any) {

        this.saveLoader = true
        let sendData = inv_data
        this.read.invoiceData(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.saveLoader = false
                    this.edit_mode = ''
                    this.viewInvoice(this.invoiceID)
                }
            }
        });

    }

    deleteInvoice() {
        this.deleteLoader = true
        let sendData = { mode: 'delete-invoice', invoice: this.invoiceID }
        this.read.invoiceData(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.deleteLoader = false
                    this.next_page_reload = 'success'
                    this.closeNicely()
                }
            }
        });

    }

    editInvoice2() {

        let sendData = { invoice_data: this.view_invoice_data, deal_data: this.deal }
        const dialogRef = this.mdialog.open(EditinvoiceComponent, {
            disableClose: true,
            hasBackdrop: true,
            data: sendData,
            width: '580px',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.next_page_reload = 'success'
                this.closeNicely()
            }
        });
    }

    downloadInvoice() {
        let URL = this.read.getURLs().base_url + 'plugins/pdf/try/invoice.php?si=' + this.signature_mode + '&id=' + this.invoiceID +'&sign_user='+this.selected_sign_user.userID
            window.open(URL, 'New Window', 'width=1000,height=1000,status=no,menubar=no')

    }



    ngOnDestroy() { this.sub.unsubscribe(); }


}
