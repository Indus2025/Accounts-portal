import { Component, OnInit } from '@angular/core';
import { FormGroup, FormBuilder, Validators } from '@angular/forms';
import { Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { ReadService } from '../../../../_services/read.service';
import { GeneralService } from '../../../../_services/general.service';
import { CreateinvoiceComponent } from '../createinvoice/createinvoice.component';
import { ViewboxComponent } from '../../lms/viewbox/viewbox.component';
import { InvoiceviewComponent } from '../invoiceview/invoiceview.component';
import { AdddatatypeComponent } from '../../daterange/adddatatype/adddatatype.component';
import { Location } from '@angular/common';
import { MatSnackBar } from '@angular/material/snack-bar';

@Component({
    selector: 'app-newdeal',
    templateUrl: './newdeal.component.html',
    styleUrls: ['./newdeal.component.scss']
})
export class NewdealComponent implements OnInit {

    private sub: Subscription = new Subscription();
    validationForm1: FormGroup;
    validationForm2: FormGroup;

    filter_stored: any = {}
    id: any = ''
    mode: any = 'add';
    country_list: any = []
    community_list: any = []
    developer_list: any = []
    category_array: any = []
    use_array: any = [{ title: 'Commercial', slug: 'commercial' }, { title: 'Residential', slug: 'residential' }]

    deal_details: any = {}
    property_price: any = 0
    vat_percentage: any = 0
    actual_commission_percentage: any = 0
    actual_commission_amount: any = 0
    final_VAT: any = 0
    vat_amount: any = 0
    total_amount: any = 0
    commision_type: any = ''
    first_party: any = {}
    second_party: any = {}
    loader: boolean = false
    p_type_list: any = []
    saveloader: boolean = false
    source_list: any = []
    source_selected: any = 'LMS'
    second_partyID: any = false
    first_partyID: any = false
    inline_reloader: any = ''
    doc_reloader: any = ''
    doc_reloaderB: any = ''
    categoryma: any = ''
    CU: any = {}
    final_actual_profit: any = 0;
    doc_type_list: any = []
    default_doc_type: any = ''
    missing_array: any = []
    join_mode: boolean = false
    join_1_array: any = []
    join_2_array: any = []
    join_data_1: any = []
    join_data_2: any = []
    internal_agent: any = []
    deal_agents_list: any = []
    deal_agent_dummy: any = []
    invoice_percentage: any = 0
    remaining_to_invoice_percentage: any = 0
    commission_type_array: any = [{ value: 'direct', title: 'Direct' }, { value: 'shared', title: 'Shared' }]
    invoice_list: any = []
    price_locked: boolean = false
    current_tab: any = 'party-data'
    party_type: any = 'first'
    edit_ref_mode: boolean = false;
    pmode: any = ''
    cash_ex_alert: boolean = false
    financial_year: any = 2024
    next_id: any = ''
    new_ref: any = ''

    fi_loader: boolean = false
    branch_list: any = []
    preview_whatsapp: boolean = false
    preview_cong: boolean = false
    preview_aml: boolean = false
    textToCopy: any = ''
    wh_message: any = 'Copy Message'
    missing_custom_doc: any = []
    selectedValues: any = []
    selectedValuesEmailAML: any = []
    selectedValuesEmailCong: any = []
    cong_view: boolean = false
    aml_view: boolean = false
    sent_data: any = {}

    constructor(
        private formBuilder: FormBuilder,
        private router: Router,
        private route: ActivatedRoute,
        public read: ReadService,
        public generalService: GeneralService,
        private matDialog: MatDialog,
        private snackbar: MatSnackBar,
        private location: Location
    ) {

    }

    ngOnInit(): void {


        this.read.checkPermiss('transaction_write')
        this.getAssetData()
        this.route.queryParams.subscribe(params => {
            this.filter_stored = params;
            if (this.filter_stored.fy) {
                this.financial_year = this.filter_stored.fy
            }
            if (this.filter_stored.dealid && this.filter_stored.dealid != '') {
                this.id = this.filter_stored.dealid;
                this.mode = 'edit';
                this.dealDetails()
            }
        });
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;
        this.country_list = this.generalService.getCountryListJSON();

        this.validationForm1 = this.formBuilder.group({
            firstparty: ['', Validators.required],
            secondparty: ['', Validators.required],
            deal_date: ['', Validators.required]
        });

        if (this.mode == 'add') {
            this.readany({ mode: 'get_next_deal_id', fy: this.financial_year })
        }

        this.validationForm2 = this.formBuilder.group({
            branch: ['BDO'],
            source: ['LMS'],
            lms_id: [''],
            property_type: [''],
            maid_room: [''],
            category: ['', [Validators.required]],
            unit_number: [''],
            usage: ['residential'],
            community: [''],
            location: [''],
            size: ['', [Validators.minLength(2), Validators.maxLength(19)]],
            size_unit: ['sqft'],
            building_name: [''],
            developer: [''],
            building_number: [''],
            contract_start_date: [''],
            premise_number: [''],
            security_deposit: [''],
            contract_end_date: [''],
            plot_number: [''],
            project: [''],
            bedroom: [''],
            property_price: [''],
            actual_commission: [''],
            actual_commission_amount: [''],
            vat: [''],
            payment_mode: [''],
            vat_amount: [''],
            total_amount: [{ value: 0, disabled: false }],
            commission_type: ['']
        });
    }


    changeTab(tab: any) {
        if (tab == 'party-data') {
            this.current_tab = tab
        } else {
            if (this.mode == 'edit') {
                this.current_tab = tab
            }
        }
    }


    getAssetData() {
        let fields = new Array('community', 'type', 'doc_types', 'internal_agent', 'developer', 'category', 'branches');
        this.read.assetList(fields)
            .subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.category_array = res.data_out.category
                        this.p_type_list = res.data_out.type
                        this.community_list = res.data_out.community;
                        this.source_list = this.generalService.sourceList();
                        this.doc_type_list = res.data_out.doc_types
                        this.internal_agent = res.data_out.internal_agent
                        this.developer_list = res.data_out.developer;
                        this.branch_list = res.data_out.branches
                        this.CU = res.CU;
                    }
                }
            });
    }


    get form1() {
        return this.validationForm1.controls;
    }

    form1Submit() {


        if (this.validationForm1.invalid) {
            this.snackbar.open('Please enter all the mandatory fields', 'OK');
            return;
        }
        this.fi_loader = true
        let date = '';
        if (this.form1?.['deal_date']) {
            let date_ = this.form1?.['deal_date'].value
            date = this.read.convertDate(date_, 'DD/MM/YYYY', 'YYYY-MM-DD')
            let date_yr = this.read.convertDate(date_, 'DD/MM/YYYY', 'YYYY')
            if (date_yr != '' && date_yr != this.financial_year) {
                this.fi_loader = false
                this.snackbar.open('Financial year does not match with Deal date', 'OK');
                return;
            }
        }

        let sendData = { dealID: this.id, mode: 'add-party-details', first_party: this.form1.firstparty.value, second_party: this.form1.secondparty.value, join_1: JSON.stringify(this.join_1_array), join_2: JSON.stringify(this.join_2_array), fy: this.financial_year, deal_date: date }
        this.read.updateAnyAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    if (this.mode == 'add') {
                        this.router.navigate(['/transactions/add'], { queryParams: { dealid: res.dealID }, queryParamsHandling: 'merge', skipLocationChange: false });
                    } else {
                        this.dealDetails();
                        this.changeTab('deal-data')
                    }
                }
                this.fi_loader = false
            }
        });

    }


    dealDetails() {
        this.loader = true
        let sendData = { mode: 'view_deal', id: this.id }
        this.read.viewDealApi(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                this.loader = false
                if (res.status == 'success') {

                    this.deal_details = res.data;
                    this.remaining_to_invoice_percentage = res.remaining_to_invoice_percentage;
                    this.invoice_percentage = res.invoice_percentage;

                    this.join_1_array = res.joint_party_1
                    this.join_2_array = res.joint_party_2
                    this.deal_agent_dummy = res.deal_agent_dummy
                    this.CU = res.CU;
                    this.leadSource(this.deal_details.source)
                    this.categoryma = this.deal_details.category
                    this.invoice_list = res.invoice_list
                    this.sent_data = res.sent_data

                    if (this.invoice_list && this.invoice_list.length > 0) {
                        this.price_locked = true
                    } else {
                        this.price_locked = false
                    }

                    this.missing_array = res.missing_array
                    this.missing_custom_doc = res.missing_custom_doc
                    if (this.deal_details.purchase_price) {
                        this.property_price = this.deal_details.purchase_price
                        this.vat_percentage = this.deal_details.VAT_percentage
                        this.actual_commission_percentage = this.deal_details.commission_percentage;
                        this.actual_commission_amount = this.deal_details.commission_amount
                        this.final_VAT = this.deal_details.final_VAT
                        this.vat_amount = this.deal_details.VAT_amount
                        this.total_amount = parseFloat(this.vat_amount) + parseFloat(this.actual_commission_amount)
                        this.commision_type = this.deal_details.commission_type
                    } else { this.property_price = 0; }



                    let c_s_date = '';
                    if (this.deal_details.contract_start_date) {
                        c_s_date = this.read.convertDate(this.deal_details.contract_start_date, 'YYYY-MM-DD', 'DD/MM/YYYY')
                    }
                    let c_e_date = '';
                    if (this.deal_details.contract_end_date) {
                        c_e_date = this.read.convertDate(this.deal_details.contract_end_date, 'YYYY-MM-DD', 'DD/MM/YYYY')
                    }


                    this.validationForm2 = this.formBuilder.group({
                        branch: [this.deal_details.branch],
                        source: [this.deal_details.source],
                        lms_id: [this.deal_details.lms_id],
                        property_type: [this.deal_details.property_type],
                        maid_room: [this.deal_details.maid_room],
                        premise_number: [this.deal_details.premise_number],
                        category: [this.deal_details.category],
                        unit_number: [this.deal_details.unit_number],
                        usage: [this.deal_details.property_usage],
                        location: [this.deal_details.location],
                        payment_mode: [this.deal_details.payment_mode],
                        community: [this.deal_details.community],
                        size: [this.deal_details.size],
                        size_unit: [this.deal_details.size_unit],
                        building_name: [this.deal_details.building_name],
                        developer: [this.deal_details.developer],
                        building_number: [this.deal_details.building_number],
                        plot_number: [this.deal_details.plot_number],
                        project: [this.deal_details.project],
                        bedroom: [this.deal_details.bedroom],
                        security_deposit: [this.deal_details.security_deposit],
                        contract_start_date: [c_s_date],
                        contract_end_date: [c_e_date],
                        property_price: [this.property_price],
                        actual_commission: [this.actual_commission_percentage],
                        actual_commission_amount: [this.actual_commission_amount],
                        vat: [this.vat_percentage],
                        vat_amount: [this.vat_amount],
                        total_amount: [{ value: this.total_amount, disabled: false }],
                        commission_type: [this.commision_type]

                    });

                    this.first_party = res.first_party
                    this.second_party = res.second_party
                    let date = '';
                    if (this.deal_details.deal_date) {
                        date = this.read.convertDate(this.deal_details.deal_date, 'YYYY-MM-DD', 'DD/MM/YYYY')
                    }

                    this.validationForm1 = this.formBuilder.group({
                        deal_date: [date, Validators.required],
                        firstparty: [this.first_party.id, Validators.required],
                        secondparty: [this.second_party.id, Validators.required]
                    });
                    this.setParty('first', this.first_party.id)
                    this.setParty('second', this.second_party.id)
                }

            }
        });
    }

    generateInvoice() {
        if (this.CU.type == 'AD' || this.CU.type == 'AC' || this.CU.type == 'AE') {
            if (!this.validationForm2.dirty) {
                let total_amount = 0;
                if (this.deal_details.commission_amount && this.deal_details.commission_amount > 0) {
                    if (this.deal_details.vat && this.deal_details.vat > 0) {
                        total_amount = parseFloat(this.deal_details.commission_amount) + parseFloat(this.deal_details.vat)
                    }
                    else { total_amount = parseFloat(this.deal_details.commission_amount) }
                }
                if (total_amount > 0) {
                    let send = {
                        commission_amount: this.deal_details.commission_amount, vat_percentage: this.vat_percentage, purchase_price: this.deal_details.purchase_price, commission_percentage: this.deal_details.commission_percentage, deal_ref: this.deal_details.ref_number, dealID: this.id, invoiced_percentage: this.invoice_percentage, remaining_to_invoice: this.remaining_to_invoice_percentage, total_amount: total_amount, first_party: { innitial: this.first_party.initial, name: this.first_party.name, first_party_id: this.first_party }
                    }
                    const dialogRef = this.matDialog.open(CreateinvoiceComponent, {
                        disableClose: true,
                        data: send,
                        minWidth: '450px',
                        maxWidth: '600px',
                        closeOnNavigation: true,
                        panelClass: 'small-modal'
                    });
                    this.router.events
                        .subscribe(() => {
                            dialogRef.close();
                        });
                    dialogRef.afterClosed().subscribe(result => {

                        if (result == 'success') {
                            this.dealDetails()
                        }
                    });
                }
            } else {
                this.read.alertMe('Unsaved changes', 'Found some unsaved changes', 'error');
            }
        } else {
            this.read.alertMe('Access Denied', 'You dont have permission. Please contact accouts department', 'error')
        }
    }


    get form2() {
        return this.validationForm2.controls;
    }

    form2Submit() {
        if (this.CU.type == 'AD' || this.CU.type == 'AC' || this.CU.type == 'AE') {

            // if (this.validationForm2.dirty) {
            if (this.validationForm2.invalid) {
                this.read.alertMe('Error', 'Mandatory data missing', 'error');
                return;
            }
            let c_s_date = '';
            if (this.form2?.['contract_start_date']) {
                let c_s_date_ = this.form2?.['contract_start_date'].value
                c_s_date = this.read.convertDate(c_s_date_, 'DD/MM/YYYY', 'YYYY-MM-DD')
            }
            let c_e_date = '';
            if (this.form2?.['contract_end_date']) {
                let c_e_date_ = this.form2?.['contract_end_date'].value
                c_e_date = this.read.convertDate(c_e_date_, 'DD/MM/YYYY', 'YYYY-MM-DD')
            }
            this.saveloader = true
            let sendData = {
                dealID: this.id,
                branch: this.form2?.['branch'].value,
                lms_id: this.form2?.['lms_id'].value,
                premise_number: this.form2?.['premise_number'].value,
                source: this.form2?.['source'].value,
                property_type: this.form2?.['property_type'].value,
                maid_room: this.form2?.['maid_room'].value,
                category: this.form2?.['category'].value,
                unit_number: this.form2?.['unit_number'].value,
                usage: this.form2?.['usage'].value,
                location: this.form2?.['location'].value,
                contract_start_date: c_s_date,
                contract_end_date: c_e_date,
                project: this.form2?.['project'].value,
                payment_mode: this.form2?.['payment_mode'].value,
                security_deposit: this.form2?.['security_deposit'].value,
                community: this.form2?.['community'].value,
                size_unit: this.form2?.['size_unit'].value,
                size: this.form2?.['size'].value,
                building_name: this.form2?.['building_name'].value,
                developer: this.form2?.['developer'].value,
                building_number: this.form2?.['building_number'].value,

                plot_number: this.form2?.['plot_number'].value,
                bedroom: this.form2?.['bedroom'].value,

                purchase_price: this.form2?.['property_price'].value,
                commission_percentage: this.actual_commission_percentage,
                commission_amount: this.actual_commission_amount,
                VAT_percentage: this.vat_percentage,
                VAT_amount: this.vat_amount,
                final_VAT: this.final_VAT,
                commission_type: this.form2?.['commission_type'].value,
                mode: 'add-deal-details'
            }

            this.read.updateAnyAPI(sendData).subscribe({
                complete: () => { this.inline_reloader = true },
                next: (res) => {
                    this.saveloader = false
                    if (res.status == 'success') {
                        this.inline_reloader = true
                        this.dealDetails();
                        this.changeTab('doc-data')
                    }
                }
            });
        }
        else {
            this.read.alertMe('Access Denied', 'You dont have permission. Please contact accouts department', 'error')
        }
    }

    leadSource(event: any) {
        this.source_selected = event
    }

    calculateActualCommPercentage(event: any) {
        if (this.property_price > 0) {
            let amount = event
            if (amount > 0) {
                let percentage = ((amount / this.property_price) * 100)
                this.actual_commission_percentage = parseFloat(percentage.toFixed(10));
                this.actual_commission_amount = amount;
                this.calculateVAT(this.vat_percentage)
                this.vat_percentage = parseFloat(this.vat_percentage).toFixed(10)
            } else { this.actual_commission_percentage = 0; this.total_amount = 0; this.vat_percentage = 0; this.vat_amount = 0; }
        } else { this.actual_commission_percentage = 0; this.total_amount = 0; this.vat_percentage = 0; this.vat_amount = 0; }
        this.checkCashFlow()

    }

    calculateVAT(event: any) {
        if (this.property_price > 0) {
            let percentage = event
            this.vat_percentage = percentage
            this.vat_amount = ((percentage * this.actual_commission_amount) / 100)
            this.total_amount = parseFloat(this.vat_amount) + parseFloat(this.actual_commission_amount)
            this.total_amount = this.total_amount.toFixed(10)
        }
    }

    calculateVATPercentage(event: any) {
        if (this.property_price > 0) {
            let amount = event
            let percentage = ((amount / this.actual_commission_amount) * 100)
            this.vat_percentage = percentage
        }
    }

    setPrice(event: { target: { value: any; }; }) {
        let myString = this.read.convertBack(event.target.value);
        this.property_price = myString
        this.calculateActualComm(this.actual_commission_percentage)
    }

    calculateActualComm(event: any) {
        if (this.property_price > 0) {
            let percentage = event
            if (percentage > 0) {
                this.actual_commission_percentage = percentage;
                this.actual_commission_amount = ((percentage * this.property_price) / 100)
                let amt = this.actual_commission_amount
                this.calculateActualCommPercentage(amt);
                if (this.vat_percentage > 0) {
                    this.calculateVAT(this.vat_percentage)
                }
            } else {
                this.total_amount = 0;
                this.actual_commission_percentage = 0
                this.actual_commission_amount = 0
            }
        } else {
            this.total_amount = 0;
            this.actual_commission_amount = 0
            this.actual_commission_percentage = 0
        }
        this.checkCashFlow()
    }


    setParty(party: any, id: any) {
        if (party == 'first') {
            this.first_partyID = id
            this.form1?.['firstparty'].patchValue(id)
        }
        if (party == 'second') {
            this.second_partyID = id
            this.form1?.['secondparty'].patchValue(id)
        }
    }

    checkOutcoming(event: any) {
        if (event == 'success') {
            this.inline_reloader = Date.now()
        }
    }
    docCheck(event: any) {
        console.log(event)
        if (event == 'success') {
            this.doc_reloader = Date.now()
            this.doc_type_list.forEach((element: any) => {
                if (element.type == this.default_doc_type) {
                }
            });
        }
    }
    docCheckB(event: any) {
        alert('test doner')
        if (event == 'success') {
            this.doc_reloaderB = Date.now()
        }
    }

    categorySet(event: any) {
        this.categoryma = event.slug
    }
    checkFinalProfit(event: any) {
        this.final_actual_profit = event
    }
    setUploader(type: any) {
        this.default_doc_type = type.slug
    }


    checkOutcomingView(id: any, party: any) {
        if (party == 'first') {
            let index = this.join_1_array.indexOf(id);
            this.join_1_array.splice(index, 1)
        }
        if (party == 'second') {
            let index = this.join_2_array.indexOf(id);
            this.join_2_array.splice(index, 1)
        }
    }

    setInternalAgent(id_array: any) {
        if (this.CU.type == 'AD' || this.CU.type == 'AC' || this.CU.type == 'AE') {
            this.deal_agents_list = id_array
            this.addDealAgent('add-deal-agent');
        } else {
            this.read.alertMe('Access Denied', 'You dont have permission. Please contact accouts department', 'error')
        }
    }

    addDealAgent(mode: any) {
        if (this.CU.type == 'AD' || this.CU.type == 'AC' || this.CU.type == 'AE') {
            let sendData = { mode: mode, agents: JSON.stringify(this.deal_agents_list), dealID: this.id }
            this.read.updateAnyAPI(sendData).subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                    }
                }
            });
        } else {
            this.read.alertMe('Access Denied', 'You dont have permission. Please contact accouts department', 'error')
        }
    }

    deleteAgent(agent: any) {
        if (this.CU.type == 'AD' || this.CU.type == 'AC' || this.CU.type == 'AE') {
            let sendData = { mode: 'delete-deal-agent-dummy', agent: agent.agentID, dealID: this.id }
            this.read.updateAnyAPI(sendData).subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        let index = this.deal_agent_dummy.indexOf(agent)
                        this.deal_agent_dummy.splice(index, 1)
                        this.inline_reloader = !this.inline_reloader
                    }
                }
            });
        } else {
            this.read.alertMe('Access Denied', 'You dont have permission. Please contact accouts department', 'error')
        }
    }

    checkLMSID(LMSID: any) {
        if (LMSID != '') {
            this.viewLead(LMSID)
        }
    }

    viewLead(lead: any) {
        let sendData = {
            leadID: lead
        }
        const dialogRef = this.matDialog.open(ViewboxComponent, {
            disableClose: true,
            data: sendData,
            width: '60vw',
            hasBackdrop: false,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
        });
    }

    viewInvoice(id: any) {
        let sendData = {
            invoiceID: id
        }
        const dialogRef = this.matDialog.open(InvoiceviewComponent, {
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
                this.dealDetails()
            }
        });
    }

    goBack() {
        this.location.back();
    }

    setUserPick(user: any, user_party: any) {
        this.setParty(user_party, user.id)
    }

    setPaymentmode(pmode: any) {
        this.pmode = pmode
        this.checkCashFlow()
    }
    checkCashFlow() {
        if (this.pmode == 'cash' && parseFloat(this.actual_commission_amount) > 55000) {
            this.cash_ex_alert = true
        } else {
            this.cash_ex_alert = false
        }
    }

    setJointUserPick(users: any, user_party: any) {
        if (user_party == 'first') {
            this.join_1_array = users
        }
        if (user_party == 'second') {
            this.join_2_array = users
        }
    }

    createNew(type: any) {
        let sendData = { type: type }
        const dialogRef = this.matDialog.open(AdddatatypeComponent, {
            disableClose: true,
            data: sendData,
            width: '60vw',
            maxHeight: '70vh',
            minHeight: '500px',
            panelClass: 'regular-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            this.getAssetData()
        });
    }

    changeRef() {
        this.edit_ref_mode = true
    }
    saveRefAPI(new_ref: any) {
        let sendData = { mode: 'edit-deal-ref-number', ref: new_ref, dealID: this.id }
        if (new_ref != '' && new_ref != this.deal_details.ref_number) {
            this.read.updateAnyAPI(sendData).subscribe({
                next: (res) => {
                    this.saveloader = false
                    if (res.status == 'success') {
                        this.edit_ref_mode = false
                        this.dealDetails();
                    } else {
                        this.snackbar.open(res.message, 'OK');
                    }
                }
            });
        } else {
            this.snackbar.open('Invalid entry', 'OK');
        }
    }

    readany(sendData: any) {
        this.read.generalReadAPI(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.next_id = res.next_id
                    this.new_ref = res.new_ref
                }
            }
        });
    }

    showPreview(mode: any) {
        if (mode == 'whatsapp') {
            this.preview_whatsapp = true
        } else if (mode == 'cong') {
            this.preview_cong = true
        }
        else if (mode == 'aml') {
            this.preview_aml = true
        }
    }

    copyText(msg: any) {
        let extractedContent = msg.innerText;
        navigator.clipboard.writeText(extractedContent).then(() => {
            this.wh_message = 'Copied to clipboard!';
        }).catch(err => {
            this.wh_message = 'Failed to copy text.';
        });
    }


    sendNow() {
        if (this.preview_cong || this.preview_aml) {
            let sendData = { mode: 'send_email', dealID: this.id, cong: this.preview_cong, aml: this.preview_aml, docs_required: this.selectedValues, to_aml_email: this.selectedValuesEmailAML, to_cong_email: this.selectedValuesEmailCong }

            this.read.sendEmailAlert(sendData).subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.read.alertMe('Email Sent', 'Email has been sent successfully', 'success')
                        this.dealDetails();
                    }
                }
            });
        }
    }

    sentWhatsapp() {
        let sendData = { mode: 'sent_whatsapp', dealID: this.id }
        this.read.sendEmailAlert(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.read.alertMe('Message Sent', 'Whatsapp message has been sent', 'success')
                    this.dealDetails();
                }
            }
        });

    }

    onCheckboxChange(slug: string, event: Event) {
        const isChecked = (event.target as HTMLInputElement).checked;
        if (isChecked) {
            this.selectedValues.push(slug);
        } else {
            const index = this.selectedValues.indexOf(slug);
            if (index > -1) {
                this.selectedValues.splice(index, 1);
            }
        }
    }

    onCheckboxChangeemailAML(email: string, event: Event) {
        const isChecked = (event.target as HTMLInputElement).checked;
        if (isChecked) {
            this.selectedValuesEmailAML.push(email);
        } else {
            const index = this.selectedValuesEmailAML.indexOf(email);
            if (index > -1) {
                this.selectedValuesEmailAML.splice(index, 1);
            }
        }
    }

    onCheckboxChangeemailCong(email: string, event: Event) {
        const isChecked = (event.target as HTMLInputElement).checked;
        if (isChecked) {
            this.selectedValuesEmailCong.push(email);
        } else {
            const index = this.selectedValuesEmailCong.indexOf(email);
            if (index > -1) {
                this.selectedValuesEmailCong.splice(index, 1);
            }
        }
    }


    ngOnDestroy() { this.sub.unsubscribe(); }

}
