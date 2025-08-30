import { Injectable } from '@angular/core';
import { Observable, of, Subscription } from 'rxjs';
import { HttpClient, HttpHeaders } from '@angular/common/http';
import { catchError, map } from 'rxjs/operators';
import { AuthService } from '../_services/auth.service';
import * as moment from 'moment';
import { Router } from '@angular/router';
import Swal from 'sweetalert2/dist/sweetalert2.js';

const httpOptions = {
    headers: new HttpHeaders({ 'Content-Type': 'application/json' })
};


// const API_URL = "http://127.0.0.1:8080/api/";
// const BASE_URL = "http://127.0.0.1:8080/";

// const API_URL = "https://www.indusecosystem.com/accounts/engine/api/";
// const BASE_URL = "https://www.indusecosystem.com/accounts/engine/";

const API_URL = "https://www.indusecosystem.com/accounts/engine/api/";
const BASE_URL = "https://www.indusecosystem.com/accounts/engine/";
const KYC_URL = "https://www.indusecosystem.com/kyc/engine/";

@Injectable({ providedIn: 'root' })
export class ReadService {

    APIKEY: any;
    currentUserSubscription: Subscription;
    permissionGlobal: any;
    currentPermission: Subscription


    constructor(public http: HttpClient, public authser: AuthService, private router: Router,) {
        this.currentUserSubscription = this.authser.currentUser.subscribe((user: any) => {
            this.APIKEY = user;
        });

        this.currentPermission = this.authser.currentPermission.subscribe((user: any) => {
            this.permissionGlobal = user;
        });

    }



    checkPermiss(mode: any) {
        if (this.permissionGlobal) {
            if (this.permissionGlobal != undefined && this.permissionGlobal != 'undefined') {
                let bdf = this.permissionGlobal
                let bdf_ = JSON.parse(bdf)
                if (bdf_[mode] != 1) {
                    this.router.navigate(['noaccess'], { queryParamsHandling: 'merge', skipLocationChange: false });
                }
            }
            else {
                this.router.navigate(['noaccess'], { queryParamsHandling: 'merge', skipLocationChange: false });
            }
        } else {
            this.router.navigate(['noaccess'], { queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }





    private handleError<T>(operation = 'operation', result?: T) {
        return (error: any): Observable<T> => {
            console.error(error);
            return of(result as T);
        };
    }

    getURLs() {
        let arra = { api_url: API_URL, base_url: BASE_URL, kyc: KYC_URL }
        return arra;
    }

    checkDateTimePast(dater: any) {
        const currentMoment = moment();
        let date = moment(dater, "YYYY-MM-DD h:mm: A")
        return date.isAfter(currentMoment);
    }

    check2Date(datea: any, dateb: any) {
        let date1 = moment(datea, "YYYY-MM-DD h:mm: A")
        let date2 = moment(dateb, "YYYY-MM-DD h:mm: A")
        return date2.isAfter(date1);
    }


    checkDateStatusDate(dater: any) {
        let date = moment(dater, "YYYY-MM-DD")
        return moment(0, "HH").diff(date, "days") == 0;
    }

    getWeek(day: any) {
        let te = ''
        if (day && day != '') {
            let date = moment(day, "YYYY-MM-DD h:mm: A")
            let ndate = moment(date).format('ddd');
            if (ndate == 'Fri') {
                te = '8H:00';
            } else if (ndate == 'Sat') {
                te = '7H:00';
            } else {
                te = '9H:00';
            }
        }
        return te
    }

    getFormattedDate(dater: any) {
        let ndate = ''
        if (dater != '') {
            let date = moment(dater, "YYYY-MM-DD h:mm: A")
            ndate = moment(date).format('LLLL');
        }
        return ndate;
    }

    getFormattedDateOnly(dater: any) {
        let ndate = ''
        if (dater && dater != '') {
            let date = moment(dater, "YYYY-MM-DD h:mm: A")
            ndate = moment(date).format('LL');
        }
        return ndate
    }
    getFormattedDateShort(dater: any) {
        let ndate = ''
        if (dater && dater != '') {
            let date = moment(dater, "YYYY-MM-DD h:mm: A")
            ndate = moment(date).format('DD MMM');
        }
        return ndate
    }

    convertDate(dater: any, from: any, to: any) {
        let ndate = ''
        if (dater && dater != '') {
            let date = moment(dater, from)
            ndate = moment(date).format(to);
        }
        return ndate
    }

    getDate(dater: any, format: any) {
        let ndate
        if (dater != '') {
            let date = moment(dater)
            ndate = moment(date).format(format);
        }
        return ndate;
    }

    getFromNow(date: any) {
        if (date) {
            return moment(date, "YYYY-MM-DD h:mm: A").fromNow();
        } else { return "--"; }
    }

    timeto(time: any) {
        let dt = moment(time, 'hh:mm: a');
        return dt.format("HH:mm") // 24 hour time
        // dt.format("hh:mm a")
    }

    currentTime() {
        return moment().format("HH:mm") // 24 hour time
    }

    randomID(length: any) {
        var result = '';
        var characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        var charactersLength = characters.length;
        for (var i = 0; i < length; i++) {
            result += characters.charAt(Math.floor(Math.random() * charactersLength));
        }
        return result;
    }

    getPermissionSet(): Observable<any> {
        return this.http.post<any>(`${API_URL}permission.php`, { API_KEY: this.APIKEY })
            .pipe(map(pset => {
                this.permissionGlobal = pset.permission;
                return pset;
            }));
    }

    calculateAge(dob: any) {
        if (dob) {
            return moment().diff(dob, 'years', false);
        } else { return false }
    }

    emailValidator(control: any) {
        if (control.value != null) {
            // RFC 2822 compliant regex
            if (control.value == '' || control.value.match(/[a-z0-9!#$%&'*+/=?^_`{|}~-]+(?:\.[a-z0-9!#$%&'*+/=?^_`{|}~-]+)*@(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]*[a-z0-9])?/)) {
                return null;
            }
            else {
                return { 'invalidEmailAddress': true };
            }
        } else { return null; }
    }


    findPercentage(value: any, total: any): any {
        if (total === 0) {
            return 0;
        }
        let bb = (value / total) * 100;
        return bb
    }

    findPercentage2(value: any, total: any): any {
        if (total === 0) {
            return 0;
        }
        let bb = (value / total) * 100;
        if (bb > 100) { bb = 100 }
        return bb
    }

    decodePercentage(percentage: any, total: any) {
        let value = (total * percentage) / 100
        return value
    }

    getAllUsers(filter: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}users/users.php`, { API_KEY: this.APIKEY, filter: filte })
            .pipe(
                catchError(this.handleError('getAllUsers', []))
            );
    }



    SorP(count: any, word: any) {
        if (count == 1) {
            return word;
        } else {
            let end = word.substr(word.length - 1);
            if (end == 'x') { return word + 'es'; }
            else if (end == 'y') {
                word = word.substr(0, word.length - 1);
                return word + 'ies';
            }
            else { return word + 's'; }
        }
    }


    counterArr(i: number) {
        return new Array(i);
    }

    slugtoTitle(slug: any) {
        slug = slug.toUpperCase()
        return slug.replace("_", " ");
    }
    slugtoTitleB(slug: any) {
        return slug.replace("_", " ");
    }

    cleanString(input: string): string {
        return input.replace(/[_-]/g, ' ');
    }

    slugtoTitleC(slug: any) {
        if (slug != undefined) {
            let nn = slug
            if (nn.indexOf("_") >= 0) {
                nn = slug.replace("_", " ");
            }
            if (nn.indexOf("-") >= 0) {
                nn = nn.replace("-", " ");
            }
            return nn
        }
    }

    getCustomerList(page: number, pagesize: number, filter: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}customers/list_customer.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte })
            .pipe(catchError(this.handleError('getCustomerList', [])));
    }

    getSharesAPI(page: number, filter_: any) {
        let filte = JSON.stringify(filter_);
        return this.http.post<any>(`${API_URL}customers/list_shares.php`, { API_KEY: this.APIKEY, page: page, filter: filte })
            .pipe(catchError(this.handleError('getSharesAPI', [])));
    }

    customerDetailsAPI(id: any) {
        return this.http.post<any>(`${API_URL}customers/view_customer.php`, { API_KEY: this.APIKEY, id: id })
            .pipe(
                catchError(this.handleError('customerDetailsAPI', []))
            );
    }


    ModalcustomerDetailsAPI(id: any) {
        return this.http.post<any>(`${API_URL}customers/view_customer_modal.php`, { API_KEY: this.APIKEY, id: id })
            .pipe(
                catchError(this.handleError('ModalcustomerDetailsAPI', []))
            );
    }

    loadUserAccount() {
        return this.http.post<any>(`${API_URL}users/my_account.php`, { API_KEY: this.APIKEY })
            .pipe(
                catchError(this.handleError('loadUserAccount', []))
            );
    }

    AccountsLogin(send_: any) {
        let send = JSON.stringify(send_)
        return this.http.post<any>(`${API_URL}auth/auto_login.php`, { send: send })
            .pipe(
                catchError(this.handleError('AccountsLogin', []))
            );
    }

    getInternalUserData(send_: any) {
        let filte = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}users/view_internal_user.php`, { API_KEY: this.APIKEY, send: filte })
            .pipe(
                catchError(this.handleError('getInternalUserData', []))
            );
    }

    getTime(time: any) {
        let ndate = ''
        if (time != '') {
            let date = moment(time, "h:mm ")
            ndate = moment(date).format('h:mm A');
        }
        return ndate;
    }


    currentDate() {
        return moment().format("YYYY-MM-DD") // 24 hour time
    }
    getBeforeDays(numb: number, mode: any) {
        return moment().subtract(numb, mode).format('YYYY-MM-DD');
    }


    generalReadAPI(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}read_anything.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('generalReadAPI', []))
            );
    }

    reportDataAPI(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}report_data.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('reportDataAPI', []))
            );
    }

    packageDataAPI(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}package_data.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('packageDataAPI', []))
            );
    }


    downloadCsv(send: any): any {
        let send_ = JSON.stringify(send);
        const url = `${API_URL}deals/down.php`;
        return this.http.post(url, { API_KEY: this.APIKEY, filter: send_ }, { responseType: 'blob' });
    }

    downloadCommCsv(send: any): any {
        let send_ = JSON.stringify(send);
        const url = `${API_URL}down_commission.php`;
        return this.http.post(url, { API_KEY: this.APIKEY, filter: send_ }, { responseType: 'blob' });
    }

    downloadSalesCsv(send: any): any {
        let send_ = JSON.stringify(send);
        const url = `${API_URL}sales_report_csv.php`;
        return this.http.post(url, { API_KEY: this.APIKEY, filter: send_ }, { responseType: 'blob' });
    }


    viewDealApi(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}deals/view_deal.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('viewDealApi', []))
            );
    }

    viewDealApimodal(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}deals/view_deal_modal.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('viewDealApimodal', []))
            );
    }

    loadFinanceAPI(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}deals/deal_finance.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('loadFinanceAPI', []))
            );
    }
    getAnyUserData(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}users/user_any_data.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('getAnyUserData', []))
            );
    }

    internalSharesApi(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}deals/internal_shares.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('internalSharesApi', []))
            );
    }

    externalSharesApi(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}deals/external_shares.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('externalSharesApi', []))
            );
    }

    otherExpensesApi(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}deals/other_expenses.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('otherExpensesApi', []))
            );
    }

    additionalExpensesApi(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}deals/additional_expense.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('additionalExpensesApi', []))
            );
    }

    customerQuichviewApi(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}customers/quick_view.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('customerQuichviewApi', []))
            );
    }
    attachmentsApi(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}attachments.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('attachmentsApi', []))
            );
    }

    docOverview(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}deals/doc_overview.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('docOverview', []))
            );
    }

    updateAnyAPI(send_: any) {
        let send = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}update_anything_2.php`, { API_KEY: this.APIKEY, send: send })
            .pipe(catchError(this.handleError('updateAnyAPI', [])));
    }

    TaskAPI(send_: any) {
        let send = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}task/taskdata.php`, { API_KEY: this.APIKEY, send: send })
            .pipe(catchError(this.handleError('TaskAPI', [])));
    }


    datatypeAPI(send_: any) {
        let send = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}datatype.php`, { API_KEY: this.APIKEY, send: send })
            .pipe(catchError(this.handleError('datatypeAPI', [])));
    }

    SettingsAPI(send_: any) {
        let send = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}settings/settings_data.php`, { API_KEY: this.APIKEY, send: send })
            .pipe(catchError(this.handleError('SettingsAPI', [])));
    }

    backupAPI() {
        return this.http.get<any>(`${API_URL}settings/backup_api.php?export=true`)
            .pipe(catchError(this.handleError('backupAPI', [])));
    }

    assetAPI(send_: any) {
        let send = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}assets/assetdata.php`, { API_KEY: this.APIKEY, send: send })
            .pipe(catchError(this.handleError('assetAPI', [])));
    }

    taskListAPI(page: any, pagesize: any, filter: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}task/list.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte })
            .pipe(catchError(this.handleError('taskListAPI', [])));
    }

    TaskOldAPI(filter: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}task/old_data.php`, { API_KEY: this.APIKEY, send: filte })
            .pipe(catchError(this.handleError('TaskOldAPI', [])));
    }

    folderListAPI(send_: any) {
        let send = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}assets/folders.php`, { API_KEY: this.APIKEY, send: send })
            .pipe(catchError(this.handleError('folderListAPI', [])));
    }
    fileListAPI(send_: any) {
        let send = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}assets/files.php`, { API_KEY: this.APIKEY, send: send })
            .pipe(catchError(this.handleError('fileListAPI', [])));
    }

    uploadDP(send_: any) {
        let send = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}upload_dp.php`, { API_KEY: this.APIKEY, send: send })
            .pipe(catchError(this.handleError('uploadDP', [])));
    }

    invoiceData(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}deals/invoice_data.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('invoiceData', []))
            );
    }

    generateBarcode(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}users/generate_bar_code.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('generateBarcode', []))
            );
    }


    externalUsersListAPI(page: any, pagesize: any, filter: any, sort: any, sort_by: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}users/external_users.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte, sort: sort, sort_by: sort_by })
            .pipe(catchError(this.handleError('externalUsersListAPI', [])));
    }

    getDealReport(page: any, pagesize: any, filter: any, sort: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}deals/deal_report.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte, sort: sort })
            .pipe(catchError(this.handleError('getDealReport', [])));
    }

    getAMLSummary(page: any, pagesize: any, filter: any, sort: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}deals/aml_summary.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte, sort: sort })
            .pipe(catchError(this.handleError('getAMLSummary', [])));
    }

    getDealList(page: any, pagesize: any, filter: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}deals/deal_list_2.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte })
            .pipe(catchError(this.handleError('getDealList', [])));
    }
    getDealListConnect(page: any, pagesize: any, filter: any, sort: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}deals/deal_connect_list.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte, sort: sort })
            .pipe(catchError(this.handleError('getDealListConnect', [])));
    }
    getCDFList(page: any, pagesize: any, filter: any, sort: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}cdf/cdf_list.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte, sort: sort })
            .pipe(catchError(this.handleError('getCDFList', [])));
    }

    getAgentDealList(send: any) {
        let sendData = JSON.stringify(send);
        return this.http.post<any>(`${API_URL}deals/agent_deals.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(catchError(this.handleError('getAgentDealList', [])));
    }

    accessCDFData(send: any) {
        let sendData = JSON.stringify(send);
        return this.http.post<any>(`${API_URL}cdf/cdf_data.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(catchError(this.handleError('accessCDFData', [])));
    }

    getVersionData(send: any) {
        let sendData = JSON.stringify(send);
        return this.http.post<any>(`${API_URL}version_data.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(catchError(this.handleError('getVersionData', [])));
    }

    getVersions() {
        let sendData = JSON.stringify({ mode: 'get_versions' });
        return this.http.post<any>(`${API_URL}version_management.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(catchError(this.handleError('getVersions', [])));
    }

    addVersion(versionData: any) {
        let sendData = JSON.stringify({ mode: 'add_version', ...versionData });
        return this.http.post<any>(`${API_URL}version_management.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(catchError(this.handleError('addVersion', [])));
    }

    deleteVersion(id: number) {
        let sendData = JSON.stringify({ mode: 'delete_version', id: id });
        return this.http.post<any>(`${API_URL}version_management.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(catchError(this.handleError('deleteVersion', [])));
    }

    getInvoiceList(page: any, pagesize: any, filter: any, sort: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}deals/invoices_list.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte, sort: sort })
            .pipe(catchError(this.handleError('getInvoiceList', [])));
    }
    getcustomersList(page: any, pagesize: any, filter: any, sort: any, sort_by: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}customers/list_customers.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte, sort: sort, sort_by: sort_by })
            .pipe(catchError(this.handleError('getcustomersList', [])));
    }
    getKYCList(page: any, pagesize: any, filter: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}kyc/kyc_list.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte })
            .pipe(catchError(this.handleError('getKYCList', [])));
    }

    getTopCustomers(filter: any, sort: any, sort_by: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}customers/top_customers.php`, { API_KEY: this.APIKEY, filter: filte, sort: sort, sort_by: sort_by })
            .pipe(catchError(this.handleError('getTopCustomers', [])));
    }

    getAgentListing(filter: any, sort: any, sort_by: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}listings/listing-report-test.php`, { API_KEY: this.APIKEY, filter: filte, sort: sort, sort_by: sort_by })
            .pipe(catchError(this.handleError('getAgentListing', [])));
    }

    getRequestList(page: any, pagesize: any, filter: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}users/hr/leave_request.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte })
            .pipe(catchError(this.handleError('getRequestList', [])));
    }

    passportRequestList(page: any, pagesize: any, filter: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}users/hr/passport_request.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte })
            .pipe(catchError(this.handleError('passportRequestList', [])));
    }

    cashRequestList(page: any, pagesize: any, filter: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}users/hr/cash_request.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte })
            .pipe(catchError(this.handleError('cashRequestList', [])));
    }

    loadAttendanceall(page: any, pagesize: any, filter: any, sort: any, sort_by: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`https://www.indus-inhouse.com/lab/accounts/engine/api/users/bio/first_last_accounts.php`, { API_KEY: 'Xb7TuhRxbz4TCaq9', page: page, pagesize: pagesize, filter: filte, sort: sort, sort_by: sort_by })
            .pipe(catchError(this.handleError('loadAttendanceall', [])));
    }
    loadAttendancePunch(send: any) {
        let filte = JSON.stringify(send);
        return this.http.post<any>(`${API_URL}users/user_punches.php`, { API_KEY: this.APIKEY, send: filte })
            .pipe(catchError(this.handleError('loadAttendanceall', [])));
    }

    internalUsersListAPI(page: any, pagesize: any, filter: any, sort: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}users/internal_users.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte, sort: sort })
            .pipe(catchError(this.handleError('internalUsersListAPI', [])));
    }

    leaderBoardData(send_: any) {
        let send = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}leader_board.php`, { API_KEY: this.APIKEY, send: send })
            .pipe(catchError(this.handleError('leaderBoardData', [])));

    }

    getSalesReport(send_: any) {
        let send = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}sales_report.php`, { API_KEY: this.APIKEY, send: send })
            .pipe(catchError(this.handleError('getSalesReport', [])));

    }

    recListAPI(page: any, pagesize: any, filter: any, sort: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}deals/rec-vouchers.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte, sort: sort })
            .pipe(catchError(this.handleError('recListAPI', [])));
    }

    listingDataAPI(send: any) {
        let send_ = JSON.stringify(send);
        return this.http.post<any>(`${API_URL}listings/listing_data-test.php`, { API_KEY: this.APIKEY, send: send_ })
            .pipe(catchError(this.handleError('listingDataAPI', [])));
    }

    test(send: any) {
        let send_ = JSON.stringify(send);
        return this.http.post<any>(`${API_URL}listings/listing_report-test.php`, { API_KEY: this.APIKEY, send: send_ })
            .pipe(catchError(this.handleError('listingDataAPI', [])));
    }

    payListAPI(page: any, pagesize: any, filter: any, sort: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}deals/pay-vouchers.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte, sort: sort })
            .pipe(catchError(this.handleError('payListAPI', [])));
    }

    chequerequestAPI(page: any, pagesize: any, filter: any, sort: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}deals/cheque-request-list.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte, sort: sort })
            .pipe(catchError(this.handleError('chequerequestAPI', [])));
    }

    attendanceAPI(page: any, pagesize: any, filter: any, sort: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`${API_URL}users/attendance.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte, sort: sort })
            .pipe(catchError(this.handleError('attendanceAPI', [])));
    }


    searchAny(key: any, mode: any): Observable<any> {
        return this.http.post<any>(`${API_URL}search_any.php`, { API_KEY: this.APIKEY, key: key, mode: mode })
            .pipe(map(resp => {
                return resp.data;
            }));
    }


    viewListingReport(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}listings/view_report.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('viewListingReport', []))
            );
    }

    KYCdata(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}kyc/kyc_data.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('viewKKYC', []))
            );
    }

    assetList(filter: any, currentFilter?: any) {
        let filter_ = JSON.stringify(filter)
        let data: any = { API_KEY: this.APIKEY, list: filter_ }
        if (currentFilter) {
            data.filter = JSON.stringify(currentFilter)
        }
        return this.http.post<any>(`${API_URL}asset_list.php`, data)
            .pipe(catchError(this.handleError('assetList', [])));
    }

    LMSleadAPI(sendData: any) {
        return this.http.post<any>(`https://www.api.indus-office.com/public/accounts.php`, { send: sendData })
            .pipe(catchError(this.handleError('LMSleadAPI', [])));
    }

    getLMSLeads(page: any, pagesize: any, filter: any, sort: any, sortby: any) {
        let filte = JSON.stringify(filter);
        return this.http.post<any>(`https://www.api.indus-office.com/web/accounts/leads_v2.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, filter: filte, sort: sort, sort_by: sortby })
            .pipe(catchError(this.handleError('getLMSLeads', [])));
    }

    getLMSAssets(filter: any) {
        let sendData = JSON.stringify(filter);
        return this.http.post<any>(`https://www.api.indus-office.com/web/accounts/assets_list.php`, { API_KEY: this.APIKEY, list: sendData })
            .pipe(catchError(this.handleError('getLMSAssets', [])));
    }

    getLMSReadAny(filter: any) {
        let sendData = JSON.stringify(filter);
        return this.http.post<any>(`https://www.api.indus-office.com/web/accounts/read_anything.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(catchError(this.handleError('getLMSReadAny', [])));
    }

    commissionAPI(page: any, pagesize: any, send: any) {
        let filte = JSON.stringify(send);
        return this.http.post<any>(`${API_URL}commission_report.php`, { API_KEY: this.APIKEY, page: page, pagesize: pagesize, send: filte })
            .pipe(catchError(this.handleError('commissionAPI', [])));
    }

    sendEmailAlert(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}send_alert.php`, { API_KEY: this.APIKEY, send: sendData })
            .pipe(
                catchError(this.handleError('sendEmailAlert', []))
            );
    }


    public uploadFile(formData: any) {
        return this.http.post<any>(`${API_URL}customers/add_document.php`, formData, {
            reportProgress: true
        });
    }



    public uploadManual(formData: any) {
        return this.http.post<any>(`${API_URL}attach_manual.php`, formData, {
            reportProgress: true
        });
    }


    addBug(formData: any) {
        return this.http.post<any>(`${API_URL}add_bug.php`, formData, {
            reportProgress: true
        });
    }


    alertMe(title: any, text: any, type: any) {

        // Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, timerProgressBar: true, title: 'Signed in successfully', icon: 'success' })
        Swal.fire(title, text, type)

    }

    checkFile(format_: any) {
        let type = 'doc';
        if (format_ && format_ != '') {
            let format = format_.toLowerCase()
            if (format == 'jpeg' || format == 'jpg' || format == 'png' || format == 'jfif') {
                type = 'image';
            }
            else if (format == 'xlsx' || format == 'csv') {
                type = 'spreadsheet';
            }
            else if (format == 'doc' || format == 'docx') {
                type = 'doc';
            }
            else if (format == 'pdf') {
                type = 'pdf';
            }
            else if (format == 'eml' || format == 'mbox' || format == 'msg') {
                type = 'email';
            }
        }
        return type
    }

    convertBack(myString: any) {
        return myString.replace(/,/g, '')
    }



    validateEmail(email: string): boolean {
        const emailPattern = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
        return emailPattern.test(email);
    }

    decimalMod(float: any, dec: number) {
        return parseFloat(float).toFixed(dec)
    }


    isStrongPassword(password: string): boolean {
        // Define password strength rules
        const minLength = 8;
        const hasUpperCase = /[A-Z]/.test(password);
        const hasLowerCase = /[a-z]/.test(password);
        const hasNumber = /\d/.test(password);
        const hasSpecialChar = /[!@#$%^&*()_+{}\[\]:;<>,.?~\\-]/.test(password);

        // Check if the password meets the strength criteria
        return (
            password.length >= minLength &&
            hasUpperCase &&
            hasLowerCase &&
            hasNumber &&
            hasSpecialChar
        );
    }




    convertAmountToWords(amount: string): string {
        const units = ["", "one", "two", "three", "four", "five", "six", "seven", "eight", "nine"];
        const teens = ["", "eleven", "twelve", "thirteen", "fourteen", "fifteen", "sixteen", "seventeen", "eighteen", "nineteen"];
        const tens = ["", "ten", "twenty", "thirty", "forty", "fifty", "sixty", "seventy", "eighty", "ninety"];
        const suffixes = ["", "thousand", "million", "billion", "trillion"]; // Add more as needed

        // Remove commas and split the amount into integer and decimal parts
        amount = amount.replace(/,/g, '');
        const parts = amount.split('.');

        const integerPart = parseInt(parts[0]);
        const decimalPart = parts[1] ? parseInt(parts[1]) : 0;

        if (integerPart === 0 && decimalPart === 0) {
            return "zero Dirhams";
        }

        const integerWords = this.convertToWords(integerPart, units, teens, tens, suffixes);

        let result = integerWords;

        if (decimalPart > 0) {
            const decimalWords = this.convertToWords(decimalPart, units, teens, tens, []);
            result += " Dirhams and " + decimalWords + " Fils";
        } else {
            result += " Dirhams";
        }

        return result;
    }

    convertToWords(amount: number, units: string[], teens: string[], tens: string[], suffixes: string[]): string {
        if (amount === 0) {
            return "zero";
        }

        const words: string[] = [];
        let groupCount = 0;

        while (amount > 0) {
            const group = amount % 1000;
            amount = Math.floor(amount / 1000);

            if (group > 0) {
                const groupWords: string[] = [];

                const hundreds = Math.floor(group / 100);
                const tensAndOnes = group % 100;

                if (hundreds > 0) {
                    groupWords.push(units[hundreds] + " hundred");
                }

                if (tensAndOnes > 0) {
                    if (tensAndOnes < 10) {
                        groupWords.push(units[tensAndOnes]);
                    } else if (tensAndOnes < 20) {
                        groupWords.push(teens[tensAndOnes - 10]);
                    } else {
                        const tensDigit = Math.floor(tensAndOnes / 10);
                        const onesDigit = tensAndOnes % 10;

                        if (tensDigit > 0) {
                            groupWords.push(tens[tensDigit]);
                        }

                        if (onesDigit > 0) {
                            groupWords.push(units[onesDigit]);
                        }
                    }
                }

                if (groupCount > 0) {
                    groupWords.push(suffixes[groupCount]);
                }

                words.unshift(...groupWords); // Add to the beginning of the array
            }

            groupCount++;
        }

        return words.join(" ");
    }




    printExcel(send: any) {
        let filte = JSON.stringify(send);
        return this.http.post<any>(`${API_URL}/plugins/excel/`, { send: filte })
            .pipe(catchError(this.handleError('printExcel', [])));
    }

    downloadSRCSV(send: any) {
        const url = `${API_URL}sales_report_csv.php?send=${send}&apikey=${this.APIKEY}`;
        const link = document.createElement('a');
        link.href = url;
        link.download = 'sales_report.csv';  // You can set a default filename for the download
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);


    }


    recalcCron() {
        return this.http.get<any>(`https://www.indus-inhouse.com/lab/accounts/engine/api/script/calc_cron.php?mode=sharing-net`)
            .pipe(catchError(this.handleError('recalcCron', [])));
    }





    ngOnDestroy() { this.currentUserSubscription.unsubscribe(); }


}
