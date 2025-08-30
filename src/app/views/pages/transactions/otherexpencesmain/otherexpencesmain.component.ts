import { Component, OnChanges, Input, Output, EventEmitter } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service'
import { OtherexpenseComponent } from '../otherexpense/otherexpense.component';
import { AddpayvoucherComponent } from '../addpayvoucher/addpayvoucher.component';


@Component({
    selector: 'app-otherexpencesmain',
    templateUrl: './otherexpencesmain.component.html',
    styleUrls: ['./otherexpencesmain.component.scss']
})
export class OtherexpencesmainComponent implements OnChanges {

    @Input() reload: any;
    @Input() id: any;
    @Output() changer: EventEmitter<any> = new EventEmitter();

    actual_commission_amount: any = 0
    total_ext_amount: any = 0
    other_list: any = []
    total_other_amount: any = 0
    deal_data: any = {}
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
        this.read.otherExpensesApi(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {

                    this.deal_data = res.deal_data
                    this.total_other_amount = res.other_sum
                    this.other_list = res.list
                    this.actual_commission_amount = this.deal_data.commission_amount
                    this.total_ext_amount = res.total_ext_amount
                    this.CU = res.CU


                }
            }
        });
    }



    updateAny(data: any) {
        if (this.CU.type == 'AC' || this.CU.type == 'AD') {
            let sendData = { id: data.id,mode:data.mode }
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
            this.read.alertMe('Access Denied', 'You dont have permission to modify financial details, Please contact accounts department', 'error')
        }
    }


    addOtherExpense() {
        if (this.CU.type == 'AC' || this.CU.type == 'AD') {
            let gross_commission = 0
            if (parseInt(this.actual_commission_amount) && parseInt(this.total_ext_amount)) {
                gross_commission = parseInt(this.actual_commission_amount) - parseInt(this.total_ext_amount)
            } else {
                gross_commission = this.actual_commission_amount
            }
            const dialogRef = this.matDialog.open(OtherexpenseComponent, {
                width: '700px',
                disableClose: true,
                data: { gross_commission: gross_commission, dealID: this.id, current_data: this.other_list },
                closeOnNavigation: true,
                panelClass: 'regular-modal'
            });
            this.router.events
                .subscribe(() => {
                    dialogRef.close();
                });
            dialogRef.afterClosed().subscribe(result => {
                if (result.status == 'success') {
                    this.changer.emit('success')
                    this.loadData();
                }
            });
        } else {
            this.read.alertMe('Access Denied', 'You dont have permission to modify financial details, Please contact accounts department', 'error')
        }
    }


    openVoucher(pay: any) {
        const dialogRef = this.matDialog.open(AddpayvoucherComponent, {
            disableClose: true,
            hasBackdrop: true,
            data: { category: 'deal', id: this.id, type_of_pay: 'other_external', payID: pay.id, amount: pay.amount, internal_external: 'external' },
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
