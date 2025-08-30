import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { NewcustomerComponent } from './newcustomer/newcustomer.component';
import { Routes, RouterModule } from '@angular/router';
import { CustomersComponent } from './customers.component';
import { FormsModule, ReactiveFormsModule } from '@angular/forms';
import { MatFormFieldModule } from "@angular/material/form-field";
import { NgbModule } from '@ng-bootstrap/ng-bootstrap';
import { FeatherIconModule } from 'src/app/core/feather-icon/feather-icon.module';
import { NgbDropdownModule, NgbDatepickerModule } from '@ng-bootstrap/ng-bootstrap';
import { AngularCropperjsModule } from 'angular-cropperjs';
import { MatTableModule } from "@angular/material/table";
import { MatPaginatorModule } from '@angular/material/paginator';
import { DragDropModule } from '@angular/cdk/drag-drop';
import { NgSelectModule } from '@ng-select/ng-select';
import { MatSnackBarModule } from '@angular/material/snack-bar';
import { MatSelectModule } from '@angular/material/select';
import { ArchwizardModule } from 'angular-archwizard';
import { NgxMaskModule } from 'ngx-mask';
import { MatDialogModule } from '@angular/material/dialog';
import { MatCheckboxModule } from "@angular/material/checkbox";
import { SweetAlert2Module } from '@sweetalert2/ngx-sweetalert2';
import { NewbankComponent } from './newbank/newbank.component';
import { CustomerviewComponent } from './customerview/customerview.component';
import { DuplicatecustomerComponent } from './duplicatecustomer/duplicatecustomer.component';
import { NgApexchartsModule } from "ng-apexcharts";
import { CustomerslistComponent } from './customerslist/customerslist.component';
import { InternalusersComponent } from './internalusers/internalusers.component';
import { AddinternaluserComponent } from './addinternaluser/addinternaluser.component';
import { AddexternaluserComponent } from './addexternaluser/addexternaluser.component';
import { ReportComponent } from './report/report.component';
import { ViewagentComponent } from './viewagent/viewagent.component';
import { SetdpComponent } from './setdp/setdp.component';
import { ExternalusersComponent } from './externalusers/externalusers.component';
import { ViewexternaluserComponent } from './viewexternaluser/viewexternaluser.component';
import { AttachmentModule } from '../attachment/attachment.module';
import { MatProgressSpinnerModule } from '@angular/material/progress-spinner';
import { QuickviewModule } from './quickview/quickview.module';
import { MyaccountComponent } from './myaccount/myaccount.component';
import { KycComponent } from './kyc/kyc.component';
import { CompliancereviewComponent } from './compliancereview/compliancereview.component';
import { AttendanceComponent } from './attendance/attendance.component';
import { RequestComponent } from './request/request.component';
import { AddleaverequestComponent } from './addleaverequest/addleaverequest.component';
import { DaterangeModule } from '../daterange/daterange.module';
import { PermissionComponent } from './permission/permission.component';
import { MatTabsModule } from '@angular/material/tabs';
import { CashadvrequestComponent } from './cashadvrequest/cashadvrequest.component';
import { PassportrequestComponent } from './passportrequest/passportrequest.component';
import { PostexpenseComponent } from './postexpense/postexpense.component';
import { SharedModule } from '../shared/shared.module';
import { ToplistComponent } from './toplist/toplist.component';
import { PostincomeComponent } from './postincome/postincome.component';
import { ViewexpenstransComponent } from './viewexpenstrans/viewexpenstrans.component';


const routes: Routes = [
    {
        path: '',
        component: InternalusersComponent
    },
    {
        path: 'user-account',
        component: MyaccountComponent
    },
    {
        path: 'customers',
        children: [
            {
                path: 'list',
                component: CustomerslistComponent
            },
            {
                path: 'add',
                component: NewcustomerComponent
            },
            {
                path: 'update',
                component: NewcustomerComponent
            },
            {
                path: 'toplist',
                component: ToplistComponent
            }
        ]

    },
    {
        path: 'agents',
        children: [
            {
                path: 'list',
                component: InternalusersComponent,
            },
            {
                path: 'report',
                component: ReportComponent,
            }
        ]

    },
    {
        path: 'external',
        children: [
            {
                path: 'list',
                component: ExternalusersComponent,
            }
        ]

    },
    {
        path: 'employees',
        children: [
            {
                path: 'list',
                component: InternalusersComponent,
            },
            {
                path: 'attendance',
                component: AttendanceComponent,
            },
            {
                path: 'request',
                component: RequestComponent,
            },
            {
                path: 'cash-advance',
                component: CashadvrequestComponent,
            },
            {
                path: 'passport-request',
                component: PassportrequestComponent,
            }
        ]

    },
    {
        path: 'bank',
        component: NewbankComponent
    }
]

@NgModule({
    declarations: [
        NewcustomerComponent,
        CustomersComponent,
        NewbankComponent,
        CustomerviewComponent,
        DuplicatecustomerComponent,
        CustomerslistComponent,
        InternalusersComponent,
        AddinternaluserComponent,
        AddexternaluserComponent,
        ReportComponent,
        ViewagentComponent,
        SetdpComponent,
        ExternalusersComponent,
        ViewexternaluserComponent,
        MyaccountComponent,
        KycComponent,
        CompliancereviewComponent,
        AttendanceComponent,
        RequestComponent,
        AddleaverequestComponent,
        PermissionComponent,
        CashadvrequestComponent,
        PassportrequestComponent,
        PostexpenseComponent,
        ToplistComponent,
        PostincomeComponent,
        ViewexpenstransComponent


    ],
    imports: [
        DragDropModule,
        CommonModule,
        MatProgressSpinnerModule,
        MatCheckboxModule,
        MatTableModule,
        MatSelectModule,
        NgSelectModule,
        AttachmentModule,
        MatDialogModule,
        MatSnackBarModule,
        MatPaginatorModule,
        NgbModule,
        AngularCropperjsModule,
        MatTabsModule,
        MatFormFieldModule,
        SweetAlert2Module.forRoot(),
        FormsModule,
        NgApexchartsModule,
        NgxMaskModule.forRoot({ validation: false }),
        ArchwizardModule,
        ReactiveFormsModule,
        RouterModule.forChild(routes),
        FeatherIconModule,
        NgbDropdownModule,
        NgbDatepickerModule,
        QuickviewModule,
        DaterangeModule,
        SharedModule
    ]
})
export class CustomersModule { }