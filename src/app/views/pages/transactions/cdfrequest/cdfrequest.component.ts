import { Component, OnInit, ViewChild } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { MatPaginator } from '@angular/material/paginator';
import { merge, Observable, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { GeneralService } from '../../../../_services/general.service';
import { CdfreqviewComponent } from '../cdfreqview/cdfreqview.component';



@Component({
    selector: 'app-cdfrequest',
    templateUrl: './cdfrequest.component.html',
    styleUrls: ['./cdfrequest.component.scss']
})
export class CdfrequestComponent implements OnInit {


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;

    // 'internal_share', 'external_share', 'gross_commission',
    displayedColumns: string[] = ['ref', 'name', 'email', 'added_by', 'date', 'price', 'category', 'type', 'location', 'total_commission', 'status',];
    data: any = [];
    resultsLength: any = 0;
    loader: boolean = true;
    pageSize: any = 20
    page: any = 0
    filter: any = {}
    sort: any = 'DESC'
    added_by_filter: any = null
    property_type_list: any = []
    category_array: any = []
    report_data: any = {}
    total_deals: any = {}
    internal_share_total: any = {}
    external_share_total: any = {}
    reportLoader: boolean = false
    CU: any = {}
    is_price_filter: boolean = false
    start_price: any = ''
    end_price: any = ''
    rank: any = '';
    agent_list: any = []
    searchval: any = ''

    constructor(
        public read: ReadService,
        private router: Router,
        public geeralService: GeneralService,
        public route: ActivatedRoute,
        private matdialog: MatDialog

    ) {



    }

    ngOnInit(): void {

        this.read.checkPermiss('transaction_read')
        this.route.queryParams.subscribe(params => {
            this.filter = params;
            if (this.filter.added_by) {
                this.added_by_filter = this.filter.added_by
            }
            if (this.filter.search) {
                this.searchval = this.filter.search
            }
            if (this.filter.start_price && this.filter.end_price) {
                this.start_price = this.filter.start_price
                this.end_price = this.filter.end_price
            }

        });
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;

    }


    ngAfterViewInit() {
        this.loadData();
        this.loadAssets();
    }


    setPage(e: any) {
        let last_page = this.paginator.getNumberOfPages()
        if (last_page >= e) {
            this.paginator.pageIndex = e - 1
        } else {
            this.paginator.pageIndex = last_page - 1
        }
        this.loadData();

    }

    loadData(mode?: any) {

        if (this.paginator) {
            merge(this.paginator.page).pipe(startWith({}), switchMap(() => {
                if (mode != 'silent') {
                    this.loader = true;
                }
                return this.read!.getCDFList(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter, this.sort);
            }),
                map(data => {
                    this.loader = false;
                    this.resultsLength = data.count;
                    this.CU = data.CU;
                    this.rank = this.CU.rank
                    // this.ReportData()
                    return data.list;
                }),
                catchError((ee) => {
                    this.loader = false;
                    return observableOf([]);
                })
            ).subscribe(data => this.data = data);
        }
    }

    ReportData() {
        this.reportLoader = true
        let send = { mode: 'deal_list_report', filter: JSON.stringify(this.filter) }
        this.read.reportDataAPI(send)
            .subscribe({
                complete: () => { this.reportLoader = false },
                next: (res) => {
                    if (res.status == 'success') {
                        this.report_data = res
                        this.total_deals = this.report_data.total_deals
                        this.internal_share_total = this.report_data.internal_share_total
                        this.external_share_total = this.report_data.external_share_total
                    }
                }
            });
    }



    navigate(mode: any, value: any) {
        if (mode == 'status') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { status: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'type') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { type: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'category') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { category: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'branch') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { branch: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'location') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { location: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'added_by') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { added_by: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'search') {
            if (!value) {
                this.router.navigate([], { relativeTo: this.route, queryParams: { search: null }, queryParamsHandling: 'merge', skipLocationChange: false });
            }
            if (value && value.length > 1) {
                this.router.navigate([], { relativeTo: this.route, queryParams: { search: value }, queryParamsHandling: 'merge', skipLocationChange: false });
            }
        }
    }

    clearParam(mode: string) {
        if (mode == 'date_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_date: null, end_date: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'update_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { update_start_date: null, update_end_date: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'price_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_price: null, end_price: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    filterPrice(start: any, end: any) {
        let startP = start
        let endP = end
        if (startP != '' && endP != '') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_price: startP, end_price: endP }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    loadAssets() {
        let fields = new Array('internal_agent');
        this.read.assetList(fields).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.property_type_list = this.geeralService.getTypeListJSON();
                    this.category_array =  res.data_out.category
                    this.agent_list = res.data_out.internal_agent
                }
            }
        });
    }

    openDetails(row: any) {
        const dialogRef = this.matdialog.open(CdfreqviewComponent, {
            disableClose: false,
            data: { id: row.id },
            minWidth: '65vw',
            maxWidth: '70vw',
            hasBackdrop: true,
            closeOnNavigation: true,
            panelClass: 'regular-modal'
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

    setLUDateRange(event: any) {
        let startD = event.start
        let endD = event.end
        let startDate = startD.year + '-' + startD.month + '-' + startD.day
        let endDate = endD.year + '-' + endD.month + '-' + endD.day

        if (endDate && startDate) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { update_start_date: startDate, update_end_date: endDate }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }


    ngOnDestroy() {
        this.sub.unsubscribe();
    }





}
