import { Component, OnChanges, Input, Output, EventEmitter } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service'
import { ExternalshareComponent } from '../externalshare/externalshare.component';
import { AddpayvoucherComponent } from '../addpayvoucher/addpayvoucher.component';


@Component({
    selector: 'app-externalsharingmain',
    templateUrl: './externalsharingmain.component.html',
    styleUrls: ['./externalsharingmain.component.scss']
})
export class ExternalsharingmainComponent implements OnChanges {


    @Input() id: any;
    @Input() reload: any;
    @Output() changer: EventEmitter<any> = new EventEmitter();


    external_list: any = []
    property_price: any = 0
    actual_commission_amount: any = 0
    total_ext_amount: any = 0
    total_other_amount: any = 0
    deal_details: any = {}
    total_ext_percentage: any = 0
    total_ext_vat: any = 0
    CU: any = {}



    constructor(
        public read: ReadService,
        private matDialog: MatDialog,
        private router: Router
    ) { }

    ngOnChanges(): void {
        this.loadData()
    }

    loadData() {
        let sendData = { id: this.id }
        this.read.externalSharesApi(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {

                    this.total_ext_amount = res.total_ext_amount;
                    this.total_other_amount = res.other_expenses ? res.other_expenses : 0;
                    this.deal_details = res.deal_data
                    this.external_list = res.list
                    this.total_ext_percentage = res.total_ext_percentage
                    this.total_ext_vat = res.total_ext_vat
                    this.CU = res.CU


                    if (this.deal_details.purchase_price && this.deal_details.purchase_price) {
                        this.property_price = this.deal_details.purchase_price
                        this.actual_commission_amount = this.deal_details.commission_amount
                    } else { this.property_price = 0; }

                }

            }
        });


    }


    addExternalShare() {
        if (this.CU.type == 'AC' || this.CU.type == 'AD') {
            let data = {
                dealID: this.id,
                actual_commission_amount: this.actual_commission_amount,
                current_data: this.external_list, property_value: this.property_price
            }
            const dialogRef = this.matDialog.open(ExternalshareComponent, {
                width: '70vw',
                disableClose: true,
                data: data,
                closeOnNavigation: true,
                panelClass: 'regular-modal'
            });
            this.router.events.subscribe(() => { dialogRef.close(); });
            dialogRef.afterClosed().subscribe(result => {
                if (result && result.status == 'success') {
                    this.changer.emit('success')
                    this.loadData();
                }
            });
        } else {
            this.read.alertMe('Access Denied', 'You dont have permission to modify financial details, Please contact Accounts', 'error')
        }
    }

    updateAny(data: any) {
        if (this.CU.type == 'AC' || this.CU.type == 'AD') {
            let sendData = data
            this.read.updateAnyAPI(sendData).subscribe({
                complete: () => { },
                next: res => {
                    if (res.status == 'success') {
                        this.loadData();
                        this.changer.emit('success')
                        this.read.alertMe('Done', 'Transaction updated succesfully!', 'success')
                    } else {
                        this.read.alertMe('Error', 'Something went wrong , filed to update!', 'error')
                    }
                }
            });
        } else {
            this.read.alertMe('Access Denied', 'You dont have permission to modify financial details, Please contact Accounts', 'error')
        }
    }

    openVoucher(pay: any) {
        let sendData = { category: 'deal', id: this.id, type_of_pay: 'external', payID: pay.id, internal_external: 'external', amount: pay.share_amount }
        const dialogRef = this.matDialog.open(AddpayvoucherComponent, {
            disableClose: true,
            hasBackdrop: true,
            data: sendData,
            width: '50vw',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {

        });
    }



}
