import { Component, ElementRef, OnInit, ViewChild, HostListener } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { MatPaginator } from '@angular/material/paginator';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { CdkDragDrop, moveItemInArray, transferArrayItem } from '@angular/cdk/drag-drop';
import { GeneralService } from '../../../../_services/general.service';
import { CustomerviewComponent } from '../../customers/customerview/customerview.component';
import { ViewdealComponent } from '../viewdeal/viewdeal.component';
import { NewcustomerComponent } from '../../customers/newcustomer/newcustomer.component';
import { EditattachmentComponent } from '../editattachment/editattachment.component';
import * as XLSX from 'xlsx';
import { saveAs } from 'file-saver';
import { StrictCapitalizePipe } from '../../../../_pipes/trict-capitalize.pipe';
import { EllipsisPipe } from '../../../../_pipes/ellipsis.pipe';


@Component({
    selector: 'app-amlreport',
    templateUrl: './amlreport.component.html',
    styleUrls: ['./amlreport.component.scss']
})
export class AmlreportComponent implements OnInit {

    refSortDirection: 'asc' | 'desc' | '' = '';


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;
    @ViewChild('contextmenu', { read: ElementRef, static: false })
    menuPopup!: ElementRef;

    displayedColumns: string[] = ['ref', 'first_party', 'second_party', 'completion', 'price', 'total_commission'];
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
    property_type_list: any = []
    category_array: any = []
    selected_row: any = ''
    CU: any = {}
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
    financial_year: any = 2025
    contextmenu: boolean = false;
    contextmenuX: any = '500px';
    contextmenuY: any = '500px';
    contexted: any;
    country_list: any = []
    fund_source_list: any = []
    next_page_reload: any = ''
    showhoverparty: boolean = false
    jp_plist: any = []
    jp_type: any = ''

    private strictCapitalizePipe = new StrictCapitalizePipe();
    private ellipsisPipe = new EllipsisPipe();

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
            if (this.filter.fy) {
                this.financial_year = this.filter.fy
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

        });
        this.new_columns = this.displayedColumns;
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;
        this.loadAssets()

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


    ngAfterViewInit() {
            this.loadDeals();
    }

        toggleRefSort() {
            // Toggle sort direction
            if (this.refSortDirection === 'asc') {
                this.refSortDirection = 'desc';
            } else if (this.refSortDirection === 'desc') {
                this.refSortDirection = '';
            } else {
                this.refSortDirection = 'asc';
            }
            this.sortRefData();
        }

        sortRefData() {
            if (!this.data || !Array.isArray(this.data)) return;
            if (!this.refSortDirection) return;
            this.data = [...this.data].sort((a, b) => {
                const refA = (a.ref_number || '').toString();
                const refB = (b.ref_number || '').toString();
                if (this.refSortDirection === 'asc') {
                    return refA.localeCompare(refB, undefined, { numeric: true, sensitivity: 'base' });
                } else {
                    return refB.localeCompare(refA, undefined, { numeric: true, sensitivity: 'base' });
                }
            });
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
        if (this.paginator) {
            merge(this.paginator.page).pipe(startWith({}), switchMap(() => {
                if (mode != 'silent') {
                    this.loader = true;
                }
                this.current_page = this.paginator.pageIndex
                return this.read!.getAMLSummary(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter, this.sort);
            }),
                map(data => {
                    this.loader = false;
                    this.resultsLength = data.count;
                    this.CU = data.CU;
                    this.rank = this.CU.rank
                    // if (this.CU.rank != 1) { }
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



    navigate(mode: string, value: any) {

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

    }


    filterGross(start: any, end: any) {
        let startG = start
        let endG = end
        if (startG != '' && endG != '') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_gross: startG, end_gross: endG }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    filterExt(start: any, end: any) {
        let startEX = start
        let endEX = end
        if (startEX != '' && endEX != '') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_ext: startEX, end_ext: endEX }, queryParamsHandling: 'merge', skipLocationChange: false });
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
    }
    save_preference() {
        this.pref_loader = true;
        let data = { mode: 'aml_summary_column', module: 'aml_summary', value: JSON.stringify(this.displayedColumns) };
        this.updateAnyData(data);
        this.columns_settings = false
    }

    updateAnyData(send: any) {
        this.read.updateAnyAPI(send)
            .subscribe({
                complete: () => { this.pref_loader = false; },
                next: (res) => {
                    if (res.status == 'success') {
                        if (send.mode == 'delete_transaction') { this.loadDeals('silent') }
                        if (send.mode == 'lead_column') {
                            this.askto_save = false;
                            this.columns_settings = false;
                        }
                    }
                }
            });
    }


    loadAssets() {
        let fields = new Array('type', 'admin', 'category');
        this.read.assetList(fields).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.property_type_list = res.data_out.type;
                    this.admin_list = res.data_out.admin;
                    this.category_array = res.data_out.category
                    this.country_list = this.geeralService.getCountryListJSON()
                    this.fund_source_list = this.geeralService.getFundArray();
                }
            }
        });
    }

    hiliteRow(id: any) {
        this.selected_row = id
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

    setDateRange(event: any) {
        let startD = event.start
        let endD = event.end
        let startDate = startD.year + '-' + startD.month + '-' + startD.day
        let endDate = endD.year + '-' + endD.month + '-' + endD.day

        if (endDate && startDate) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_date: startDate, end_date: endDate }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }


    openCustomer(id: any, tab: any) {
        console.log(id)
        const dialogRef = this.matdialog.open(CustomerviewComponent, {
            disableClose: true,
            data: { id: id, tab: tab },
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
                this.loadDeals('silent');
            }
        });

    }

    openEditCustomer(id: any, step: any) {
        let sendData = { id: id, from: 'list', step: step }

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
                this.loadDeals('silent');
            }
        });
    }

    openJoint(row: any, party: any) {

        this.jp_plist = {}
        this.showhoverparty = true
        this.jp_type = party
        let send = { mode: 'get_joint_party', id: row.id, party: party }
        this.read.getAnyUserData(send)
            .subscribe({
                complete: () => { this.pref_loader = false; },
                next: (res) => {
                    if (res.status == 'success') {
                        this.jp_plist = res.list
                    }
                }
            });
    }

    openDoc(docdata: any, type: any) {

        let sendData: any = { type: '', for: type, ref: docdata.id, attachment: docdata }
        const dialogRef = this.matdialog.open(EditattachmentComponent, {
            disableClose: true,
            data: sendData,
            maxWidth: '98vw',
            minWidth: '97vw',
            closeOnNavigation: true,
            panelClass: 'big-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {

            if (result == 'success') {
                this.loadDeals()
            }
        });

    }

    exportToCSV(dataOverride?: any[]) {
        const data = dataOverride || this.data;
        const csvRows = [];

        // Create headers
        const headers = this.displayedColumns.map(col => this.geeralService.removeUnderscore(col).toString());
        csvRows.push(headers.join(','));

        // Process data rows
        for (const row of data) {
            const rowData = this.displayedColumns.map(col => {
                let val = this.extractValue(row, col);
                // Escape quotes and wrap in quotes
                val = String(val).replace(/"/g, '""');
                return `"${val}"`;
            });
            csvRows.push(rowData.join(','));
        }

        const csvString = csvRows.join('\r\n');
        const blob = new Blob([csvString], { type: 'text/csv;charset=utf-8;' });
        saveAs(blob, `aml_report_${new Date().toISOString().split('T')[0]}.csv`);
    }

    exportToExcel(dataOverride?: any[]) {
        const data = dataOverride || this.data;
        const exportData = data.map((row: any) => {
            const obj: any = {};
            this.displayedColumns.forEach(col => {
                const val = this.extractValue(row, col);
                obj[this.geeralService.removeUnderscore(col).toString()] = val;
            });
            return obj;
        });

        const worksheet: XLSX.WorkSheet = XLSX.utils.json_to_sheet(exportData);
        const workbook: XLSX.WorkBook = {
            Sheets: { 'AML Report': worksheet },
            SheetNames: ['AML Report']
        };
        const excelBuffer: any = XLSX.write(workbook, { bookType: 'xlsx', type: 'array' });
        const blob = new Blob([excelBuffer], { type: 'application/octet-stream' });
        saveAs(blob, `aml_report_${new Date().toISOString().split('T')[0]}.xlsx`);
    }

    private extractValue(row: any, col: string): any {
        switch (col) {
            case 'ref':
                return row.ref_number || '';
            case 'first_party': {
                let name = row.first_party?.name || '';
                name = this.strictCapitalizePipe.transform(name);
                name = this.ellipsisPipe.transform(name, 30);

                if (row.jfp > 0) {
                    name += ` (${row.jfp} Joint ${this.read.SorP(row.jfp, 'Party')})`;
                }
                return name;
            }
            case 'second_party': {
                let name = row.second_party?.name || '';
                name = this.strictCapitalizePipe.transform(name);
                name = this.ellipsisPipe.transform(name, 25);

                if (row.jsp > 0) {
                    name += ` (${row.jsp} Joint ${this.read.SorP(row.jsp, 'Party')})`;
                }
                return name;
            }
            case 'completion':
                return row.completion || 0;
            case 'price':
                return row.purchase_price ? `AED ${row.purchase_price}` : '';
            case 'total_commission':
                return row.commission_amount ? `AED ${row.commission_amount}` : '';
            case 'size':
                return row.size ? `${row.size} ${row.size_unit}` : '';
            case 'location': {
                let loc = row.location || '';
                loc = this.strictCapitalizePipe.transform(loc);
                loc = this.ellipsisPipe.transform(loc, 30);
                return loc;
            }
            case 'project': {
                let proj = row.project_name || '';
                proj = this.strictCapitalizePipe.transform(proj);
                proj = this.ellipsisPipe.transform(proj, 30);
                return proj;
            }
            case 'category': {
                let cat = row.category || '';
                cat = this.strictCapitalizePipe.transform(cat);
                return cat;
            }
            case 'property_type':
                return row.type || '';
            case 'unit_number':
                return row.unit_number || '';
            case 'deal_date':
                return row.deal_date ? this.read.getFormattedDateOnly(row.deal_date) : '';
            case 'agent':
                return row.internal_sharing?.map((agent: any) => this.strictCapitalizePipe.transform(agent.name)).join(', ') || '';
            case 'commission_type':
                return row.commission_type || '';
            case 'added_by':
                return row.created_by_name || '';
            case 'branch':
                return row.branch || '';
            case 'fp_passport':
                return row.first_party?.passport?.doc_number || 'N/A';
            case 'sp_passport':
                return row.second_party?.passport?.doc_number || 'N/A';
            case 'fp_eid':
                return row.first_party?.national_id?.doc_number || 'N/A';
            case 'sp_eid':
                return row.second_party?.national_id?.doc_number || 'N/A';
            case 'fp_visa':
                return row.first_party?.visa?.doc_number || 'N/A';
            case 'sp_visa':
                return row.second_party?.visa?.doc_number || 'N/A';
            case 'fp_nationality':
                return row.first_party?.nationality ? this.geeralService.getCountryByCode(row.first_party.nationality) : '';
            case 'sp_nationality':
                return row.second_party?.nationality ? this.geeralService.getCountryByCode(row.second_party.nationality) : '';
            case 'fp_resident':
                return row.first_party?.current_resident ? this.geeralService.getCountryByCode(row.first_party.current_resident) : '';
            case 'sp_resident':
                return row.second_party?.current_resident ? this.geeralService.getCountryByCode(row.second_party.current_resident) : '';
            case 'fp_email':
                return row.first_party_email || '';
            case 'sp_email':
                return row.second_party_email || '';
            case 'fp_joint_party':
                return row.jfp > 0 ? `${row.jfp} Joint ${this.read.SorP(row.jfp, 'Party')}` : '';
            case 'sp_joint_party':
                return row.jsp > 0 ? `${row.jsp} Joint ${this.read.SorP(row.jsp, 'Party')}` : '';
            case 'fp_KYC':
                return row.first_party?.kyc ? 'YES' : 'NO';
            case 'sp_KYC':
                return row.second_party?.kyc ? 'YES' : 'NO';
            case 'fp_screening':
                return row.first_party?.screening_report ? 'YES' : 'NO';
            case 'sp_screening':
                return row.second_party?.screening_report ? 'YES' : 'NO';
            case 'fp_risk_rating':
                return row.first_party?.aml ? `${row.first_party.aml.risk} (${row.first_party.aml.score})` : '';
            case 'sp_risk_rating':
                return row.second_party?.aml ? `${row.second_party.aml.risk} (${row.second_party.aml.score})` : '';
            case 'fp_fund_source':
                return row.first_party?.fund_source ? this.read.slugtoTitleC(row.first_party.fund_source) : '';
            case 'sp_fund_source':
                return row.second_party?.fund_source ? this.read.slugtoTitleC(row.second_party.fund_source) : '';
            case 'fp_risk_tool':
                return row.first_party?.risk_tool?.file_1 ? 'YES' : 'NO';
            case 'sp_risk_tool':
                return row.second_party?.risk_tool?.file_1 ? 'YES' : 'NO';
            case 'payment_proof':
                return row.deal_payment_proof?.file_1 ? 'YES' : 'NO';
            case 'sp_customer_type':
                return row.second_party?.type || '';
            case 'sp_is_resident':
                return row.second_party?.sp_is_resident || '';
            default:
                return row[col] || '';
        }
    }

    exportAllFilteredData(type: 'csv' | 'excel') {
        this.loader = true;
        this.read.getAMLSummary(1, 1000000, this.filter, this.sort).subscribe((data: any) => {
            this.loader = false;
            const allData = data.list || [];
            if (type === 'csv') {
                this.exportToCSV(allData);
            } else {
                this.exportToExcel(allData);
            }
        }, () => { this.loader = false; });
    }

    ngOnDestroy() {
        this.sub.unsubscribe();
    }





}
