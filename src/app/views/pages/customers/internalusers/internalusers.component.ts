import { Component, OnInit, ViewChild, HostListener, ElementRef } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { MatPaginator } from '@angular/material/paginator';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { CdkDragDrop, moveItemInArray, transferArrayItem } from '@angular/cdk/drag-drop';
import { AddinternaluserComponent } from './../addinternaluser/addinternaluser.component';
import { ViewagentComponent } from '../viewagent/viewagent.component';
import { GeneralService } from '../../../../_services/general.service';


@Component({
    selector: 'app-internalusers',
    templateUrl: './internalusers.component.html',
    styleUrls: ['./internalusers.component.scss']
})
export class InternalusersComponent implements OnInit {


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;
    @ViewChild('contextmenu', { read: ElementRef, static: false })
    menuPopup!: ElementRef;


    displayedColumns: string[] = ['name', 'phone', 'type', 'nationality', 'email', 'job', 'created_date', 'status'];
    data: any = [];
    resultsLength: any = 0;
    customer_list: any = [];
    loader: boolean = true;
    pageSize: any = 50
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
    CU: any = {}
    user_types: any = []
    agent_select: boolean = false
    users_list: any = []
    users_list_bkp: any = []
    selectedItems: any = []
    ag_arr: any = []

    constructor(

        public read: ReadService,
        public generalService: GeneralService,
        private router: Router,
        public route: ActivatedRoute,
        private matdialog: MatDialog

    ) { }

    ngOnInit(): void {

        this.read.checkPermiss('employee_read')
        this.route.queryParams.subscribe(params => {
            this.filter = params;
            if (this.filter.search) {
                this.searchval = this.filter.search
            }
        });
        this.new_columns = this.displayedColumns;
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;
        this.user_types = this.generalService.userTypes()
    }


    ngAfterViewInit() {
        this.loadData();
        this.loadAssets()
    }


    loadData(mode?: any) {
        this.contextmenu = false;
        merge(this.paginator.page).pipe(startWith({}), switchMap(() => {
            if (mode != 'silent') {
                this.loader = true;
            }
            return this.read!.internalUsersListAPI(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter, this.sort);
        }),
            map(data => {
                this.loader = false;
                this.resultsLength = data.count;

                if (!data.columns) {
                    this.displayedColumns = this.displayedColumns;
                } else { this.displayedColumns = data.columns; }
                this.new_columns = this.displayedColumns;
                this.CU = data.CU;

                return data.list;
            }),
            catchError((ee) => {
                this.loader = false;
                return observableOf([]);
            })
        ).subscribe(data => this.data = data);
    }

    loadAssets() {
        let fields = new Array('seniors');
        this.read.assetList(fields).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.users_list = res.data_out.seniors;
                    this.users_list_bkp = res.data_out.seniors;
                    this.generateAgents2()
                }
            }
        });
    }

    generateAgents2() {
        this.selectedItems = []
        this.ag_arr.forEach((element_agent: any) => {
            this.selectedItems.push(element_agent);
        });
    }

    agent() {
        let ag_arr = this.selectedItems;
        ag_arr.push('gta');
        this.router.navigate([], { relativeTo: this.route, queryParams: { rpm: ag_arr }, queryParamsHandling: 'merge', skipLocationChange: false });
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
        console.log(this.selectedItems)
    }

    checkisSelected(id: any) {
        return this.selectedItems.includes(id)
    }


    searchCustomer(event: any) {
        let search = event.target.value
        if (search.length >= 1) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: search }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    navigate(mode: any, value: any) {
        if (mode == 'search') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'status') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { status: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'branch') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { branch: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'type') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { type: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'country') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { country: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }

    }

    clearParam(mode: string) {
        if (mode == 'join_date') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_date: null, end_date: null }, queryParamsHandling: 'merge', skipLocationChange: false });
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

    openSelect() {
        this.agent_select = !this.agent_select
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
        if (event.currentIndex > 1 && event.previousIndex > 1) {
            console.log(event.previousIndex, event.currentIndex)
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
        let data = { mode: 'internal_user_column', module: 'internal_user', value: JSON.stringify(this.displayedColumns) };
        this.read.updateAnyAPI(data)
            .subscribe({
                complete: () => { this.pref_loader = false; },
                next: (res) => {
                    if (res.status == 'success') {
                        this.askto_save = false;
                        this.columns_settings = false;
                    }
                }

            });
    }


    onRightClick(event: { clientX: string; clientY: string; }, lead_data: any) {
        console.log(lead_data)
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



    openUserDetails(row: any, tab: any) {
        this.contextmenu = false;
        const dialogRef = this.matdialog.open(ViewagentComponent, {
            disableClose: true,
            data: { id: row.id, tab: tab, rank: row.rank },
            minWidth: '80vw',
            closeOnNavigation: true,
            panelClass: 'big-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.loadData()
            }
        });

    }


    editUser(customer: any, mode: any, step: any) {
        let sendData: any = { from: 'list' }
        if (mode == 'edit') { sendData = { id: customer.id, from: 'list', step: step } }
        this.contextmenu = false;
        const dialogRef = this.matdialog.open(AddinternaluserComponent, {
            disableClose: true,
            data: sendData,
            width: '65vw',
            closeOnNavigation: true,
            panelClass: 'regular-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                console.log(result)
                this.loadData();
            }
        });
    }


    readAny(send_: any) {
        this.contextmenu = false;
        this.read.generalReadAPI(send_).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.loadData()
                }
            }
        });


    }


    ngOnDestroy() {
        this.sub.unsubscribe();
    }






}
