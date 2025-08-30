import { Component, OnInit, HostListener, ViewChild, ElementRef } from '@angular/core';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { MatPaginator } from '@angular/material/paginator';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from 'src/app/_services/read.service';
import { MatDialog } from '@angular/material/dialog';
import { TaskaddComponent } from '../taskadd/taskadd.component';
import { ViewtaskComponent } from '../viewtask/viewtask.component';
import { TaskupdateComponent } from '../taskupdate/taskupdate.component';
import { GeneralService } from '../../../../_services/general.service';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { CdkDragDrop, moveItemInArray, transferArrayItem } from '@angular/cdk/drag-drop';
import { TransferComponent } from '../transfer/transfer.component';
import { AddtobucketComponent } from '../addtobucket/addtobucket.component';
import { NewdailytaskComponent } from '../newdailytask/newdailytask.component';


@Component({
    selector: 'app-tasklist',
    templateUrl: './tasklist.component.html',
    styleUrls: ['./tasklist.component.scss']
})



export class TasklistComponent implements OnInit {


    search_key: any = ''
    task_list: any = []
    sub_task_list: any = []
    loader: boolean = true;
    subloader: boolean = false
    filter: any = {}
    selectedmain: any = null
    new_columns: any = [];
    resultsLength: any = 0
    data: any = []
    CU: any = {}
    displayedColumns: string[] = ['title', 'priority', 'department', 'due_date', 'status', 'assignee', 'complexity'];

    pref_loader: boolean = false
    askto_save: boolean = false
    columns_settings: boolean = false
    contextmenu: boolean = false
    contexted: any = {}
    contextmenuX: any = '500px';
    contextmenuY: any = '500px';
    pageSize: any = 20

    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;

    @ViewChild('contextmenu', { read: ElementRef, static: false })
    menuPopup!: ElementRef;

    @ViewChild('tablespace', { read: ElementRef, static: false })
    tablespace!: ElementRef;


    department_list: any = []
    emp_list: any = []
    assignee_filter: any = ''
    department_filter: any = ''
    selected_row: any = null
    created_by_filter: any = null
    selected_row_full: any = null
    bucket_filter: any = null
    date_group: any = []
    spec_date_selected: any = null
    complexity_list: any = []
    priority_list: any = []
    bucket_list: any = []
    selection: any = []
    checkable: boolean = false;
    active: any = 'mytask'
    counter: any = {}
    page: any = 1
    type: any = 'mytask'

    constructor(
        public read: ReadService,
        private router: Router,
        public route: ActivatedRoute,
        public generalServices: GeneralService,
        private matdialog: MatDialog


    ) { }

    ngOnInit(): void {
        this.route.queryParams.subscribe(params => {
            this.filter = params;
            if (this.filter.search) {
                this.search_key = this.filter.search
            }
            if (this.filter.spec_date) {
                this.spec_date_selected = this.filter.spec_date
            }
        });
        this.new_columns = this.displayedColumns;
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;
        this.assignee_filter = this.filter.assignee
        this.created_by_filter = this.filter.created_by
        this.department_filter = this.filter.department
        this.bucket_filter = this.filter.bucket
        this.complexity_list = this.generalServices.complexityList()
        this.priority_list = this.generalServices.priorityList();
        this.active = this.filter.type
    }



    ngAfterViewInit() {
        this.getTaskList();
        this.getAssetData()
    }

    addNewTask(mode: any) {
        let sendData = { action: 'add', current_data: {}, CU: this.CU }
        if (mode == 'copy') {
            sendData = { action: 'add', current_data: this.contexted, CU: this.CU }
        }
        else if (mode == 'edit') {
            sendData = { action: mode, current_data: this.contexted, CU: this.CU }
        }
        const dialogRef = this.matdialog.open(TaskaddComponent, {
            disableClose: true,
            data: sendData,
            width: '500px',
            closeOnNavigation: true,
            panelClass: 'regular-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.getTaskList();
            }
        });
    }


    openTask(row: any) {
        let sendData: any = { current_data: row }
        const dialogRef = this.matdialog.open(ViewtaskComponent, {
            disableClose: true,
            data: sendData,
            width: '68vw',
            position: { bottom: 0 + 'px', right: 0 + 'px' },
            closeOnNavigation: true,
            panelClass: 'big-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.getTaskList();
            }
        });
    }

    getTaskList(mode?: any) {
        this.contextmenu = false
        if (mode != 'silent') {
            this.loader = true
        }
        merge(this.paginator.page).pipe(startWith({}), switchMap(() => {
            return this.read!.taskListAPI(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter);
        }),
            map(data => {
                this.loader = false;
                this.resultsLength = data.count;
                if (!data.columns) {
                    this.displayedColumns = this.displayedColumns;
                } else { this.displayedColumns = data.columns; }
                this.new_columns = this.displayedColumns;
                this.CU = data.CU;
                this.date_group = data.date_group
                this.counter = data.counter
                return data.list;
            }),
            catchError((ee) => {
                this.loader = false;
                return observableOf([]);
            })
        ).subscribe(data => this.data = data);
    }

    openDay(day: any) {
        this.router.navigate([], { relativeTo: this.route, queryParams: { spec_date: day }, queryParamsHandling: 'merge', skipLocationChange: false });
    }

    searchTask(value: any) {
        let search = value
        if (search.length >= 1) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: search }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }
    navigateTo(type: any, value: any) {
        const queryParams: { [key: string]: any } = { ...this.filter };
        queryParams[type] = value;
        this.router.navigate([], { relativeTo: this.route, queryParams, queryParamsHandling: 'merge', skipLocationChange: false });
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

    setDueDateRange(event: any) {
        let startD = event.start
        let endD = event.end
        let startDate = startD.year + '-' + startD.month + '-' + startD.day
        let endDate = endD.year + '-' + endD.month + '-' + endD.day
        if (endDate && startDate) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_due: startDate, end_due: endDate }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }


    getAssetData() {
        let fields = new Array('admin', 'employees', 'department', 'bucket');
        this.read.assetList(fields)
            .subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.department_list = res.data_out.department;
                        this.emp_list = res.data_out.employees;
                        this.bucket_list = res.data_out.bucket;
                    }
                }
            });
    }

    openBasicModal(task: any, status: any) {
        let sendData: any = { task_data: task, current_data: {}, status: status }
        const dialogRef = this.matdialog.open(TaskupdateComponent, {
            disableClose: true,
            data: sendData,
            width: '400px',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.getTaskList();
            }
        });
    }

    openTransfer(row: any) {
        let sendData: any = { current_data: row }
        const dialogRef = this.matdialog.open(TransferComponent, {
            disableClose: true,
            data: sendData,
            width: '400px',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.getTaskList();
            }
        });
    }

    save_preference() {
        this.pref_loader = true;
        let data = { mode: 'task_column', module: 'task', value: JSON.stringify(this.displayedColumns) };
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
        this.contextmenu = true;
        this.contexted = lead_data;
        this.hiliteRow(this.contexted)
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
        if (this.selected_row_full) {
            const clickedInside_table = this.tablespace.nativeElement.contains(target);
            if (!clickedInside_table) {
                this.selected_row_full = null;

            }
        }
    }

    editTask() {
        this.contextmenu = false
        this.addNewTask('edit')
    }
    deleteTrans() {
        this.contextmenu = false
        let send = { mode: 'delete-task', id: this.contexted.id }
        this.updateAny(send);
    }
    copyTask() {
        this.contextmenu = false
        this.addNewTask('copy')
    }

    declineTask(id: any, comment: any) {
        let send = {
            id: id, mode: 'update_task', status: 'REJECTED',
            percentage: 0,
            comment: comment
        }
        this.updateAny(send);
    }

    updateAny(sendData: any) {
        this.read.TaskAPI(sendData)
            .subscribe({
                complete: () => { this.pref_loader = false; },
                next: (res) => {
                    if (res.status == 'success') {
                        this.getTaskList('silent')
                    }
                }
            });
    }

    addToTopList(mode: any, value: any) {
        this.selection = []
        let task_list = []
        if (mode == 'bulk') {
            task_list = this.selection
        } else if (mode == 'context') {
            task_list = new Array(this.contexted.id);
        }

        let sendData = { toplist: JSON.stringify(task_list), mode: 'add_to_top', value: value }
        this.updateAny(sendData);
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
    hiliteRow(row: any) {
        this.selected_row = row.id
        this.selected_row_full = row
    }

    isDialogOpen(): boolean {
        return this.matdialog.openDialogs.length > 0;
    }

    @HostListener('document:keydown', ['$event'])
    onKeyDown(event: KeyboardEvent) {
        if (!this.isDialogOpen() && this.selected_row != '') {
            let index = this.data.findIndex((x: { id: any; }) => x.id === this.selected_row);
            let ii = index;
            if (event.key == 'ArrowUp') {
                ii = index - 1;
                this.selected_row_full = this.data[ii]
            }
            if (event.key == 'ArrowDown') {
                ii = index + 1;
                this.selected_row_full = this.data[ii]
            }
            if (this.data[ii] && ii >= 0 && this.data[ii].id) {
                let next = this.data[ii].id;
                this.selected_row = next
            }
            if (event.key == 'Enter' && this.selected_row_full) {
                this.openTask(this.selected_row_full)
            }
        }
    }


    clearselection() {
        this.selection = { selction: [], count: 0 }
    }

    checkisSelected(id: any) {
        return this.selection.includes(id)
    }

    selectLead(id: any) {
        if (!this.checkisSelected(id)) {
            this.selection.push(id)
        }
        else {
            const index = this.selection.indexOf(id, 0);
            if (index > -1) {
                this.selection.splice(index, 1);
            }
        }

    }

    addToBucket(mode: any) {
        let task_list = []
        if (mode == 'bulk') {
            task_list = this.selection
        } else if (mode == 'context') {
            task_list = new Array(this.contexted.id);
        }
        let sendData = { selected_tasks: task_list }
        const dialogRef = this.matdialog.open(AddtobucketComponent, {
            disableClose: true,
            data: sendData,
            width: '400px',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.getTaskList();
            }
        });
    }

    changeTab(tab: any) {
        this.page = 0
        this.active = tab
        this.type = tab
        this.navigateTo('type', tab)
    }

    NewdailyTask() {
        let sendData = {}
        const dialogRef = this.matdialog.open(NewdailytaskComponent, {
            disableClose: true,
            data: sendData,
            width: '70vh',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.getTaskList();
            }
        });
    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
