import { Component, OnChanges, Input, Output, EventEmitter } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service'
import { InternalshareComponent } from '../internalshare/internalshare.component';
import { AddpayvoucherComponent } from '../addpayvoucher/addpayvoucher.component';


@Component({
    selector: 'app-internalsharingmain',
    templateUrl: './internalsharingmain.component.html',
    styleUrls: ['./internalsharingmain.component.scss']
})
export class InternalsharingmainComponent implements OnChanges {

    @Input() reload: any;
    @Input() id: any;
    @Output() changer: EventEmitter<any> = new EventEmitter();


    internal_share_list: any = []
    property_price: any = 0
    actual_commission_amount: any = 0
    total_ext_amount: any = 0
    total_other_amount: any = 0
    deal_details: any = {}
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
        this.read.internalSharesApi(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {


                    this.total_ext_amount = res.total_ext_amount ? res.total_ext_amount : 0;
                    this.total_other_amount = res.other_expenses ? res.other_expenses : 0;
                    this.deal_details = res.deal_data
                    this.internal_share_list = res.list
                    this.CU = res.CU

                    if (this.deal_details.purchase_price) {
                        this.property_price = this.deal_details.purchase_price
                        this.actual_commission_amount = this.deal_details.commission_amount
                    } else { this.property_price = 0; }

                }

            }
        });


    }



    // Start Internal share  
    addInternalShare() {
        if (this.CU.type == 'AC' || this.CU.type == 'AD') {
            let summa = parseFloat(this.actual_commission_amount) - parseFloat(this.total_ext_amount) - parseFloat(this.total_other_amount)
            let internal_modal = { gross_commission: summa, dealID: this.id, current_data: this.internal_share_list, property_value: this.property_price, total_commission: this.actual_commission_amount, deal_data: this.deal_details }

            const dialogRef = this.matDialog.open(InternalshareComponent, {
                minHeight: '60vh',
                width: '70vw',
                disableClose: true,
                data: internal_modal,
                closeOnNavigation: true,
                panelClass: 'regular-modal',
            });
            this.router.events.subscribe(() => { dialogRef.close(); });
            dialogRef.afterClosed().subscribe(result => {
                if (result && result.status == 'success') {
                    this.loadData();
                    this.changer.emit('success')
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
            data: { category: 'deal', id: this.id, type_of_pay: 'internal_share', payID: pay.id, amount: pay.final_agent_amount, internal_external: 'internal' },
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
