import { Component, OnChanges, Input, Output, EventEmitter } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service'
import { AddadditionalexpenseComponent } from '../addadditionalexpense/addadditionalexpense.component';
import { AddpayvoucherComponent } from '../addpayvoucher/addpayvoucher.component';



@Component({
    selector: 'app-additionalexpense',
    templateUrl: './additionalexpense.component.html',
    styleUrls: ['./additionalexpense.component.scss']
})
export class AdditionalexpenseComponent implements OnChanges {

    @Input() reload: any;
    @Input() id: any;
    @Output() changer: EventEmitter<any> = new EventEmitter();

    actual_commission_amount: any = 0
    total_ext_amount: any = 0
    total_additional_expense_list: any = []
    total_additional_expense_amount: any = 0
    deal_data: any = {}
    CU: any = {}
    net_indus_commission: any = 0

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
        this.read.additionalExpensesApi(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {

                    this.CU = res.CU
                    this.deal_data = res.deal_data
                    this.total_additional_expense_amount = res.additional_expense_sum
                    this.total_additional_expense_list = res.list
                    this.actual_commission_amount = this.deal_data.commission_amount
                    this.total_ext_amount = res.total_ext_amount
                    this.net_indus_commission = res.net_indus_commission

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


    addAdditionalExpense() {
        if (this.CU.type == 'AC' || this.CU.type == 'AD') {
            const dialogRef = this.matDialog.open(AddadditionalexpenseComponent, {
                width: '700px',
                disableClose: true,
                data: { net_commission: this.net_indus_commission, dealID: this.id, current_data: this.total_additional_expense_list },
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

    openVoucher(payData: any) {
        let payID = payData.id
        let amount = payData.amount
        let sendData = { category: 'deal', id: this.id, type_of_pay: 'additional_expenses', payID: payID, amount: amount, internal_external: 'internal' }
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
