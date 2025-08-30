import { Component, OnInit, ViewChild, HostListener, ElementRef, Input } from '@angular/core';
import { ReadService } from '../../../_services/read.service';
import { MatPaginator } from '@angular/material/paginator';
import { concat, merge, Observable, of as observableOf, of, Subject, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { catchError, debounceTime, distinctUntilChanged, filter, map, startWith, switchMap, tap } from 'rxjs/operators';
import { CdkDragDrop, moveItemInArray, transferArrayItem } from '@angular/cdk/drag-drop';
import { CreateinvoiceComponent } from './createinvoice/createinvoice.component';
import { ViewdealComponent } from './viewdeal/viewdeal.component';
import { GeneralService } from '../../../_services/general.service';
import { ConnectleadComponent } from '../lms/connectlead/connectlead.component';


@Component({
    selector: 'app-transactions',
    templateUrl: './transactions.component.html',
    styleUrls: ['./transactions.component.scss']
})
export class TransactionsComponent implements OnInit {


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;
    @ViewChild('contextmenu', { read: ElementRef, static: false })
    menuPopup!: ElementRef;
    @ViewChild('grossub', { read: ElementRef, static: false })
    grossub!: ElementRef;
    @ViewChild('intsub', { read: ElementRef, static: false })
    intsub!: ElementRef;
    @Input() agentId!: number;

    displayedColumns: string[] = ['ref', 'first_party', 'second_party', 'completion', 'price', 'total_commission', 'internal_share', 'tally'];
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
    turn_over: any = {}
    internal_share_total: any = {}
    external_share_total: any = {}
    reportLoader: boolean = false
    CU: any = {}
    customer_list$: Observable<any>;
    fpLoading = false;
    fpInput$ = new Subject<string>();
    minLengthTerm = 2;
    selectedfp: any;
    is_ref_filter: boolean = false
    start_ref: any = 'IRE-2024-TRN-'
    end_ref: any = 'IRE-2024-TRN-'
    is_price_filter: boolean = false
    is_comm_filter: boolean = false
    is_gross_filter: boolean = false
    is_net_filter: boolean = false
    is_ext_filter: boolean = false
    start_price: any = ''
    end_price: any = ''
    is_int_filter: boolean = false
    start_int: any = ''
    end_int: any = ''
    start_ext: any = ''
    end_ext: any = ''
    start_net: any = ''
    end_net: any = ''
    start_com: any = ''
    start_gross: any = ''
    end_gross: any = ''
    end_com: any = ''
    current_page: any = 0
    rank: any = '';
    admin_list: any = []
    net_indus: any = 0
    is_vat_filter: boolean = false
    start_vat: any = ''
    end_vat: any = ''
    start_size: any = ''
    end_size: any = ''
    end_payout: any = ''
    start_payout: any = ''
    financial_year: any = 2025
    is_size_filter: boolean = false
    branches_array: any = []
    internal_all: boolean = false
    internals: any = {}
    cat_selected_arr: any = []
    gross_sub: boolean = false
    agent_select: boolean = false
    selectedItems: any = []
    users_list: any = []
    users_list_bkp: any = []
    ag_arr: any = []
    source_list: any = [];
    is_pay_filter: boolean = false
    is_pay_filter_int: boolean = false
    is_pay_filter_ext: boolean = false
    start_payout_int: boolean = false
    start_payout_ext: boolean = false
    end_payout_ext: boolean = false
    end_payout_int: boolean = false
    fy_selected_arr: any = []
    is_show_cancell: boolean = false
    fy_select: boolean = false
    rep_total_comm: any = 0
    rep_total_external: any = 0
    rep_total_gross: any = 0
    rep_total_internal: any = 0
    rep_total_indus: any = 0
    gross_error: any = 0
    net_error: any = 0
    error_status: boolean = false
    filter_cancelled: any = 'NO'
    selectedBranches: string[] = [];
    selectedFinancialYears: string[] = [];
    lead_source_deal_count: any = [];

    refFilterMode: string = 'range';
    manualRefInputs: { value: string }[] = [{ value: '' }];

    trackByIndex(index: number, item: any) {
        return index;
    }

    addManualRefInput() {
        this.manualRefInputs.push({ value: '' });
    }

    removeManualRefInput(index: number) {
        if (this.manualRefInputs.length > 1) {
            this.manualRefInputs.splice(index, 1);
        }
    }

    filterRefManual() {
        const refs = this.manualRefInputs.map(input => input.value.trim()).filter(val => val !== '');
        if (refs.length > 0) {
            this.router.navigate([], {
                relativeTo: this.route,
                queryParams: { ref_manual: refs.join(',') },
                queryParamsHandling: 'merge',
                skipLocationChange: false
            });
        }
    }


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
            let shouldReloadAssets = false;

            if (this.filter.fy) {
                this.financial_year = this.filter.fy
                if (typeof this.filter.fy === 'string') {
                    this.fy_selected_arr = this.filter.fy.split(',');
                } else {
                    this.fy_selected_arr = this.filter.fy;
                }
                shouldReloadAssets = true;
            } else {
                this.financial_year = 2025;
                this.fy_selected_arr = [];
                shouldReloadAssets = true;
            }
            if (this.filter.category) {
                console.log('Initializing category filter with:', this.filter.category);
                if (typeof this.filter.category === 'string') {
                    this.cat_selected_arr = this.filter.category.split(',');
                } else if (Array.isArray(this.filter.category)) {
                    this.cat_selected_arr = this.filter.category;
                } else {
                    this.cat_selected_arr = [this.filter.category];
                }
                console.log('Initialized cat_selected_arr:', this.cat_selected_arr);
            } else {
                this.cat_selected_arr = [];
                console.log('No category filter found, initialized empty array');
            }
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
            if (this.filter.start_net && this.filter.end_net) {
                this.start_net = this.filter.start_net
                this.end_net = this.filter.end_net
            }
            if (this.filter.start_ext && this.filter.end_ext) {
                this.start_ext = this.filter.start_ext
                this.end_ext = this.filter.end_ext
            }
            if (this.filter.start_int && this.filter.end_int) {
                this.start_int = this.filter.start_int
                this.end_int = this.filter.end_int
            }
            if (this.filter.start_vat && this.filter.end_vat) {
                this.start_vat = this.filter.start_vat
                this.end_vat = this.filter.end_vat
            }
            if (this.filter.start_size && this.filter.end_size) {
                this.start_size = this.filter.start_size
                this.end_size = this.filter.end_size
            }
            if (this.filter.start_payout && this.filter.end_payout) {
                this.start_payout = this.filter.start_payout
                this.end_payout = this.filter.end_payout
            }
            if (this.filter.start_payout_internal && this.filter.end_payout_internal) {
                this.start_payout_int = this.filter.start_payout_internal
                this.end_payout_int = this.filter.end_payout_internal
            }
            if (this.filter.start_payout_external && this.filter.end_payout_external) {
                this.start_payout_ext = this.filter.start_payout_external
                this.end_payout_ext = this.filter.end_payout_external
            }

            if (this.filter.agent) {
                this.ag_arr = this.filter.agent
            }
            if (this.filter.cancelled) {
                this.filter_cancelled = this.filter.cancelled
                if (this.filter.cancelled == 'NO') {
                    this.is_show_cancell = false
                } else {
                    this.is_show_cancell = true
                }
            }
            // Only sync if branches_array is already loaded
            if (this.branches_array && this.branches_array.length > 0) {
                this.syncBranchCheckboxes();
            }

            // Reload assets if financial year filter changed
            if (shouldReloadAssets) {
                this.loadAssets();
            }
        });

        const fyParam = this.route.snapshot.queryParamMap.get('fy');
        if (fyParam) {
            this.selectedFinancialYears = fyParam.split(',');
        } else {
            this.selectedFinancialYears = [];
        }

                this.new_columns = this.displayedColumns;
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;

    }


    syncBranchCheckboxes(): void {
        if (!this.branches_array) return;

        const hasActiveFilter = this.filter.branch &&
            (this.filter.branch.length > 0 || this.filter.branch !== '');

        if (hasActiveFilter) {
            const selected = this.normalizeFilterValue(this.filter.branch);
            this.selectedBranches = selected;

            this.branches_array.forEach((branch: any) => {
                branch.selected = selected.includes(branch.slug);
            });
        } else {
            this.selectedBranches = this.branches_array
                .filter((branch: any) => branch.selected)
                .map((branch: any) => branch.slug);
        }
    }
    private normalizeFilterValue(value: any): string[] {
        if (!value) return [];
        if (typeof value === 'string') return value.split(',');
        return Array.isArray(value) ? value : [value];
    }

    onRightClick(event: { clientX: any; clientY: any; }, lead_data: any) {
        this.contextmenu = true;
        this.contexted = lead_data;
        this.contextmenuX = event.clientX + 'px';
        this.contextmenuY = event.clientY + 'px';
        let width = window.innerWidth;
        let height = window.innerHeight;
        if (event.clientX >= width - 250) {
            this.contextmenuX = event.clientX - 250 + 'px'
        }
        if (event.clientY >= height - 320) {
            this.contextmenuY = event.clientY - 320 + 'px'
        }
        return false;
    }

    @HostListener('document:click', ['$event.target'])
    public onClick(target: any) {
        if (this.contextmenu) {
            const clickedInside = this.menuPopup.nativeElement.contains(target);
            if (!clickedInside) {
                this.contextmenu = false;
            }
        }
        if (this.gross_sub) {
            const clickedInsidesub = this.grossub.nativeElement.contains(target);
            if (!clickedInsidesub) {
                this.gross_sub = false;
            }
        }
        if (this.internal_all) {
            const clickedInsideint = this.intsub.nativeElement.contains(target);
            if (!clickedInsideint) {
                this.internal_all = false;
            }
        }
    }

    @HostListener('document:keydown', ['$event'])
    onKeyDown(event: KeyboardEvent) {
        if (this.selected_row != '') {
            let index = this.data.findIndex((x: { id: any; }) => x.id === this.selected_row);
            let ii = index;
            if (event.key == 'ArrowUp') {
                ii = index - 1;
            }
            if (event.key == 'ArrowDown') {
                ii = index + 1;
            }
            if (ii >= 0 && this.data[ii].id) {
                let next = this.data[ii].id;
                this.selected_row = next
            }
        }
    }


    ngAfterViewInit() {

        if (this.agentId) {
            this.filter = {
                ...this.filter,
                si_agent: this.agentId,
            };
        }

        this.loadDeals();
        this.ReportData()
        this.loadAssets()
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
                console.log('Sending filter to backend:', this.filter);
                return this.read!.getDealList(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter);
            }),
                map(data => {
                    this.loader = false;
                    this.resultsLength = data.count;
                    this.CU = data.CU;
                    this.rank = this.CU.rank
                    if (!data.columns) {
                        this.displayedColumns = this.displayedColumns;
                    } else { this.displayedColumns = data.columns; }
                    this.new_columns = this.displayedColumns;

                    if (data.branch_list) {
                        this.branches_array = data.branch_list;
                        this.syncBranchCheckboxes();
                    }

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
                        this.total_indus = this.report_data.total_indus
                        this.net_indus = this.report_data.net_man
                        this.turn_over = this.report_data.turn_over
                        this.internal_share_total = this.report_data.internal_share_total
                        this.external_share_total = this.report_data.external_share_total
                        this.internals = this.report_data.internals

                        this.rep_total_comm = this.total_deals.commission_amount
                        this.rep_total_external = this.total_deals.total_external
                        this.rep_total_gross = this.total_deals.total_gross
                        this.rep_total_internal = this.total_deals.total_internal
                        this.rep_total_indus = this.total_deals.total_indus

                        this.gross_error = parseFloat(this.rep_total_comm) - parseFloat(this.rep_total_external) - parseFloat(this.rep_total_gross)

                        if ((this.gross_error == 0)) {
                            this.gross_error = 0
                            this.error_status = false
                        }
                        this.net_error = parseFloat(this.rep_total_gross) - parseFloat(this.rep_total_internal) - parseFloat(this.rep_total_indus)
                        if (this.net_error == 0) {
                            this.net_error = 0
                            this.error_status = false
                        }

                    }
                }
            });
    }

    downloadCSV(): void {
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

    calculateGross(external: any, commission: any) {
        let gross = commission ? commission : 0;
        if (external > 0) {
            gross = parseFloat(commission) - parseFloat(external)
        }
        return gross;
    }



    navigate(mode: string, value: any) {
      if (mode == 'size_filter') {
          this.router.navigate([], { relativeTo: this.route, queryParams: { start_size: null, end_size: null, unit_size: null }, queryParamsHandling: 'merge', skipLocationChange: false });
      }
      if (mode == 'canc') {
          this.router.navigate([], { relativeTo: this.route, queryParams: { canc: value, cancelled: null }, queryParamsHandling: 'merge', skipLocationChange: false });
      }
      if (mode == 'cancelled') {
          this.router.navigate([], { relativeTo: this.route, queryParams: { canc: null, cancelled: value }, queryParamsHandling: 'merge', skipLocationChange: false });
      }
      if (mode != 'size_filter' && mode != 'cancelled' && mode != 'canc') {
          const queryParams: { [key: string]: any } = { ...this.filter };
          queryParams[mode] = Array.isArray(value) ? value.join(',') : value;
          console.log('navigate called with mode:', mode, 'value:', value);
          console.log('Updated queryParams:', queryParams);
          this.router.navigate([], { relativeTo: this.route, queryParams, queryParamsHandling: 'merge', skipLocationChange: false });
          this.loadDeals();
      }
  }

    clearParam(mode: string) {
        if (mode == 'ref_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_ref: null, end_ref: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'vat_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_vat: null, end_vat: null }, queryParamsHandling: 'merge', skipLocationChange: false });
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
        if (mode == 'commission_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_comm: null, end_comm: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'gross_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_gross: null, end_gross: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'net_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_net: null, end_net: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'int_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_int: null, end_int: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'ext_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_ext: null, end_ext: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'vat_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_vat: null, end_vat: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'payout') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_payout: null, end_payout: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'payout_internal') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_payout_internal: null, end_payout_internal: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'payout_external') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_payout_external: null, end_payout_external: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'ref_manual') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { ref_manual: null }, queryParamsHandling: 'merge', skipLocationChange: false });
            this.manualRefInputs = [{ value: '' }];
        }
        if (mode == 'category') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { category: null }, queryParamsHandling: 'merge', skipLocationChange: false });
            this.cat_selected_arr = [];
        }

    }

    setComRecPercent(percent: any) {
        console.log(percent)
        this.router.navigate([], { relativeTo: this.route, queryParams: { com_rec: percent }, queryParamsHandling: 'merge', skipLocationChange: false });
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

    filterExt(start: any, end: any) {
        let startEX = start
        let endEX = end
        if (startEX != '' && endEX != '') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_ext: startEX, end_ext: endEX }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }
    filterPayout(start: any, end: any) {
        let startPay = start
        let endPay = end
        if (startPay != '' && endPay != '') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_payout: startPay, end_payout: endPay }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }
    filterPayoutInternal(start: any, end: any) {
        let startPayInt = start
        let endPayInt = end
        if (startPayInt != '' && endPayInt != '') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_payout_internal: startPayInt, end_payout_internal: endPayInt }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }
    filterPayoutExternal(start: any, end: any) {
        let startPayExt = start
        let endPayExt = end
        if (startPayExt != '' && endPayExt != '') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_payout_external: startPayExt, end_payout_external: endPayExt }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }
    filterVAT(start: any, end: any) {
        let startVAT = start
        let endVAT = end
        if (startVAT != '' && endVAT != '') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_vat: startVAT, end_vat: endVAT }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }
    filterInt(start: any, end: any) {
        let startIN = start
        let endIN = end
        if (startIN != '' && endIN != '') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_int: startIN, end_int: endIN }, queryParamsHandling: 'merge', skipLocationChange: false });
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
    filterPrice(start: any, end: any) {
        let startP = start
        let endP = end
        if (startP != '' && endP != '') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_price: startP, end_price: endP }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    filterComm(start: any, end: any) {
        let startC = start
        let endC = end
        if (startC != '' && endC != '') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_comm: startC, end_comm: endC }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    goToView(row: { id: any; }) {
        this.router.navigate(['/transactions/update'], { queryParams: { dealid: row.id }, queryParamsHandling: 'merge', skipLocationChange: false });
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
        // }
    }
    save_preference() {
        this.pref_loader = true;
        let data = { mode: 'deal_column', module: 'deal', value: JSON.stringify(this.displayedColumns) };
        this.updateAnyData(data);
        this.columns_settings = false
    }

    deleteTrans(id: any) {
        this.contextmenu = false
        this.updateAnyData({ mode: 'delete_transaction', id: id })
    }

    cancelTrans(id: any) {
        this.contextmenu = false
        this.updateAnyData({ mode: 'cancel_transaction', id: id })
    }
    restoreTrans(id: any) {
        this.contextmenu = false
        this.updateAnyData({ mode: 'restore_transaction', id: id })
    }

    updateAnyData(send: any) {
        this.read.updateAnyAPI(send)
            .subscribe({
                complete: () => { this.pref_loader = false; },
                next: (res) => {
                    if (res.status == 'success') {
                        if (send.mode == 'delete_transaction') { this.ReportData() }
                        if (send.mode == 'lead_column') {
                            this.askto_save = false;
                            this.columns_settings = false;
                        }
                        this.loadDeals('silent');
                        this.ReportData()
                    }
                }
            });
    }

        loadAssets() {
        let fields = new Array('type', 'admin', 'category', 'branches', 'agent', 'lead_source');
        this.read.assetList(fields, this.filter).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.property_type_list = res.data_out.type;
                    this.admin_list = res.data_out.admin;
                    this.category_array = res.data_out.category
                    console.log('Loaded category_array:', this.category_array);
                    this.branches_array = res.data_out.branches
                    this.source_list = res.data_out.source_list
                    this.users_list = res.data_out.agent;
                    this.users_list_bkp = res.data_out.agent;
                    this.lead_source_deal_count = (res.data_out.lead_source_deal_count || []).slice().sort((a: any, b: any) => {
                      if (b.deal_count === a.deal_count) {
                        return a.name.localeCompare(b.name);
                      }
                      return b.deal_count - a.deal_count;
                    });

                    if (!this.filter.agent) {
                        this.generateAgents()
                    } else {
                        this.generateAgents2()
                    }
                    this.syncBranchCheckboxes();
                }
            }
        });
    }

    toggleCancel() {
        if (!this.is_show_cancell) {
            this.navigate("cancelled", 'YES')
        } else if (this.is_show_cancell) {
            this.navigate("cancelled", 'NO')
        }
    }

    hiliteRow(id: any) {
        this.selected_row = id
    }

    generateInvoice() {
        if (this.CU.type == 'AD' || this.CU.type == 'AC') {
            this.contextmenu = false
            let total_amount = 0;
            if (this.contexted.commission_amount && this.contexted.commission_amount > 0) {
                if (this.contexted.vat && this.contexted.vat > 0) {
                    total_amount = parseFloat(this.contexted.commission_amount) + parseFloat(this.contexted.vat)
                }
                else { total_amount = parseFloat(this.contexted.commission_amount) }
            }
            if (total_amount > 0) {
                const dialogRef = this.matdialog.open(CreateinvoiceComponent, {
                    disableClose: true,
                    data: {
                        commission_amount: this.contexted.commission_amount, vat_percentage: this.contexted.vat_percentage, purchase_price: this.contexted.purchase_price, commission_percentage: this.contexted.commission_percentage, deal_ref: this.contexted.ref_number, dealID: this.contexted.id, invoiced_percentage: this.contexted.invoice_percentage, remaining_to_invoice: this.contexted.remaining_to_invoice_percentage, total_amount: total_amount, first_party: { innitial: this.contexted.first_party_initial, name: this.contexted.first_party.name, first_party_id: this.contexted.first_party }
                    },
                    minWidth: '450px',
                    maxWidth: '600px',
                    closeOnNavigation: true,
                    panelClass: 'small-modal'
                });
                this.router.events
                    .subscribe(() => {
                        dialogRef.close();
                    });
                dialogRef.afterClosed().subscribe(result => {
                    this.contexted = null
                    if (result == 'success') {
                        this.loadDeals('silent')
                    }
                });
            }
        } else {
            this.read.alertMe('Access Denied', 'You dont have permission to generate Invoice. Please contact accounts department', 'error')
        }
    }


    openDealDetails(row: any, tab: any) {
        this.contextmenu = false;
        let pos = { left: 0 + 'px', bottom: 0 + 'px', }
        if (this.matdialog.openDialogs.length > 0) {
            pos = { left: this.matdialog.openDialogs.length * 220 + 'px', bottom: 0 + 'px', }
        }
        const dialogRef = this.matdialog.open(ViewdealComponent, {
            disableClose: false,
            data: { id: row.id, tab: tab },
            minWidth: '80vw',
            hasBackdrop: true,
            closeOnNavigation: true,
            position: pos,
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



    trackByFn(item: any) {
        return item.imdbID;
    }

    loadMovies(mode: any) {
        this.customer_list$ = concat(
            of([]),
            this.fpInput$.pipe(
                filter(res => {
                    return res !== null && res.length >= this.minLengthTerm
                }),
                distinctUntilChanged(),
                debounceTime(800),
                tap(() => this.fpLoading = true),
                switchMap(term => {

                    return this.read.searchAny(term, mode).pipe(
                        catchError(() => of([])),
                        tap(() => this.fpLoading = false)
                    )
                })
            )
        );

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


    setDateRange(event: any) {
        let startD = event.start
        let endD = event.end
        let startDate = startD.year + '-' + startD.month + '-' + startD.day
        let endDate = endD.year + '-' + endD.month + '-' + endD.day

        if (endDate && startDate) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_date: startDate, end_date: endDate }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    fixCalclation() {
        this.read.recalcCron().subscribe({
            complete: () => { },
            next: (res) => {
                // if (res.status == 'success') {
                this.loadDeals('slent')
                this.ReportData()
                // }
            }
        });

    }


    openConnect(row: any) {
        let sendData = { dealID: row.id, comment: row.integrate_comment, leadID: row.lms_id }
        const dialogRef = this.matdialog.open(ConnectleadComponent, {
            disableClose: true,
            data: sendData,
            minWidth: '80vw',
            maxWidth: '85vw',
            closeOnNavigation: true,
            panelClass: 'big-modal'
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

    checkisSelected(id: any) {
        return this.selectedItems.includes(id)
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
    searchAgent(event: any) {
        let key = event.target.value
        if (key.length > 0) {
            this.users_list = this.users_list_bkp.filter((location: { full_name: string; }) => {
                return location.full_name.toLowerCase().indexOf(key.toLowerCase()) > -1;
            });
        } else {
            this.users_list = this.users_list_bkp
        }
    }

    agent() {
        let ag_arr = this.selectedItems;
        ag_arr.push('gta');
        this.router.navigate([], { relativeTo: this.route, queryParams: { agent: ag_arr }, queryParamsHandling: 'merge', skipLocationChange: false });
    }

    sortToggle(type: any) {
        let sort_type = type
        if (this.sort == 'DESC') {
            this.sort = 'ASC'
        } else {
            this.sort = 'DESC'
        }
        this.router.navigate([], { relativeTo: this.route, queryParams: { sort: this.sort, sort_type: sort_type }, queryParamsHandling: 'merge', skipLocationChange: false });
    }


    selectCat(id: any) {
        console.log('selectCat called with id:', id);
        console.log('Current cat_selected_arr:', this.cat_selected_arr);
        if (!this.checkisSelectedCat(id)) {
            this.cat_selected_arr.push(id)
            console.log('Added category:', id);
        }
        else {
            const index = this.cat_selected_arr.indexOf(id, 0);
            if (index > -1) {
                this.cat_selected_arr.splice(index, 1);
                console.log('Removed category:', id);
            }
        }
        console.log('Updated cat_selected_arr:', this.cat_selected_arr);
    }

    checkisSelectedCat(data: any) {
        const result = this.cat_selected_arr.includes(data);
        console.log('checkisSelectedCat called with:', data, 'result:', result, 'cat_selected_arr:', this.cat_selected_arr);
        return result;
    }

    isSelected(year: number): boolean {
        return this.fy_selected_arr.includes(year);
    }

    updateFyParameter(newValue_: any) {

        let newValue = newValue_.toString()

        const currentParams = { ...this.route.snapshot.queryParams };
        let fyValues: string[] = [];

        if (currentParams['fy']) {
            if (Array.isArray(currentParams['fy'])) {
                fyValues = currentParams['fy'];
            } else {
                fyValues = currentParams['fy'].split(',');
            }
        }

        if (fyValues.includes(newValue)) {
            fyValues = fyValues.filter(fy => fy !== newValue);
        } else {
            fyValues.push(newValue);
        }

        this.router.navigate([], {
            relativeTo: this.route,
            queryParams: { ...currentParams, fy: fyValues.join(',') },
            queryParamsHandling: 'merge',
            skipLocationChange: false,
        });
    }

    onBranchCheckboxChange(branch: any) {
        if (branch.selected) {
            if (!this.selectedBranches.includes(branch.slug)) {
                this.selectedBranches.push(branch.slug);
            }
        } else {
            this.selectedBranches = this.selectedBranches.filter(slug => slug !== branch.slug);
        }
    }

    applyBranchFilter() {
      this.selectedBranches = this.branches_array
          .filter((branch: any) => branch.selected)
          .map((branch: any) => branch.slug);
      this.navigate('branch', this.selectedBranches);
      this.loadDeals();
  }

    clearBranchFilter() {
        this.selectedBranches = [];
        this.branches_array.forEach((branch: any) => branch.selected = false);
        this.navigate('branch', null);
    }

    onFinancialYearCheckboxChange(year: string) {
        if (this.selectedFinancialYears.includes(year)) {
            this.selectedFinancialYears = this.selectedFinancialYears.filter(y => y !== year);
        } else {
            this.selectedFinancialYears.push(year);
        }
    }

    applyFinancialYearFilter() {
        this.navigate('fy', this.selectedFinancialYears);
        this.loadAssets();
    }

    clearFinancialYearFilter() {
        this.selectedFinancialYears = [];
        this.navigate('fy', null);
        this.loadAssets();
    }

    clearCategoryFilter() {
        this.cat_selected_arr = [];
        this.navigate('category', null);
        this.loadDeals();
    }

    ngOnDestroy() {
        this.sub.unsubscribe();
    }

}
