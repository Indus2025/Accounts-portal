import { Component, OnInit, ViewChild } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { MatDialog } from '@angular/material/dialog';
import { MatTable } from '@angular/material/table';
import { CdkDragDrop, moveItemInArray, transferArrayItem } from '@angular/cdk/drag-drop';
import { GeneralService } from '../../../../_services/general.service';
import { AgentreportComponent } from '../agentreport/agentreport.component';
import * as XLSX from 'xlsx';



@Component({
    selector: 'app-salesreport',
    templateUrl: './salesreport.component.html',
    styleUrls: ['./salesreport.component.scss']
})
export class SalesreportComponent implements OnInit {
    private sub: Subscription = new Subscription();

    displayedColumns: string[] = ['number', 'agent', 'deals', 'deal_value', 'total_commission', 'ext_sharing', 'deal_commission_gross', 'other_agent_gross', 'main_agent_gross', 'overall_agent_gross_contribution', 'main_agent_commission', 'net_indus', 'overall_agent_net_contribution', 'monthly_avg_gross_to_indus'];
    data: any = [];
    data_bkp: any = [];
    loader: boolean = true;
    filter: any = {};
    resultsLength: any = 0;
    CU: any = {};
    sort: boolean = true
    sord_type: any = '';
    footer: any = []
    overall_footer: any = []
    @ViewChild(MatTable) table: MatTable<any>;
    new_columns: any = []
    columns_settings: boolean = false;
    askto_save: boolean = false
    pref_loader: boolean = false
    selected_row: any = ''
    ag_arr: any = []
    row_a: boolean = true
    row_b: boolean = true
    financial_year: any = 2025
    selectedItems: any = []
    agent_select: boolean = false
    users_list: any = []
    users_list_bkp: any = []
    url: any = ''
    excelLoader: boolean = false
    branches_array: any = []
    date_range: boolean = false
    lead_source: any = []
    selectedItemsRPM: any = []
    rpm_select: boolean = false
    // new
    agents_selected: any = []
    selected_agents_view: any = []
    selectedFinancialYears: string[] = []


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
            let shouldReloadAssets = false;

            if (this.filter.fy) {
                this.financial_year = this.filter.fy
                // Handle both string and array formats for selectedFinancialYears
                if (typeof this.filter.fy === 'string') {
                    this.selectedFinancialYears = this.filter.fy.split(',');
                } else {
                    this.selectedFinancialYears = this.filter.fy;
                }
                shouldReloadAssets = true; // Reload assets when financial year changes
            } else {
                this.selectedFinancialYears = [];
                shouldReloadAssets = true; // Reload assets when financial year is cleared
            }


            if (this.filter.agent) {
                this.ag_arr = this.filter.agent
                this.row_b = false
            }
                                    if (this.filter.rpm) {
                this.row_b = false
            }

            // Reload assets if filters changed
            if (shouldReloadAssets) {
                this.loadAssets();
            }
        });

        this.router.routeReuseStrategy.shouldReuseRoute = () => false;
    }

    ngAfterViewInit() {
        this.loadData();
        this.loadAssets()
    }


    navigate(type: any, value: any) {
        if (type == 'branch') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { branch: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (type == 'fy') {
            // Handle array of financial years
            const fyValue = Array.isArray(value) ? value.join(',') : value;
            this.router.navigate([], { relativeTo: this.route, queryParams: { fy: fyValue }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (type == 'status') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { status: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }


    openSelect() {
        this.agent_select = !this.agent_select
    }

    slectAllAgent() {
        this.agents_selected = []
    }

    openRPMSelect() {
        this.rpm_select = !this.rpm_select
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


    // new

    selectAllAgentView() {
        if (this.selected_agents_view.length > 0) {
            this.selected_agents_view = []
        } else {
            this.users_list.forEach((element_agent: any) => {
                this.selected_agents_view.push(element_agent.userID);
            });
        }
    }

    checkisSelectedView(id: any) {
        return this.selected_agents_view.includes(id)
    }

    selectAgentView(id: any) {
        if (!this.checkisSelectedView(id)) {
            this.selected_agents_view.push(id)
        }
        else {
            const index = this.selected_agents_view.indexOf(id, 0);
            if (index > -1) {
                this.selected_agents_view.splice(index, 1);
            }
        }
    }

    navigateViewAgents() {
        this.router.navigate([], { relativeTo: this.route, queryParams: { agent: this.selected_agents_view }, queryParamsHandling: 'merge', skipLocationChange: false });
    }

    exportToExcel() {
        const ws: XLSX.WorkSheet = XLSX.utils.table_to_sheet(document.getElementById('exportTable'));

        const wb: XLSX.WorkBook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'Sheet1');
        XLSX.writeFile(wb, 'excel_output.xlsx');
    }

    exp() {
        this.excelLoader = true
        const ws: XLSX.WorkSheet = XLSX.utils.table_to_sheet(document.getElementById('exportTable'));
        const wb: XLSX.WorkBook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'Sheet1');

        let sheets = wb.Sheets.Sheet1
        this.read.printExcel(sheets)
            .subscribe({
                next: (res) => {
                    this.excelLoader = false
                    this.url = this.read.getURLs().base_url + '/plugins/excel/download.php'
                }
            });
    }


    loadData(mode?: any) {
        let send = this.filter;
        merge()
            .pipe(
                startWith({}),
                switchMap(() => {
                    if (mode != 'silent') {
                        this.loader = true;
                    }
                    return this.read.getSalesReport(send);
                }),
                map(data => {
                    if (!data.columns) {
                        this.displayedColumns = this.displayedColumns;
                    } else { this.displayedColumns = data.columns; }
                    this.new_columns = this.displayedColumns;

                    this.loader = false;
                    this.CU = data.CU;
                    this.resultsLength = data.whole_array.length;
                    this.data_bkp = data.whole_array;
                    this.footer = data.footer;
                    this.overall_footer = data.overall_footer;
                    this.data = data.whole_array;
                    this.users_list = data.users_list;
                    this.users_list_bkp = data.users_list;
                    if (!this.filter.agent) {
                        this.generateAgents()
                    } else {
                        this.generateAgents2()
                    }

                }),
                catchError(ee => {
                    this.loader = false;
                    return observableOf([]);
                })
            )
            .subscribe();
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

    generateRPM() {
        this.selectedItems = []
        this.users_list.forEach((element_agent: any) => {
            this.selectedItemsRPM.push(element_agent.userID);
        });
    }

    filterRPM() {
        this.router.navigate([], { relativeTo: this.route, queryParams: { rpm: this.selectedItems }, queryParamsHandling: 'merge', skipLocationChange: false });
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
        if (type == 'total_deals') {
            if (this.sort) {
                this.data = originalData.sort((a, b) => (parseInt(a.total_deals) > parseInt(b.total_deals)) ? -1 : 1);
            } else {
                this.data = originalData.sort((a, b) => (parseInt(a.total_deals) < parseInt(b.total_deals)) ? -1 : 1);
            }
            this.table.renderRows();
        }
        if (type == 'total_value') {
            if (this.sort) {
                this.data = originalData.sort((a, b) => (parseFloat(a.total_value) > parseFloat(b.total_value)) ? -1 : 1);
            } else {
                this.data = originalData.sort((a, b) => (parseFloat(a.total_value) < parseFloat(b.total_value)) ? -1 : 1);
            }
            this.table.renderRows();
        }
        if (type == 'total_commission') {
            if (this.sort) {
                this.data = originalData.sort((a, b) => (parseFloat(a.total_commission) > parseFloat(b.total_commission)) ? -1 : 1);
            } else {
                this.data = originalData.sort((a, b) => (parseFloat(a.total_commission) < parseFloat(b.total_commission)) ? -1 : 1);
            }
            this.table.renderRows();
        }
        if (type == 'total_external') {
            if (this.sort) {
                this.data = originalData.sort((a, b) => (parseFloat(a.total_external) > parseFloat(b.total_external)) ? -1 : 1);
            } else {
                this.data = originalData.sort((a, b) => (parseFloat(a.total_external) < parseFloat(b.total_external)) ? -1 : 1);
            }
            this.table.renderRows();
        }
        if (type == 'gross_commission') {
            if (this.sort) {
                this.data = originalData.sort((a, b) => (parseFloat(a.gross_commission) > parseFloat(b.gross_commission)) ? -1 : 1);
            } else {
                this.data = originalData.sort((a, b) => (parseFloat(a.gross_commission) < parseFloat(b.gross_commission)) ? -1 : 1);
            }
            this.table.renderRows();
        }
        if (type == 'main_agent_gross') {
            if (this.sort) {
                this.data = originalData.sort((a, b) => (parseFloat(a.main_agent_gross) > parseFloat(b.main_agent_gross)) ? -1 : 1);
            } else {
                this.data = originalData.sort((a, b) => (parseFloat(a.main_agent_gross) < parseFloat(b.main_agent_gross)) ? -1 : 1);
            }
            this.table.renderRows();
        }
        if (type == 'other_agent_gross') {
            if (this.sort) {
                this.data = originalData.sort((a, b) => (parseFloat(a.other_agent_gross) > parseFloat(b.other_agent_gross)) ? -1 : 1);
            } else {
                this.data = originalData.sort((a, b) => (parseFloat(a.other_agent_gross) < parseFloat(b.other_agent_gross)) ? -1 : 1);
            }
            this.table.renderRows();
        }
        if (type == 'main_agent_comm') {
            if (this.sort) {
                this.data = originalData.sort((a, b) => (parseFloat(a.main_agent_comm) > parseFloat(b.main_agent_comm)) ? -1 : 1);
            } else {
                this.data = originalData.sort((a, b) => (parseFloat(a.main_agent_comm) < parseFloat(b.main_agent_comm)) ? -1 : 1);
            }
            this.table.renderRows();
        }
        if (type == 'net_indus') {
            if (this.sort) {
                this.data = originalData.sort((a, b) => (parseFloat(a.net_indus) > parseFloat(b.net_indus)) ? -1 : 1);
            } else {
                this.data = originalData.sort((a, b) => (parseFloat(a.net_indus) < parseFloat(b.net_indus)) ? -1 : 1);
            }
            this.table.renderRows();
        }

        if (type == 'monthly_avg') {
            if (this.sort) {
                this.data = originalData.sort((a, b) => (parseFloat(a.monthly_avg) > parseFloat(b.monthly_avg)) ? -1 : 1);
            } else {
                this.data = originalData.sort((a, b) => (parseFloat(a.monthly_avg) < parseFloat(b.monthly_avg)) ? -1 : 1);
            }
            this.table.renderRows();
        }
        if (type == 'listing_cost') {
            if (this.sort) {
                this.data = originalData.sort((a, b) => (parseFloat(a.listing_cost) > parseFloat(b.listing_cost)) ? -1 : 1);
            } else {
                this.data = originalData.sort((a, b) => (parseFloat(a.listing_cost) < parseFloat(b.listing_cost)) ? -1 : 1);
            }
            this.table.renderRows();
        }
        if (type == 'agent_commission') {
            if (this.sort) {
                this.data = originalData.sort((a, b) => (parseFloat(a.main_agent_commission_amount) > parseFloat(b.main_agent_commission_amount)) ? -1 : 1);
            } else {
                this.data = originalData.sort((a, b) => (parseFloat(a.main_agent_commission_amount) < parseFloat(b.main_agent_commission_amount)) ? -1 : 1);
            }
            this.table.renderRows();
        }
        if (type == 'pandl') {
            if (this.sort) {
                this.data = originalData.sort((a, b) => (parseFloat(a.profitability) > parseFloat(b.profitability)) ? -1 : 1);
            } else {
                this.data = originalData.sort((a, b) => (parseFloat(a.profitability) < parseFloat(b.profitability)) ? -1 : 1);
            }
            this.table.renderRows();
        }



    }

    toggleA() {
        this.row_a = !this.row_a
    }
    toggleB() {
        this.row_b = !this.row_b
    }


    openAgent(agent: any) {
        const dialogRef = this.matdialog.open(AgentreportComponent, {
            disableClose: true,
            data: { listing_cost: agent.listing_cost, userID: agent.userID, fy: this.selectedFinancialYears.join(',') },
            minWidth: '98vw',
            closeOnNavigation: true,
            panelClass: 'big-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe((result: string) => {
            if (result == 'success') {
                this.loadData()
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
        let data = { mode: 'sales_report_column', module: 'report', value: JSON.stringify(this.displayedColumns) };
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
                        if (send.mode == 'sales_report_column') {
                            this.askto_save = false;
                            this.columns_settings = false;
                        }
                    }
                }
            });
    }

    loadAssets() {
        let fields = new Array('branches', 'lead_source');
        this.read.assetList(fields, this.filter).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.branches_array = res.data_out.branches
                    this.lead_source = res.data_out.source_list
                }
            }
        });
    }

    downloadCSV(): void {
        this.read.downloadSalesCsv(this.filter).subscribe((blob: Blob) => {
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


    onFinancialYearCheckboxChange(year: string) {
        if (this.selectedFinancialYears.includes(year)) {
            this.selectedFinancialYears = this.selectedFinancialYears.filter(y => y !== year);
        } else {
            this.selectedFinancialYears.push(year);
        }
    }

    applyFinancialYearFilter() {
        this.navigate('fy', this.selectedFinancialYears);
        this.loadAssets(); // Reload assets to update lead source data
    }

    clearFinancialYearFilter() {
        this.selectedFinancialYears = [];
        this.navigate('fy', null);
        this.loadAssets(); // Reload assets to update lead source data
    }



    ngOnDestroy() {
        this.sub.unsubscribe();
    }
}
