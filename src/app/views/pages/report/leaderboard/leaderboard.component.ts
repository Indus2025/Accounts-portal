import { Component, OnInit } from '@angular/core';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { MatDialog } from '@angular/material/dialog';
import { AgentreportComponent } from '../agentreport/agentreport.component';
import { ActivatedRoute, Router } from '@angular/router';

@Component({
    selector: 'app-leaderboard',
    templateUrl: './leaderboard.component.html',
    styleUrls: ['./leaderboard.component.scss']
})
export class LeaderboardComponent implements OnInit {

    private sub: Subscription = new Subscription();
    loader: boolean = false
    whole_array: any = []
    whole_array_bkp: any = []
    filter_open: boolean = false
    filter: any = {}
    end_date: any = ''
    start_date: any = ''


    constructor(
        public read: ReadService,
        public mdialog: MatDialog,
        private router: Router,
        public route: ActivatedRoute,
    ) {


    }

    ngOnInit(): void {

        this.read.checkPermiss('report')
        this.route.queryParams.subscribe(params => {
            this.filter = params;
            this.start_date = this.filter.start_date
            this.end_date = this.filter.end_date
            if (this.filter.start_date || this.filter.developer) {
                this.filter_open = true
            }

        });
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;


        this.loadData('')
    }



    loadData(load: any) {
        if (load != 'silent') {
            this.loader = true
        }
        let send = { filter: JSON.stringify(this.filter) }
        this.read.leaderBoardData(send).subscribe({
            next: (res) => {
                this.loader = false
                if (res.status == 'success') {
                    this.whole_array = res.whole_array;
                    this.whole_array_bkp = res.whole_array;
                }
            }
        });
    }

    sortItems(val: any) {
        this.router.navigate([], { relativeTo: this.route, queryParams: { sort: val }, queryParamsHandling: 'merge', skipLocationChange: false });
    }

    shortlist(smKey_: any) {
        let smKey = smKey_;
        if (smKey.length > 1) {
            this.whole_array = this.whole_array_bkp.filter((location: { agent_name: string; }) => {
                return location.agent_name.toLowerCase().indexOf(smKey.toLowerCase()) > -1;
            });
        } else { this.whole_array = this.whole_array_bkp; }
    }



    openAgentReport(id: any) {
        let sendData = { id: id }
        const dialogRef = this.mdialog.open(AgentreportComponent, {
            disableClose: true,
            data: sendData,
            width: '95vw',
            closeOnNavigation: true,
            panelClass: 'normal-modal'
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
        if (type == 'branch') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { branch: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    downloadPDF() {
        let url_par = ''
        if (this.end_date && this.start_date && this.end_date != '' && this.start_date != '') {
            url_par = '?start_date=' + this.start_date + '&end_date=' + this.end_date;
        }

        let URL = this.read.getURLs().base_url + 'plugins/pdf/try/leader_board.php' + url_par
        window.open(URL, 'New Window', 'width=1000,height=1000,status=no,menubar=no')
    }


    ngOnDestroy() {
        this.sub.unsubscribe();
    }





}
