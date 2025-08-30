import { Component, OnChanges, Input, Output, EventEmitter } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service'
import { AddotherinternalexpensesComponent } from '../addotherinternalexpenses/addotherinternalexpenses.component';
import { AddpayvoucherComponent } from '../addpayvoucher/addpayvoucher.component';



@Component({
    selector: 'app-otherinternalexpenses',
    templateUrl: './otherinternalexpenses.component.html',
    styleUrls: ['./otherinternalexpenses.component.scss']
})
export class OtherinternalexpensesComponent implements OnChanges {

    @Input() reload: any;
    @Input() id: any;
    @Output() changer: EventEmitter<any> = new EventEmitter();

    gross_commission: any = 0
    other_internal_expense_list: any = []
    other_internal_expense_amount: any = 0
    deal_data: any = {}
    total_int_amount: any = 0
    CU: any = {}

    constructor(
        public read: ReadService,
        private matDialog: MatDialog,
        private router: Router
    ) {


        let fff = this.read.checkPermiss('transaction_write')

    }

    ngOnChanges(): void {
        this.loadData()
    }

    loadData() {
        let sendData = { id: this.id, mode: 'other_internal_expenses' }
        this.read.generalReadAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.CU = res.CU
                    this.deal_data = res.deal_data
                    this.other_internal_expense_amount = res.internal_expense_sum
                    this.other_internal_expense_list = res.list
                    this.total_int_amount = res.total_int_share_amount
                    this.gross_commission = this.deal_data.gross_commission

                }
            }
        });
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
        }
        else {
            this.read.alertMe('Access Denied', 'You dont have permission to modify financial details, Please contact accounts department', 'error')
        }
    }


    addOtherIntExpense() {
        if (this.CU.type == 'AC' || this.CU.type == 'AD') {
            const dialogRef = this.matDialog.open(AddotherinternalexpensesComponent, {
                width: '700px',
                disableClose: true,
                data: { gross_commission: this.gross_commission, dealID: this.id, current_data: this.other_internal_expense_list },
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
        let sendData = { category: 'deal', id: this.id, type_of_pay: 'other_internal', payID: pay.id, internal_external: 'internal',amount:pay.amount }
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
