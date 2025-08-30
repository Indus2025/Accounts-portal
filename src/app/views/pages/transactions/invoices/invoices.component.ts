import { Component, OnInit, ViewChild, AfterViewInit, HostListener, ElementRef } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { MatPaginator } from '@angular/material/paginator';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { CdkDragDrop, moveItemInArray, transferArrayItem } from '@angular/cdk/drag-drop';
import { InvoiceviewComponent } from '../invoiceview/invoiceview.component';
import { AddrecvoucherComponent } from '../addrecvoucher/addrecvoucher.component';
import { GeneralService } from '../../../../_services/general.service';

@Component({
    selector: 'app-invoices',
    templateUrl: './invoices.component.html',
    styleUrls: ['./invoices.component.scss']
})
export class InvoicesComponent implements OnInit {


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;
    @ViewChild('contextmenu', { read: ElementRef, static: false })
    menuPopup!: ElementRef;


    hide_context: boolean = false
    displayedColumns: string[] = ['select', 'invoice_number', 'deal_ref', 'invoice_to', 'commission_type', 'invoiced_percentage', 'category', 'property', 'property_type', 'invoice_date'];
    data: any = [];
    resultsLength: any = 0;
    loader: boolean = true;
    pageSize: any = 20
    filter: any = {}
    sort: any = 'DESC'
    searchval: any = '';
    agent_search: boolean = false;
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
    selection: any = []
    checkable: boolean = false;
    rank: any = ''
    CU: any = {}
    is_ref_filter: boolean = false
    start_ref: any = 'INV-2023-'
    end_ref: any = 'INV-2023-'


    constructor(

        public read: ReadService,
        private router: Router,
        private generalService: GeneralService,
        public route: ActivatedRoute,
        private matdialog: MatDialog

    ) { }

    ngOnInit(): void {

        this.read.checkPermiss('invoice_read')

        this.route.queryParams.subscribe(params => {
            this.filter = params;
            if (this.filter.search) {
                this.searchval = this.filter.search
            }
            if (this.filter.start_ref && this.filter.end_ref) {
                this.start_ref = this.filter.start_ref
                this.end_ref = this.filter.end_ref
            }
        });
        this.new_columns = this.displayedColumns;
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;


    }


    ngAfterViewInit() {
        this.loadInvoices();
    }


    loadInvoices(mode?: any) {
        this.contextmenu = false;
        this.selection = []
        merge(this.paginator.page).pipe(startWith({}), switchMap(() => {
            if (mode != 'silent') {
                this.loader = true;
            }
            return this.read!.getInvoiceList(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter, this.sort);
        }),
            map(data => {
                this.loader = false;
                this.resultsLength = data.count;
                this.rank = this.CU.rank
                if (!data.columns) {
                    this.displayedColumns = this.displayedColumns;
                } else { this.displayedColumns = data.columns; }
                this.new_columns = this.displayedColumns;
                this.loadAssets()
                return data.list;
            }),
            catchError((ee) => {
                this.loader = false;
                return observableOf([]);
            })
        ).subscribe(data => this.data = data);
    }


    searchInvoices(event: any) {
        let search = event.target.value
        if (search.length >= 1) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: search }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    setUserPick(user: any, type: any) {
        if (type == 'invoice_to') {
            this.navigate('invoice_to', user.id)
        }
        if (type == 'added_by') {
            this.navigate('added_by', user.userID)
        }
    }

    navigate(mode: any, value: any) {
        if (mode == 'status') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { status: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'property_type') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { property_type: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'commission_type') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { commission_type: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'property') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { property: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'invoice_to') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { invoice_to: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'added_by') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { added_by: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }

    }

    clearParam(mode: string) {
        if (mode == 'search') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'ref_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_ref: null, end_ref: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'date_filter') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_date: null, end_date: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }


    filterRef(start: any, end: any) {
        let startR = start
        let endR = end
        if (startR != '' && endR != '' && endR != 'INV-2023-' && startR != 'INV-2023-') {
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
        let data = { mode: 'invoice_column', module: 'invoice', value: JSON.stringify(this.displayedColumns) };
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


    updateInvoice(invoice: any) {
        this.contextmenu = false
        let sendData = {
            invoiceID: invoice.invoiceID, invoice_number: invoice.invoice_number
        }
        const dialogRef = this.matdialog.open(InvoiceviewComponent, {
            disableClose: true,
            data: sendData,
            width: '30vw',
            hasBackdrop: false,
            position: { right: 0 + 'px', top: 0 + 'px' },
            panelClass: 'big-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.loadInvoices('silent')
            }
        });

    }


    creditNoteInvoice(id: any) {
        let sender = { mode: 'checknote', id: id }
        this.creditNote(sender)
        this.contextmenu = false

    }

    creditNote(send: any) {
        this.read.updateAnyAPI(send)
            .subscribe({
                complete: () => { this.pref_loader = false; },
                next: (res) => {
                    if (res.status == 'success') {
                        this.loadInvoices('silent');
                    }
                }
            });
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

    inhit() {
        this.checkable = true;
    }


    generateBulk() {

        if (this.selection.length > 0) {
            let sendData = { list: this.selection, action: 'add' }
            const dialogRef = this.matdialog.open(AddrecvoucherComponent, {
                disableClose: true,
                data: sendData,
                width: '70vw',
                hasBackdrop: false,
                position: { top: 20 + 'px' },
                panelClass: 'regular-modal'
            });
            this.router.events
                .subscribe(() => {
                    dialogRef.close();
                });
            dialogRef.afterClosed().subscribe(result => {
                if (result == 'success') {
                    this.loadInvoices('silent')
                }
            });

        }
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



    ngOnDestroy() {
        this.sub.unsubscribe();
    }




}
