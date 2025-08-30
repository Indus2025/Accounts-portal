import { Component, OnInit } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { AgentreportComponent } from '../agentreport/agentreport.component';


@Component({
    selector: 'app-dealreport',
    templateUrl: './dealreport.component.html',
    styleUrls: ['./dealreport.component.scss']
})
export class DealreportComponent implements OnInit {

    filter: any = { developer: '' }
    loader: any = false
    count_array: any = {}
    agent_loop: any = []
    month_loop: any = []
    dev_loop: any = []
    trans_array: any = []
    date_array: any = []
    CU: any = {}
    quar_data_BDO: any = []
    quar_data_DMCC: any = []
    start_date: any = ''
    end_date: any = ''
    invoice_data: any = []
    agent_loop_bkp: any = []
    amount_array: any = {}
    show_more: boolean = false
    dev_loop_bkp: any = []
    developer_list: any = []
    filter_open: boolean = false
    devfil:any


    constructor(
        public read: ReadService,
        private router: Router,
        public route: ActivatedRoute,
        private matdialog: MatDialog
    ) {


    }

    ngOnInit(): void {


        this.read.checkPermiss('report')
        this.route.queryParams.subscribe(params => {
            this.filter = params;
            this.start_date = this.filter.start_date
            this.end_date = this.filter.end_date
            if(this.filter.developer){
                this.devfil=this.filter.developer
            }
            if(this.filter.start_date || this.filter.developer){
                this.filter_open=true
            }

        });
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;

        this.getData('');
        this.getAssetData()


    }


    getData(mode: any) {
        if (mode != 'silent') {
            this.loader = true
        }
        let sendData = { filter: JSON.stringify(this.filter), mode: 'deal_report_general' }
        this.read.reportDataAPI(sendData)
            .subscribe({
                complete: () => { },
                next: (res) => {
                    if (res.status == 'success') {

                        this.loader = false
                        this.count_array = res.count_array
                        this.amount_array = res.amount_array

                        this.agent_loop = res.agent_loop
                        this.agent_loop_bkp = res.agent_loop
                        this.month_loop = res.month_group
                        this.dev_loop = res.developer_loop
                        this.dev_loop_bkp = res.developer_loop


                        this.quar_data_BDO = res.quar_data_BDO
                        this.quar_data_DMCC = res.quar_data_DMCC

                        this.invoice_data = res.invoices_data

                        this.CU = res.CU

                    }
                }
            });
    }

    getAssetData() {
        let fields = new Array('developer');
        this.read.assetList(fields)
            .subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.developer_list = res.data_out.developer;
                    }
                }
            });
    }


    searchAgent(key: any) {
        let key_ = key.target.value
        if (key_.length > 0) {
            this.agent_loop = this.agent_loop_bkp.filter((location: { user_name: string; }) => {
                return location.user_name.toLowerCase().indexOf(key_.toLowerCase()) > -1;
            });
        } else { this.agent_loop = this.agent_loop_bkp; }
    }

    searchDev(key: any) {
        let key_ = key.target.value
        if (key_.length > 0) {
            this.dev_loop = this.dev_loop_bkp.filter((location: { title: string; }) => {
                return location.title.toLowerCase().indexOf(key_.toLowerCase()) > -1;
            });
        } else { this.dev_loop = this.dev_loop_bkp; }
    }


    setDateRange(event: any) {
        let startD = event.start
        let endD = event.end
        let startDate = startD.year + '-' + startD.month + '-' + startD.day
        let endDate = endD.year + '-' + endD.month + '-' + endD.day

        if (endDate && startDate) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_date: startDate, end_date: endDate }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    clearDate() {
        this.router.navigate([], { relativeTo: this.route, queryParams: { start_date: null, end_date: null }, queryParamsHandling: 'merge', skipLocationChange: false });
    }

    navigate(type: any, value: any) {

        if (type == 'developer') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { developer: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    calculateGross(external: any, commission: any) {
        let gross = commission ? commission : 0;
        if (external > 0) {
            gross = parseFloat(commission) - parseFloat(external)
        }
        return gross;
    }

    calculateNetIndus(internal: any, external: any, commission: any) {
        let gross = this.calculateGross(external, commission)
        let net = gross;
        if (internal > 0) {
            net = parseFloat(gross) - parseFloat(internal)
        }
        return net;
    }




    openAgentReport(id: any) {
        let sendData = { id: id }
        const dialogRef = this.matdialog.open(AgentreportComponent, {
            disableClose: true,
            data: sendData,
            width: '75vw',
            closeOnNavigation: true,
            panelClass: 'big-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
            }
        });

    }

}
