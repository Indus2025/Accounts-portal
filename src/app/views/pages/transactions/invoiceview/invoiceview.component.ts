import { Component, OnInit, Inject } from '@angular/core';
import { Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { InvoiceComponent } from '../invoice/invoice.component';




@Component({
    selector: 'app-invoiceview',
    templateUrl: './invoiceview.component.html',
    styleUrls: ['./invoiceview.component.scss']
})
export class InvoiceviewComponent implements OnInit {

    private sub: Subscription = new Subscription();
    invoiceID: any = ''
    next_page_reload: any = ''
    invoice_open: boolean = false
    dialogRefInv: any

    constructor(
        private router: Router,
        private route: ActivatedRoute,
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<InvoiceviewComponent>,
        @Inject(MAT_DIALOG_DATA) public input_data: any
    ) {



    }

    ngOnInit(): void {

        if (this.input_data.invoiceID) {
            this.invoiceID = this.input_data.invoiceID
            this.invoiceView()
        }

    }



    detectChange(status: any) {
        if (status == 'success') {
            this.invoiceID = null
            this.invoiceID = this.input_data.invoiceID
            this.next_page_reload = 'success'
        }
    }

    invoiceView() {
        if (!this.invoice_open) {
            this.invoice_open = true
            this.dialogRefInv = this.mdialog.open(InvoiceComponent, {
                disableClose: false,
                hasBackdrop: false,
                data: { invoiceID: this.invoiceID },
                minWidth: '75vh',
                minHeight: '96vh',
                maxWidth: '800px',
                position: { right: 31 + 'vw', bottom: 0 + 'px', },
                closeOnNavigation: true,
                panelClass: 'big-modal'
            });
            this.router.events
                .subscribe(() => {
                    this.dialogRefInv.close();
                });
            this.dialogRefInv.afterClosed().subscribe((result: any) => {
                this.invoice_open = false
                if (result) {
                    if (result.nextpage == 'success') { this.next_page_reload = 'success' }
                }
                this.closeNicely()
            });

        }
    }



    closeNicely() {

        this.selRef.close(this.next_page_reload)
        this.dialogRefInv.close();

    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
