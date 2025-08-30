import { Component, OnInit, ViewChild, HostListener, ElementRef } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { MatPaginator } from '@angular/material/paginator';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { CdkDragDrop, moveItemInArray, transferArrayItem } from '@angular/cdk/drag-drop';
import { ViewboxComponent } from '../viewbox/viewbox.component';
import { GeneralService } from '../../../../_services/general.service';


@Component({
    selector: 'app-leads',
    templateUrl: './leads.component.html',
    styleUrls: ['./leads.component.scss']
})
export class LeadsComponent implements OnInit {


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;
    @ViewChild('contextmenu', { read: ElementRef, static: false })
    menuPopup!: ElementRef;

    campaign_list: any = []
    hide_context: boolean = false
    displayedColumns: string[] = ['select', 'leadID', 'name', 'phone', 'source', 'agent', 'response', 'status', 'campaign', 'community', 'assign_date', 'date', 'country', 'category'];
    data: any = [];
    resultsLength: any = 0;
    loader: boolean = true;
    pageSize: any = 20
    filter: any = {}
    sort: any = 'DESC'
    searchval: any = '';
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
    sort_by: any = 'date'
    lead_status_array: any = []
    status_filter: any = ''
    response_list: any = []
    community_list: any = []
    response_filter: any = []
    community_filter: any
    source_array: any = []
    source_filter: any
    agent_filter: any = []
    agent_list: any = []
    verification_filter = []
    verification_status_list: any = []
    campaign_filter: any = []
    selection: any = []
    all_selected: boolean = false
    multi_temp_filter: any = []

    constructor(

        public read: ReadService,
        private router: Router,
        public route: ActivatedRoute,
        private matdialog: MatDialog,
        private generalService:GeneralService

    ) { }

    ngOnInit(): void {



        this.route.queryParams.subscribe(params => {
            this.filter = params;
            this.searchval = (this.filter.search) ? this.filter.search : []
            this.response_filter = (this.filter.response) ? this.filter.response : []
            this.community_filter = (this.filter.community) ? this.filter.community : []
            this.status_filter = (this.filter.status) ? this.filter.status : []
            this.agent_filter = (this.filter.agent) ? this.filter.agent : []
            this.campaign_filter = (this.filter.campaign) ? this.filter.campaign : []
            this.verification_filter = (this.filter.verify) ? this.filter.verify : []
        });
        this.new_columns = this.displayedColumns;
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;


    }


    ngAfterViewInit() {
        this.loadData();
        this.loadLMSAssets()
    }


    loadData(mode?: any) {
        this.contextmenu = false;
        merge(this.paginator.page).pipe(startWith({}), switchMap(() => {
            if (mode != 'silent') {
                this.loader = true;
            }
            return this.read!.getLMSLeads(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter, this.sort, this.sort_by);
        }),
            map(data => {
                this.loader = false;
                this.resultsLength = data.count;

                if (!data.columns) {
                    this.displayedColumns = this.displayedColumns;
                } else { this.displayedColumns = data.columns; }
                this.new_columns = this.displayedColumns;
                return data.list;
            }),
            catchError((ee) => {
                this.loader = false;
                return observableOf([]);
            })
        ).subscribe(data => this.data = data);
    }


    checkisSelected(leadID: any) {
        return this.selection.includes(leadID)
    }

    selectLead(leadID: any) {
        if (!this.checkisSelected(leadID)) {
            this.selection.push(leadID)
        }
        else {
            const index = this.selection.indexOf(leadID, 0);
            if (index > -1) {
                this.selection.splice(index, 1);
            }
        }
    }

    selectAll() {
        this.selection = []

        if (!this.all_selected) {
            this.data.forEach((element: any) => {
                this.selection.push(element.id)
            });
            this.all_selected = true
        }
        else if (this.all_selected) {
            this.all_selected = false
        }
    }

    isAllSelected() {
        const numSelected = this.selection.length;
        const numRows = this.data.length;
        return numSelected === numRows;
    }

    clearselection() {
        this.selection = { selction: [], count: 0 }
    }





    searchInvoices(event: any) {
        let search = event.target.value
        if (search.length >= 1) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: search }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    navigate(mode: any, value: any) {
        if (mode == 'category') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { category: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'community') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { community: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'verify') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { verify: this.multi_temp_filter }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    multifilter(values: any) {

        values.forEach((element: any) => {
            this.multi_temp_filter.push(element.code)
        });
    }

    clearParam(mode: string) {
        if (mode == 'search') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }

    }
    sortData(type: any) {
        this.sort_by = type
        if (this.sort == 'DESC') { this.sort = 'ASC' } else { this.sort = 'DESC' }
        this.loadData();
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
        let data = { mode: 'lead_column', module: 'lead', value: JSON.stringify(this.displayedColumns) };
        this.updateAnyData(data);
    }


    updateAnyData(send: any) {
        this.read.updateAnyAPI(send)
            .subscribe({
                complete: () => { this.pref_loader = false; },
                next: (res) => {
                    if (res.status == 'success') {
                        if (send.mode == 'invoice_column') {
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

    loadLMSAssets() {
        let fields = new Array('status', 'type', 'campaign', 'response', 'community', 'all_agent', 'source', 'verification_status');
        this.read.getLMSAssets(fields).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.lead_status_array = res.data_out.status;
                    this.category_array = this.generalService.leadCategoryList()
                    this.agent_list = res.data_out.all_agent
                    this.property_type_list = res.data_out.type;
                    this.response_list = res.data_out.response;
                    this.community_list = res.data_out.community;
                    this.campaign_list = res.data_out.campaign;
                    this.source_array = res.data_out.source;
                    this.verification_status_list = res.data_out.verification_status
                }
            }
        });
    }

    viewLead(lead: any) {

        this.contextmenu = false
        let sendData = {
            leadID: lead.id
        }
        const dialogRef = this.matdialog.open(ViewboxComponent, {
            disableClose: true,
            data: sendData,
            width: '60vw',
            hasBackdrop: true,
            position: { right: 0 + 'px', top: 0 + 'px' },
            panelClass: 'big-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.loadData();
            }
        });

    }

    openAssign(leadID: any) {

    }


    ngOnDestroy() {
        this.sub.unsubscribe();
    }






}
