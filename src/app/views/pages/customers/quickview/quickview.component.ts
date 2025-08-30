import { Component, OnChanges, Input, Output, EventEmitter } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service'
import { CustomerviewComponent } from '../customerview/customerview.component';
import { NewcustomerComponent } from '../newcustomer/newcustomer.component';
import { GeneralService } from '../../../../_services/general.service';

@Component({
    selector: 'app-quickview',
    templateUrl: './quickview.component.html',
    styleUrls: ['./quickview.component.scss']
})
export class QuickviewComponent implements OnChanges {


    customer_qucikview: any = {}
    customer_passport: any = {}
    customer_national_id: any = {}
    customer_national_status: any = {}
    customer_passport_status: any = {}
    loader: boolean = false


    @Input() id: any;
    @Input() view: any;
    @Output() changer: EventEmitter<any> = new EventEmitter();
    @Input() is_deletable: any;
    @Input() dealID: any;

    constructor(
        public read: ReadService,
        public generalService: GeneralService,
        private matDialog: MatDialog,
        private router: Router

    ) { }

    ngOnChanges(): void {

        this.loadData()

    }

    loadData() {
        this.loader = true
        let sendData = { mode: 'customer_quick_view', customerID: this.id }
        this.read.customerQuichviewApi(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.customer_qucikview = res.user_data;
                    this.customer_passport = res.passport;
                    this.customer_national_id = res.national_id;
                    this.customer_national_status = res.id_status;
                    this.customer_passport_status = res.passport_status;
                }
                this.loader = false
            }
        });


    }



    editCustomer(stage: any) {
        let sendData: any = { id: this.customer_qucikview.id, step: stage }
        const dialogRef = this.matDialog.open(NewcustomerComponent, {
            disableClose: true,
            data: sendData,
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.loadData()
            }
        });
    }

    openCustomerView(tab: any) {
        const dialogRef = this.matDialog.open(CustomerviewComponent, {
            disableClose: true,
            data: { id: this.customer_qucikview.id, tab: tab },
            minWidth: '80vw',
            closeOnNavigation: true,
            panelClass: 'big-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe((result: string) => {
            if (result == 'success') {
            }
        });

    }

    deleteIt() {

        let sendData = { mode: 'delete-joint-party', customerID: this.id, dealID: this.dealID }
        this.read.updateAnyAPI(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.changer.emit('success');
                }
            }
        });

    }


}
