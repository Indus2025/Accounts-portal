import { Component, OnInit, ViewChild, HostListener, ElementRef } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { MatPaginator } from '@angular/material/paginator';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { CdkDragDrop, moveItemInArray, transferArrayItem } from '@angular/cdk/drag-drop';
import { GeneralService } from '../../../../_services/general.service';
import { ConnectleadComponent } from '../connectlead/connectlead.component';




@Component({
    selector: 'app-connect',
    templateUrl: './connect.component.html',
    styleUrls: ['./connect.component.scss']
})
export class ConnectComponent implements OnInit {


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;
    @ViewChild('contextmenu', { read: ElementRef, static: false })
    menuPopup!: ElementRef;

    displayedColumns: string[] = ['ref', 'first_party', 'second_party', 'lead_source', 'gross_commission', 'net_indus_commission'];
    data: any = [];
    resultsLength: any = 0;
    loader: boolean = true;
    pageSize: any = 20
    page: any = 0
    filter: any = {}
    sort: any = 'DESC'
    added_by_filter: any = null
    new_columns: any = [];
    askto_save: boolean = false;
    pref_loader: boolean = false;
    columns_settings: boolean = false;
    contextmenu: boolean = false;
    contextmenuX: any = '500px';
    contextmenuY: any = '500px';
    contexted: any;
    property_type_list: any = []
    category_array: any = []
    selected_row: any = ''
    report_data: any = {}
    total_deals: any = {}
    total_indus: any = {}
    reportLoader: boolean = false
    CU: any = {}
    is_ref_filter: boolean = false
    start_ref: any = 'IRE-2023-TRN-'
    end_ref: any = 'IRE-2023-TRN-'
    is_price_filter: boolean = false
    is_comm_filter: boolean = false
    is_gross_filter: boolean = false
    is_net_filter: boolean = false
    is_ext_filter: boolean = false
    start_price: any = ''
    end_price: any = ''
    start_net: any = ''
    end_net: any = ''
    start_com: any = ''
    start_gross: any = ''
    end_gross: any = ''
    end_com: any = ''
    current_page: any = 0
    admin_list: any = []
    net_indus: any = 0
    start_size: any = ''
    end_size: any = ''
    selected_deal: any = null
    is_size_filter: boolean = false
    lead_source_list: any = []

    constructor(
        public read: ReadService,
        private router: Router,
        public geeralService: GeneralService,
        public route: ActivatedRoute,
        private matdialog: MatDialog

    ) {



    }

    ngOnInit(): void {

        this.read.checkPermiss('lms_write')
        this.route.queryParams.subscribe(params => {
            this.filter = params;
            if (this.filter.added_by) {
                this.added_by_filter = this.filter.added_by
            }
            if (this.filter.start_ref && this.filter.end_ref) {
                this.start_ref = this.filter.start_ref
                this.end_ref = this.filter.end_ref
            }
            if (this.filter.start_price && this.filter.end_price) {
                this.start_price = this.filter.start_price
                this.end_price = this.filter.end_price
            }
            if (this.filter.start_comm && this.filter.end_comm) {
                this.start_com = this.filter.start_comm
                this.end_com = this.filter.end_comm
            }
            if (this.filter.start_gross && this.filter.end_gross) {
                this.start_gross = this.filter.start_gross
                this.end_gross = this.filter.end_gross
            }
            if (this.filter.start_size && this.filter.end_size) {
                this.start_size = this.filter.start_size
                this.end_size = this.filter.end_size
            }


        });
        this.new_columns = this.displayedColumns;
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;


    }

    ngAfterViewInit() {
        this.loadDeals();
    }


    setPage(e: any) {
        let last_page = this.paginator.getNumberOfPages()
        if (last_page >= e) {
            this.paginator.pageIndex = e - 1
        } else {
            this.paginator.pageIndex = last_page - 1
        }
        this.loadDeals();
        this.current_page = this.paginator.pageIndex
    }

    loadDeals(mode?: any) {
        this.contextmenu = false;
        if (this.paginator) {
            merge(this.paginator.page).pipe(startWith({}), switchMap(() => {
                if (mode != 'silent') {
                    this.loader = true;
                }
                this.current_page = this.paginator.pageIndex
                return this.read!.getDealListConnect(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter, this.sort);
            }),
                map(data => {
                    this.loader = false;
                    this.resultsLength = data.count;
                    this.CU = data.CU;
                    if (!data.columns) {
                        this.displayedColumns = this.displayedColumns;
                    } else { this.displayedColumns = data.columns; }
                    this.new_columns = this.displayedColumns;
                    this.ReportData()
                    this.loadAssets()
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
                        console.log(this.total_deals.total_indus)
                        this.total_indus = this.report_data.total_indus
                        this.net_indus = this.report_data.net_man
                    }
                }
            });
    }



    navigate(mode: any, value: any) {
        const queryParams: { [key: string]: any } = { ...this.filter };
        queryParams[mode] = value;
        this.router.navigate([], { relativeTo: this.route, queryParams, queryParamsHandling: 'merge', skipLocationChange: false });
    }

    clearParam(mode: string) {
        if (mode == 'ref_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_ref: null, end_ref: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'date_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_date: null, end_date: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'update_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { update_start_date: null, update_end_date: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'price_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_price: null, end_price: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'gross_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_gross: null, end_gross: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'net_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_net: null, end_net: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }


    filterGross(start: any, end: any) {
        let startG = start
        let endG = end
        if (startG != '' && endG != '') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_gross: startG, end_gross: endG }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    filterSize(start: any, end: any, unit: any) {
        let startSize = start
        let endSize = end
        let unitSize = unit
        if (startSize != '' && endSize != '') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_size: startSize, end_size: endSize, unit_size: unitSize }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    filterNet(start: any, end: any) {
        let startN = start
        let endN = end
        if (startN != '' && endN != '') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_net: startN, end_net: endN }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    filterRef(start: any, end: any) {
        let startR = start
        let endR = end
        if (startR != '' && endR != '' && endR != 'IRE-2023-TRN-' && startR != 'IRE-2023-TRN-') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_ref: startR, end_ref: endR }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    customColumn(event: { checked: any; }, item: any) {
        let key = this.new_columns.indexOf(item)
        if (event.checked) {
            this.new_columns.push(item);
        } else { this.new_columns.splice(key, 1); }
        this.displayedColumns = this.new_columns
        this.askto_save = true;
    }

    columnExist(item: any) {
        let key = this.displayedColumns.indexOf(item)
        if (key >= 0) {
            return true;
        } else { return false; }
    }

    droptoProgress(event: CdkDragDrop<string[]>) {
        if (event.previousContainer === event.container) {
            moveItemInArray(event.container.data, event.previousIndex, event.currentIndex);
            this.askto_save = true;
        } else {
            transferArrayItem(event.previousContainer.data,
                event.container.data,
                event.previousIndex,
                event.currentIndex);
            this.askto_save = true;
        }
    }
    save_preference() {
        this.pref_loader = true;
        let data = { mode: 'deal_connect', module: 'deal_connect', value: JSON.stringify(this.displayedColumns) };
        this.updateAnyData(data);
        this.columns_settings = false
    }


    updateAnyData(send: any) {
        this.read.updateAnyAPI(send)
            .subscribe({
                complete: () => { this.pref_loader = false; },
                next: (res) => {
                    if (res.status == 'success') {
                        if (send.mode == 'deal_connect') {
                            this.askto_save = false;
                            this.columns_settings = false;
                        }
                    }
                }
            });
    }

    filterPrice(start: any, end: any) {
        let startP = start
        let endP = end
        if (startP != '' && endP != '') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_price: startP, end_price: endP }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }


    loadAssets() {
        let fields = new Array('type', 'admin', 'category', 'lead_source');
        this.read.assetList(fields).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.property_type_list = res.data_out.type;
                    this.admin_list = res.data_out.admin;
                    this.category_array = res.data_out.category
                    this.lead_source_list = res.data_out.source_list
                }
            }
        });
    }



    openConnect(row: any) {

        let sendData = { dealID: row.id, comment: row.integrate_comment, leadID: row.lmsID }
        const dialogRef = this.matdialog.open(ConnectleadComponent, {
            disableClose: true,
            data: sendData,
            minWidth: '400px',
            maxWidth: '1100px',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.loadDeals();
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

    userOutput(val: any) {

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




    ngOnDestroy() {
        this.sub.unsubscribe();
    }





}
