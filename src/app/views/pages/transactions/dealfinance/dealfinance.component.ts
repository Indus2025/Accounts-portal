import { Component, OnInit, OnChanges, Input, Output, EventEmitter, TemplateRef } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { NgbModal } from '@ng-bootstrap/ng-bootstrap';


@Component({
    selector: 'app-dealfinance',
    templateUrl: './dealfinance.component.html',
    styleUrls: ['./dealfinance.component.scss']
})
export class DealfinanceComponent implements OnChanges {


    @Input() id: any;
    @Input() reload: any
    @Output() changer: EventEmitter<any> = new EventEmitter();
    @Output() finalProfit:EventEmitter<any>=new EventEmitter();

    deal_details: any = {}
    total_ext_amount: any = 0
    total_ext_vat: any = 0
    total_ext_percentage: any = 0
    external_list: any = []
    internal_share_list: any = []
    other_list: any = []
    total_other_amount: any = []
    property_price: any = 0
    total_outgoing: any = 0
    vat_percentage: any = 0
    actual_commission_percentage: any = 0
    actual_commission_amount: any = 0
    net_indus_commission: any = 0
    final_VAT: any = 0
    vat_amount: any = 0
    total_amount: any = 0
    commision_type: any = ''
    indus_profit: any = 0
    additional_expenses: any = 0
    basicModalCloseResult: string = '';
    loader: boolean = false
    percentage_set: any = 0
    amount_set: any = 0
    seniors_list: any = []
    set_manager: any = ''
    manager_commission: any = 0
    other_internal_expence: any = 0
    final_indus_profit: any = 0
    manager_fee_loop: any = []
    showMCLoop: boolean = false
    CU:any={}

    constructor(public read: ReadService,
        private modalService: NgbModal) { }

    ngOnChanges(): void {

        this.loadFinance()

    }

    loadFinance() {

        this.getAssetData()

        let sendData = { id: this.id }
        this.read.loadFinanceAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {

                if (res.status == 'success') {

                    this.CU = res.CU;
                    this.deal_details = res.data;
                    this.total_ext_vat = res.total_ext_vat;
                    this.total_ext_amount = res.total_ext_amount;
                    

                    this.total_ext_percentage = res.total_ext_percentage;
                    this.external_list = res.external_share
                    this.internal_share_list = res.internal_share
                    this.other_list = res.other_loop
                    this.total_other_amount = res.other_sum ? res.other_sum : 0;
                    this.indus_profit = res.indus_profit;
                    this.final_indus_profit = res.final_indus_profit;
                    this.manager_commission = res.manager_commission
                    this.additional_expenses = res.additional_expenses
                    this.manager_fee_loop = res.manager_fee_loop

                    this.finalProfit.emit(this.final_indus_profit)

                    if (this.deal_details.purchase_price) {
                        this.property_price = this.deal_details.purchase_price
                        this.total_outgoing = parseFloat(this.total_ext_amount) + parseFloat(this.total_other_amount)
                        this.vat_percentage = this.deal_details.VAT_percentage
                        this.actual_commission_percentage = this.deal_details.commission_percentage;
                        this.actual_commission_amount = this.deal_details.commission_amount
                        this.net_indus_commission = res.net_indus_commission;
                        this.final_VAT = this.deal_details.final_VAT
                        this.vat_amount = this.deal_details.VAT_amount
                        this.other_internal_expence = res.internal_other_expense
                        this.total_amount = parseFloat(this.vat_amount) + parseFloat(this.actual_commission_amount)
                        this.commision_type = this.deal_details.commission_type
                    } else { this.property_price = 0; }




                }

            }
        });


    }

    openBasicModal(content: TemplateRef<any>) {
        this.modalService.open(content, {}).result.then((result) => {
            if (result.mode == 'save') {
                // if (this.amount_set != '' && this.id != '' && this.percentage_set != '' && this.set_manager != '') {
                let sendData = { mode: 'add-manager-fee', amount: result.val, dealID: this.id, percent: this.percentage_set, manager: this.set_manager }
                this.read.updateAnyAPI(sendData).subscribe({
                    complete: () => { this.loader = true },
                    next: (res) => {
                        this.loader = false;
                        if (res.status == 'success') {
                            this.loadFinance()
                        }
                    }
                });
                // }
            }
        }).catch((res) => { });
    }

    calculatePercent(amount: any) {
        this.amount_set = amount
        this.percentage_set = ((amount / this.indus_profit) * 100).toFixed(10)

    }
    calculateAmount(percent: any) {
        this.percentage_set = percent
        this.amount_set = ((percent * this.indus_profit) / 100).toFixed(10)
    }

    getAssetData() {
        let fields = new Array('seniors');
        this.read.assetList(fields)
            .subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.seniors_list = res.data_out.seniors
                    }
                }
            });
    }

    setManger(event: any) {
        console.log(event)
        this.set_manager = event.userID
    }


}
