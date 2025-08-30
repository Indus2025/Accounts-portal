import { Component, OnInit, ViewChild, HostListener, ElementRef } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { MatPaginator } from '@angular/material/paginator';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { CdkDragDrop, moveItemInArray, transferArrayItem } from '@angular/cdk/drag-drop';
import { GeneralService } from '../../../../_services/general.service';


@Component({
    selector: 'app-report',
    templateUrl: './report.component.html',
    styleUrls: ['./report.component.scss']
})
export class ReportComponent implements OnInit {


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;
    @ViewChild('contextmenu', { read: ElementRef, static: false })
    menuPopup!: ElementRef;

    hide_context: boolean = false
    displayedColumns: string[] = ['ref', 'first_party', 'second_party', 'category', 'location', 'amount', 'total_commission', 'property_type', 'agent_commission', 'deal_date', 'commission_type'];
    data: any = [];
    resultsLength: any = 0;
    deal_list: any = [];
    loader: boolean = true;
    pageSize: any = 60
    filter: any = {}
    sort: any = 'DESC'
    searchval: any = '';
    agent_search: boolean = false;
    final_ref: any = ''
    new_columns: any = [];
    askto_save: boolean = false;
    pref_loader: boolean = false;
    columns_settings: boolean = false;
    contextmenu: boolean = false;
    contextmenuX: any = '500px';
    contextmenuY: any = '500px';
    contexted: any;
    agentID: any = ''
    user_data: any
    property_type_list: any = []
    counter_array: any = {}
    category_array: any = []

    constructor(

        public read: ReadService,
        private router: Router,
        public route: ActivatedRoute,
        public generalService: GeneralService

    ) { }

    ngOnInit(): void {



        this.route.queryParams.subscribe(params => {
            this.filter = params;
            if (this.filter.search) {
                this.searchval = this.filter.search
            }
            if (this.filter.agent) {
                this.agentID = this.filter.agent
            }
        });
        this.new_columns = this.displayedColumns;
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;


    }


    ngAfterViewInit() {
        if (this.agentID && this.agentID != '') {
            this.loadDeals();
        } else {
            this.router.navigate(['/users/agents/list'], { queryParams: { type: 4 }, skipLocationChange: false });
        }
    }


    loadDeals(mode?: any) {
        this.contextmenu = false;
        merge(this.paginator.page).pipe(startWith({}), switchMap(() => {
            if (mode != 'silent') {
                this.loader = true;
            }
            return this.read!.getDealReport(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter, this.sort);
        }),
            map(data => {
                this.loader = false;
                this.resultsLength = data.count;

                if (!data.columns) {
                    this.displayedColumns = this.displayedColumns;
                } else { this.displayedColumns = data.columns; }
                this.new_columns = this.displayedColumns;
                this.user_data = data.user_data
                this.counter_array = data.counter_array
                this.loadAssets()
                return data.list;
            }),
            catchError((ee) => {

                this.loader = false;
                return observableOf([]);
            })
        ).subscribe(data => this.data = data);
    }


    searchDeal(event: any) {
        let search = event.target.value
        if (search.length >= 1) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: search }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    navigate(mode: any, value: any) {
        if (mode == 'commission_type') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { commission_type: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'agent') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { agent: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'completion') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { completion: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'type') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { type: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'category') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { category: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    clearParam(mode: string) {
        if (mode == 'search') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'completion') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { completion: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    goToView(row: { id: any; }) {

        this.router.navigate(['/transactions/update'], { queryParams: { dealid: row.id }, queryParamsHandling: 'merge', skipLocationChange: false });
    }

    loadAssets() {
        let fields = new Array('type', 'category');
        this.read.assetList(fields).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.property_type_list = res.data_out.type;
                    this.category_array = res.data_out.category
                }
            }
        });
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
        // if (event.currentIndex > 0 && event.previousIndex > 0) {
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
        let data = { mode: 'agent_report_column', module: 'report', value: JSON.stringify(this.displayedColumns) };
        this.updateAnyData(data);
    }

    deleteTrans(id: any) {
        this.contextmenu = false
        this.updateAnyData({ mode: 'delete_transaction', id: id })
    }

    updateAnyData(send: any) {
        this.read.updateAnyAPI(send)
            .subscribe({
                complete: () => { this.pref_loader = false; },
                next: (res) => {
                    if (res.status == 'success') {
                        if (send.mode == 'delete_transaction') { this.loadDeals('silent') }
                        if (send.mode == 'agent_report_column') {
                            this.askto_save = false;
                            this.columns_settings = false;
                        }
                    }
                }
            });
    }



    onRightClick(event: { clientX: string; clientY: string; }, lead_data: any) {
        this.hide_context = false
        this.contextmenu = true;
        this.contexted = lead_data;
        this.contextmenuX = event.clientX + 'px';
        this.contextmenuY = event.clientY + 'px';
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
    }


    dealView(id: any) {
        this.router.navigate(['/transactions/update'], { queryParams: { dealid: id }, queryParamsHandling: 'merge', skipLocationChange: false });
    }


    checkScore(score: number) {

        if (score > 50 && score < 75) {
            return "primary";
        }
        else if (score >= 75) {
            return "success";
        }
        else if (score <= 50 && score > 30) {
            return "warning";
        }
        else {
            return "danger";
        }

    }

    ngOnDestroy() {
        this.sub.unsubscribe();
    }






}

