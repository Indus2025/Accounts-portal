import { Component, OnInit, ViewChild, AfterViewInit, HostListener, ElementRef } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { MatPaginator } from '@angular/material/paginator';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { CdkDragDrop, moveItemInArray, transferArrayItem } from '@angular/cdk/drag-drop';
import { AddexternaluserComponent } from '../addexternaluser/addexternaluser.component';
import { ViewexternaluserComponent } from '../viewexternaluser/viewexternaluser.component';


@Component({
    selector: 'app-externalusers',
    templateUrl: './externalusers.component.html',
    styleUrls: ['./externalusers.component.scss']
})
export class ExternalusersComponent implements OnInit {


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;
    @ViewChild('contextmenu', { read: ElementRef, static: false })
    menuPopup!: ElementRef;


    displayedColumns: string[] = ['name', 'phone', 'email', 'type', 'nationality', 'date_of_birth', 'address', 'gender', 'created_date', 'created_by', 'action'];
    data: any = [];
    resultsLength: any = 0;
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
    sort_by: any = 'date'

    constructor(

        public read: ReadService,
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


    }


    ngAfterViewInit() {
        this.loadData();
    }


    loadData(mode?: any) {
        this.contextmenu = false;
        merge(this.paginator.page).pipe(startWith({}), switchMap(() => {
            if (mode != 'silent') {
                this.loader = true;
            }
            return this.read!.externalUsersListAPI(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter, this.sort, this.sort_by);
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
                console.log(ee)
                this.loader = false;
                return observableOf([]);
            })
        ).subscribe(data => this.data = data);
    }


    searchUser(event: any) {
        let search = event.target.value
        if (search.length >= 1) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: search }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    navigate(mode: any, value: any) {
        if (mode == 'search') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'type') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { type: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }

    }

    clearParam(mode: string) {
        if (mode == 'search') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }

    }




    customColumn(event: { checked: any; }, item: any) {
        let key = this.new_columns.indexOf(item)
        if (event.checked) {
            this.new_columns.push(item);
        } else { this.new_columns.splice(key, 1); }
        this.displayedColumns = this.new_columns
        this.askto_save = true;
        console.log(this.displayedColumns)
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



    openDetails(row: any, tab: any) {
        this.contextmenu = false;
        const dialogRef = this.matdialog.open(ViewexternaluserComponent, {
            disableClose: true,
            data: { id: row, tab: tab },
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

    sortData(type: any) {
        this.sort_by = type
        if (this.sort == 'DESC') { this.sort = 'ASC' } else { this.sort = 'DESC' }
        this.loadData();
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





    editUser(user: any, mode: any, step: any) {
        let sendData: any = { from: 'list' }
        if (mode == 'edit') { sendData = { id: user.id, from: 'list', step: step } }
        this.contextmenu = false;
        const dialogRef = this.matdialog.open(AddexternaluserComponent, {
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

    deleteUser(id: any) {
        this.contextmenu = false
        this.updateAnyData({ mode: 'delete_external_user', id: id })
    }

    save_preference() {
        this.pref_loader = true;
        let data = { mode: 'external_user_column', value: JSON.stringify(this.displayedColumns), module: 'external_user' };
        this.updateAnyData(data);
    }

    updateAnyData(send: any) {
        this.read.updateAnyAPI(send)
            .subscribe({
                complete: () => { this.pref_loader = false; },
                next: (res) => {
                    if (res.status == 'success') {
                        if (send.mode == 'delete_external_user') { this.loadData('silent') }
                        if (send.mode == 'external_user_column') {
                            this.askto_save = false;
                            this.columns_settings = false;
                        }
                    }
                }
            });
    }

    ngOnDestroy() {
        this.sub.unsubscribe();
    }






}
