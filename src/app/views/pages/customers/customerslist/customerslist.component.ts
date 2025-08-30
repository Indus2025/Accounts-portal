import { Component, OnInit, ViewChild, HostListener, ElementRef } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { MatPaginator } from '@angular/material/paginator';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { CdkDragDrop, moveItemInArray, transferArrayItem } from '@angular/cdk/drag-drop';
import { NewcustomerComponent } from './../newcustomer/newcustomer.component';
import { CustomerviewComponent } from './../customerview/customerview.component';
import { GeneralService } from '../../../../_services/general.service';


@Component({
    selector: 'app-customerslist',
    templateUrl: './customerslist.component.html',
    styleUrls: ['./customerslist.component.scss']
})
export class CustomerslistComponent implements OnInit {


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;
    @ViewChild('contextmenu', { read: ElementRef, static: false })
    menuPopup!: ElementRef;


    displayedColumns: string[] = ['ref_number', 'name', 'phone', 'customer_type', 'nationality', 'date_of_birth', 'date', 'added_by'];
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
    sort_by: any = 'date'
    country_array: any = []
    CU: any = {}
    rank: any = ''

    constructor(

        public read: ReadService,
        public generalService: GeneralService,
        private router: Router,
        public route: ActivatedRoute,
        private matdialog: MatDialog

    ) { }

    ngOnInit(): void {

        this.read.checkPermiss('customer_read')


        this.route.queryParams.subscribe(params => {
            this.filter = params;
            if (this.filter.search) {
                this.searchval = this.filter.search
            }
        });
        this.new_columns = this.displayedColumns;
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;
        this.country_array = this.generalService.getCountryListJSON()

    }


    ngAfterViewInit() {
        this.loadData();
    }


    loadData(mode?: any) {
        this.contextmenu = false;
        if (this.paginator) {
            merge(this.paginator.page).pipe(startWith({}), switchMap(() => {
                if (mode != 'silent') {
                    this.loader = true;
                }
                return this.read!.getcustomersList(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter, this.sort, this.sort_by);
            }),
                map(data => {
                    this.loader = false;
                    this.resultsLength = data.count;
                    this.CU = data.CU;
                    this.rank = data.rank;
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
    }


    searchCustomer(event: any) {
        let search = event.target.value
        if (search.length >= 1) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: search }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    navigateTo(mode: any, value: any) {
        if (mode == 'search') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'status') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { status: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'type') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { type: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'nationality') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { nationality: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'completion') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { completion: value }, queryParamsHandling: 'merge', skipLocationChange: false });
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
            transferArrayItem(
                event.previousContainer.data,
                event.container.data,
                event.previousIndex,
                event.currentIndex
            );
            this.askto_save = true;
        }
        // }
    }
    updateAnyData(mode: any, id: any) {
        this.pref_loader = true;
        let data = {}
        if (mode == 'customer_column') {
            data = { mode: 'customer_column', value: JSON.stringify(this.displayedColumns), module: 'customer' };
        }
        if (mode == 'delete_customer') {
            data = { mode: 'delete_customer', id: id };
        }
        this.read.updateAnyAPI(data)
            .subscribe({
                complete: () => { this.pref_loader = false; },
                next: (res) => {
                    if (res.status == 'success') {
                        this.askto_save = false;
                        this.columns_settings = false;
                        if (mode == 'delete_customer') {
                            this.loadData('silent');
                            this.read.alertMe('Deleted', res.message, 'success')
                        }
                    } else {
                        this.read.alertMe('Failed', res.message, 'error')
                    }
                }
            });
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
    }



    openCustomerDetails(row: any, tab: any) {
        this.contextmenu = false;
        const dialogRef = this.matdialog.open(CustomerviewComponent, {
            disableClose: true,
            data: { id: row, tab: tab },
            width: '95vw',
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

    editCustomer(customer: any, mode: any, step: any) {
        let sendData: any = { from: 'list' }
        if (mode == 'edit') { sendData = { id: customer.id, from: 'list', step: step } }
        this.contextmenu = false;
        const dialogRef = this.matdialog.open(NewcustomerComponent, {
            disableClose: true,
            data: sendData,
            width: '65vw',
            closeOnNavigation: true,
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


    syncCompletion(id: any) {
        let sendData = { id: id, mode: 'check-completion' }
        this.readAny(sendData);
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
