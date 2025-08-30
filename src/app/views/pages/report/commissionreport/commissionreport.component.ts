import { Component, OnInit, ViewChild } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { MatDialog } from '@angular/material/dialog';
import { MatTable } from '@angular/material/table';
import { CdkDragDrop, moveItemInArray, transferArrayItem } from '@angular/cdk/drag-drop';
import { GeneralService } from '../../../../_services/general.service';
import { MatPaginator } from '@angular/material/paginator';


@Component({
    selector: 'app-commissionreport',
    templateUrl: './commissionreport.component.html',
    styleUrls: ['./commissionreport.component.scss']
})
export class CommissionreportComponent implements OnInit {


    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;
    private sub: Subscription = new Subscription();

    displayedColumns: string[] = ['ref', 'invoice_number', 'invoice_percentage', 'invoice_date', 'rec_percent', 'amount', 'rec_date', 'total_rec_percent', 'invoiced_pending', 'overall_unbilled', 'branch', 'agent', 'deal_date', 'first_party', 'second_party', 'project', 'unit', 'price', 'total_commission'];
    data: any = [];
    data_bkp: any = [];
    loader: boolean = true;
    filter: any = {};
    resultsLength: any = 0;
    CU: any = {};
    sort: boolean = true
    sord_type: any = '';
    @ViewChild(MatTable) table: MatTable<any>;
    new_columns: any = []
    columns_settings: boolean = false;
    askto_save: boolean = false
    pref_loader: boolean = false
    selected_row: any = ''
    financial_year: any = 2025
    selectedItems: any = []
    agent_select: boolean = false
    users_list: any = []
    users_list_bkp: any = []
    ag_arr: any = []
    branches_array: any = []
    date_range: boolean = false
    is_ref_filter: boolean = false
    start_ref: any = 'IRE-2024-TRN-'
    end_ref: any = 'IRE-2024-TRN-'
    is_price_filter: boolean = false
    end_price: any = ''
    start_price: any = ''
    end_com: any = ''
    start_com: any = ''
    is_comm_filter: boolean = false
    pageSize: any = 20
    current_page: any = 0


    constructor(
        public read: ReadService,
        public generalService: GeneralService,
        private router: Router,
        public route: ActivatedRoute,
        private matdialog: MatDialog
    ) { }

    ngOnInit(): void {

        this.read.checkPermiss('report')
        this.route.queryParams.subscribe(params => {
            this.filter = params;
            if (this.filter.fy) {
                this.financial_year = this.filter.fy
            }
            if (this.filter.start_comm && this.filter.end_comm) {
                this.start_com = this.filter.start_comm
                this.end_com = this.filter.end_comm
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
        this.loadAssets()
    }

    filterComm(start: any, end: any) {
        let startC = start
        let endC = end
        if (startC != '' && endC != '') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_comm: startC, end_comm: endC }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    filterPrice(start: any, end: any) {
        let startP = start
        let endP = end
        if (startP != '' && endP != '') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_price: startP, end_price: endP }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    navigate(mode: string, value: any) {
        const queryParams: { [key: string]: any } = { ...this.filter };
        queryParams[mode] = value;
        this.router.navigate([], { relativeTo: this.route, queryParams, queryParamsHandling: 'merge', skipLocationChange: false });

    }


    openSelect() {
        this.agent_select = !this.agent_select
    }

    selectAgent(id: any) {
        if (!this.checkisSelected(id)) {
            this.selectedItems.push(id)
        }
        else {
            const index = this.selectedItems.indexOf(id, 0);
            if (index > -1) {
                this.selectedItems.splice(index, 1);
            }
        }
    }

    setComRecPercent(percent: any) {
        this.router.navigate([], { relativeTo: this.route, queryParams: { com_rec: percent }, queryParamsHandling: 'merge', skipLocationChange: false });
    }

    checkisSelected(id: any) {
        return this.selectedItems.includes(id)
    }


    loadData(mode?: any) {
        if (this.paginator) {
            merge(this.paginator.page).pipe(startWith({}), switchMap(() => {
                if (mode != 'silent') {
                    this.loader = true;
                }
                this.current_page = this.paginator.pageIndex
                return this.read!.commissionAPI(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter);
            }),
                map(data => {
                    this.loader = false;
                    this.resultsLength = data.count;
                    this.CU = data.CU;
                    if (!data.columns) {
                        this.displayedColumns = this.displayedColumns;
                    } else { this.displayedColumns = data.columns; }
                    this.new_columns = this.displayedColumns;
                    return data.whole_array;
                }),
                catchError((ee) => {
                    this.loader = false;
                    return observableOf([]);
                })
            ).subscribe(data => this.data = data);
        }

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

    filterRef(start: any, end: any) {
        let startR = start
        let endR = end
        if (startR != '' && endR != '' && endR != 'IRE-2023-TRN-' && startR != 'IRE-2023-TRN-') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_ref: startR, end_ref: endR }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }


    clearParam(mode: string) {
        if (mode == 'ref_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_ref: null, end_ref: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'date_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_date: null, end_date: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'commission_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_comm: null, end_comm: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    searchAgent(event: any) {
        let key = event.target.value
        if (key.length > 0) {
            this.users_list = this.users_list_bkp.filter((location: { fullname: string; }) => {
                return location.fullname.toLowerCase().indexOf(key.toLowerCase()) > -1;
            });
        }
    }

    generateAgents() {
        this.selectedItems = []
        this.users_list.forEach((element_agent: any) => {
            this.selectedItems.push(element_agent.userID);
        });
    }
    generateAgents2() {
        this.selectedItems = []
        this.ag_arr.forEach((element_agent: any) => {
            this.selectedItems.push(element_agent);
        });
    }

    dateRange(date1: any, date2: any) {
        this.router.navigate([], { relativeTo: this.route, queryParams: { start_date: date1, end_date: date2 }, queryParamsHandling: 'merge', skipLocationChange: false });
    }


    agent() {
        this.router.navigate([], { relativeTo: this.route, queryParams: { agent: this.selectedItems }, queryParamsHandling: 'merge', skipLocationChange: false });
    }

    sortTable(type: any) {
        this.sort = !this.sort
        this.sord_type = type

        const originalData: any[] = this.data_bkp;
        if (type == 'user_name') {
            if (this.sort) {
                this.data = originalData.sort((a, b) => (a.user_name < b.user_name) ? -1 : 1);
            } else {
                this.data = originalData.sort((a, b) => (a.user_name > b.user_name) ? -1 : 1);
            }
            this.table.renderRows();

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
        if (event.currentIndex > 0 && event.previousIndex > 0) {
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
    }
    save_preference() {
        this.pref_loader = true;
        let data = { mode: 'commission_report_column', module: 'report', value: JSON.stringify(this.displayedColumns) };
        this.updateAnyData(data);
        this.columns_settings = false
    }

    hiliteRow(id: any) {
        this.selected_row = id
    }

    updateAnyData(send: any) {
        this.read.updateAnyAPI(send)
            .subscribe({
                complete: () => { this.pref_loader = false; },
                next: (res) => {
                    if (res.status == 'success') {
                        if (send.mode == 'commission_report_column') {
                            this.askto_save = false;
                            this.columns_settings = false;
                        }
                    }
                }
            });
    }

    loadAssets() {
        let fields = new Array('branches', 'employees');
        this.read.assetList(fields).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.branches_array = res.data_out.branches
                    this.users_list = res.data_out.employees;
                    this.users_list_bkp = res.data_out.employees;
                }
            }
        });
    }

    downloadCSV(): void {
        console.log(this.filter)
        this.read.downloadCsv(this.filter).subscribe((blob: Blob) => {
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'data.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
        });
    }

    ngOnDestroy() {
        this.sub.unsubscribe();
    }
}
