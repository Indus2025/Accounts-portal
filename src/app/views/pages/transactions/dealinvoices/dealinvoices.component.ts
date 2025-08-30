import { Component, OnInit, Inject } from '@angular/core';
import { Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { InvoiceComponent } from '../invoice/invoice.component';




@Component({
    selector: 'app-dealinvoices',
    templateUrl: './dealinvoices.component.html',
    styleUrls: ['./dealinvoices.component.scss']
})
export class DealinvoicesComponent implements OnInit {

    private sub: Subscription = new Subscription();
    next_page_reload: any = ''
    deal_invoices: any
    openArray: any = []

    constructor(
        private router: Router,
        private route: ActivatedRoute,
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<DealinvoicesComponent>,
        @Inject(MAT_DIALOG_DATA) public input_data: any
    ) {



    }

    ngOnInit(): void {

        if (this.input_data.list) {

            this.deal_invoices = this.input_data.list
        }

    }




    viewInvoice(id: any) {
        if (!this.openArray.includes(id)) {
            this.openArray.push(id)

            const dialogRef = this.mdialog.open(InvoiceComponent, {
                disableClose: false,
                hasBackdrop: false,
                data: { invoiceID: id, from: 'loop' },
                minWidth: '450px',
                maxWidth: '40vw',
                position: { left: this.openArray.length + 'vw', bottom: 0 + 'px', },
                closeOnNavigation: true,
                panelClass: 'invoice-modal'
            });
            this.router.events
                .subscribe(() => {
                    dialogRef.close();
                });
            dialogRef.afterClosed().subscribe(result => {
                let key = this.openArray.indexOf(id)
                if (key !== -1) {
                    this.openArray.splice(key, 1)
                }
            });
        }
    }




    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
