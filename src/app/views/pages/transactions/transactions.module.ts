import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { TransactionsComponent } from './transactions.component';
import { Routes, RouterModule } from '@angular/router';
import { NgbModule } from '@ng-bootstrap/ng-bootstrap';
import { FeatherIconModule } from 'src/app/core/feather-icon/feather-icon.module';
import { NgbDropdownModule, NgbDatepickerModule } from '@ng-bootstrap/ng-bootstrap';
import { MatTableModule } from "@angular/material/table";
import { MatPaginatorModule } from '@angular/material/paginator';
import { MatCheckboxModule } from "@angular/material/checkbox";
import { MatMenuModule } from '@angular/material/menu';
import { DragDropModule } from '@angular/cdk/drag-drop';
import { NewdealComponent } from './newdeal/newdeal.component';
import { ExternalshareComponent } from './externalshare/externalshare.component';
import { InternalshareComponent } from './internalshare/internalshare.component';
import { EditinternalsharingComponent } from './editinternalsharing/editinternalsharing.component';
import { OtherexpenseComponent } from './otherexpense/otherexpense.component';
import { FormsModule, ReactiveFormsModule } from '@angular/forms';
import { MatFormFieldModule } from "@angular/material/form-field";
import { NgSelectModule } from '@ng-select/ng-select';
import { MatSelectModule } from '@angular/material/select';
import { NgApexchartsModule } from "ng-apexcharts";
import { NgxMaskModule } from 'ngx-mask';
import { MatDialogModule } from '@angular/material/dialog';
import { EditexternalComponent } from './editexternal/editexternal.component';
import { SweetAlert2Module } from '@sweetalert2/ngx-sweetalert2';
import { CreateinvoiceComponent } from './createinvoice/createinvoice.component';
import { InvoiceitemComponent } from './invoiceitem/invoiceitem.component';
import { EditattachmentComponent } from './editattachment/editattachment.component';
import { InvoicesComponent } from './invoices/invoices.component';
import { InvoiceviewComponent } from './invoiceview/invoiceview.component';
import { InvoiceclaimComponent } from './invoiceclaim/invoiceclaim.component';
import { AddclaimComponent } from './addclaim/addclaim.component';
import { InvoiceComponent } from './invoice/invoice.component';
import { DealinvoicesComponent } from './dealinvoices/dealinvoices.component';
import { ViewdealComponent } from './viewdeal/viewdeal.component';
import { AttachmentModule } from '../attachment/attachment.module';
import { DaterangeModule } from '../daterange/daterange.module';
import { QuickviewModule } from '../customers/quickview/quickview.module';
import { DealfinanceComponent } from './dealfinance/dealfinance.component';
import { InternalsharingmainComponent } from './internalsharingmain/internalsharingmain.component';
import { ExternalsharingmainComponent } from './externalsharingmain/externalsharingmain.component';
import { OtherexpencesmainComponent } from './otherexpencesmain/otherexpencesmain.component';
import { AddinternalshareComponent } from './addinternalshare/addinternalshare.component';
import { AdditionalexpenseComponent } from './additionalexpense/additionalexpense.component';
import { AddadditionalexpenseComponent } from './addadditionalexpense/addadditionalexpense.component';
import { OtherinternalexpensesComponent } from './otherinternalexpenses/otherinternalexpenses.component';
import { AddotherinternalexpensesComponent } from './addotherinternalexpenses/addotherinternalexpenses.component';
import { BudgetComponent } from './budget/budget.component';
import { RecVoucherComponent } from './rec-voucher/rec-voucher.component';
import { PayvoucherComponent } from './payvoucher/payvoucher.component';
import { AddpayvoucherComponent } from './addpayvoucher/addpayvoucher.component';
import { ChequerequestComponent } from './chequerequest/chequerequest.component';
import { AddchequerequestComponent } from './addchequerequest/addchequerequest.component';
import { ViewchequeComponent } from './viewcheque/viewcheque.component';
import { SendapparelComponent } from './sendapparel/sendapparel.component';
import { EditinvoiceComponent } from './editinvoice/editinvoice.component';
import { AddrecvoucherComponent } from './addrecvoucher/addrecvoucher.component';
import { SharedModule } from '../../pages/shared/shared.module';
import { CdfrequestComponent } from './cdfrequest/cdfrequest.component';
import { CdfreqviewComponent } from './cdfreqview/cdfreqview.component'
import { LmsModule } from '../lms/lms.module';
import { ConvertdealComponent } from './convertdeal/convertdeal.component';
import { AmlreportComponent } from './amlreport/amlreport.component';
import { BudgetcheckComponent } from './budgetcheck/budgetcheck.component';
import { WhatsmissingComponent } from './whatsmissing/whatsmissing.component';
import { BudgetlistComponent } from './budgetlist/budgetlist.component';
import { TagInputModule } from 'ngx-chips';
import { SalesagrComponent } from './salesagr/salesagr.component';
import { ClipboardModule } from '@angular/cdk/clipboard';
import { KyclistComponent } from './kyclist/kyclist.component';
import { KycviewComponent } from './kycview/kycview.component';
import { DocoverviewComponent } from './docoverview/docoverview.component';




const routes: Routes = [
    {
        path: 'list',
        component: TransactionsComponent
    },
    {
        path: 'add',
        component: NewdealComponent
    },
    {
        path: 'update',
        component: NewdealComponent
    },
    {
        path: 'editexternal',
        component: EditexternalComponent
    },
    {
        path: 'external',
        component: ExternalshareComponent
    },
    {
        path: 'invoices',
        component: InvoicesComponent
    },
    {
        path: 'receipt-vouchers',
        component: RecVoucherComponent
    },
    {
        path: 'payment-vouchers',
        component: PayvoucherComponent
    },
    {
        path: 'cheque-request',
        component: ChequerequestComponent
    },
    {
        path: 'cdf-request',
        component: CdfrequestComponent
    },
    {
        path: 'aml-report',
        component: AmlreportComponent
    },
    {
        path: 'budget-calculator',
        component: BudgetcheckComponent
    },
    {
        path: 'budget-list',
        component: BudgetlistComponent
    },
    {
        path: 'kyc-list',
        component: KyclistComponent
    }
]

@NgModule({
    declarations: [
        TransactionsComponent,
        NewdealComponent,
        ExternalshareComponent,
        InternalshareComponent,
        EditinternalsharingComponent,
        OtherexpenseComponent,
        EditexternalComponent,
        CreateinvoiceComponent,
        InvoiceitemComponent,
        EditattachmentComponent,
        InvoicesComponent,
        InvoiceviewComponent,
        InvoiceclaimComponent,
        AddclaimComponent,
        InvoiceComponent,
        DealinvoicesComponent,
        ViewdealComponent,
        DealfinanceComponent,
        InternalsharingmainComponent,
        ExternalsharingmainComponent,
        OtherexpencesmainComponent,
        AddinternalshareComponent,
        AdditionalexpenseComponent,
        AddadditionalexpenseComponent,
        OtherinternalexpensesComponent,
        AddotherinternalexpensesComponent,
        BudgetComponent,
        RecVoucherComponent,
        PayvoucherComponent,
        AddpayvoucherComponent,
        ChequerequestComponent,
        AddchequerequestComponent,
        ViewchequeComponent,
        SendapparelComponent,
        EditinvoiceComponent,
        AddrecvoucherComponent,
        CdfrequestComponent,
        CdfreqviewComponent,
        ConvertdealComponent,
        // CountUpDirective,
        AmlreportComponent,
        BudgetcheckComponent,
        WhatsmissingComponent,
        BudgetlistComponent,
        SalesagrComponent,
        KyclistComponent,
        KycviewComponent,
        DocoverviewComponent
    ],
    imports: [
        CommonModule,
        MatTableModule,
        MatSelectModule,
        NgSelectModule,
        MatDialogModule,
        TagInputModule,
        NgbModule,
        MatPaginatorModule,
        MatMenuModule,
        MatFormFieldModule,
        ClipboardModule,
        SharedModule,
        MatCheckboxModule,
        SweetAlert2Module.forRoot(),
        FormsModule,
        NgxMaskModule.forRoot({ validation: false }),
        ReactiveFormsModule,
        DragDropModule,
        RouterModule.forChild(routes),
        FeatherIconModule,
        NgApexchartsModule,
        NgbDropdownModule,
        NgbDatepickerModule,
        AttachmentModule,
        QuickviewModule,
        DaterangeModule,
        LmsModule
    ],
    exports: [
        TransactionsComponent
    ]
})
export class TransactionsModule { }
