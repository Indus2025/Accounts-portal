import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { Routes, RouterModule } from '@angular/router';
import { FormsModule, ReactiveFormsModule } from '@angular/forms';
import { MatFormFieldModule } from "@angular/material/form-field";
import { NgbModule } from '@ng-bootstrap/ng-bootstrap';
import { FeatherIconModule } from 'src/app/core/feather-icon/feather-icon.module';
import { MatCheckboxModule } from "@angular/material/checkbox";
import { NgbDropdownModule, NgbDatepickerModule } from '@ng-bootstrap/ng-bootstrap';
import { AngularCropperjsModule } from 'angular-cropperjs';
import { MatTableModule } from "@angular/material/table";
import { MatPaginatorModule } from '@angular/material/paginator';
import { MatSortModule } from '@angular/material/sort';
import { DragDropModule } from '@angular/cdk/drag-drop';
import { NgSelectModule } from '@ng-select/ng-select';
import { ReportComponent } from './report.component';
import { BranchreportComponent } from './branchreport/branchreport.component';
import { NgApexchartsModule } from "ng-apexcharts";
import { DealreportComponent } from './dealreport/dealreport.component';
import { AgentreportComponent } from './agentreport/agentreport.component';
import { DaterangeModule } from '../daterange/daterange.module';
import { LeaderboardComponent } from './leaderboard/leaderboard.component';
import { SalesreportComponent } from './salesreport/salesreport.component';
import { TransactionsModule } from '../transactions/transactions.module';
import { ListingreportComponent } from './listingreport/listingreport.component';
import { MatDialogModule } from '@angular/material/dialog';
import { ViewlistingreportComponent } from './viewlistingreport/viewlistingreport.component';
import { SharedModule } from "../shared/shared.module";
import { SweetAlert2Module } from '@sweetalert2/ngx-sweetalert2';
import { AgentlistingComponent } from './agentlisting/agentlisting.component';
import { CommissionreportComponent } from './commissionreport/commissionreport.component';
import { DateFilterDialogComponent } from './date-filter-dialog/date-filter-dialog.component';

const routes: Routes = [
    {
        path: 'overview',
        children: [
            {
                path: '',
                component: ReportComponent
            },
            {
                path: 'branch',
                component: BranchreportComponent
            },
            {
                path: 'deal-report',
                component: DealreportComponent
            },
            {
                path: 'leaderboard',
                component: LeaderboardComponent
            },
            {
                path: 'sales-report',
                component: SalesreportComponent
            },
            {
                path: 'listing-report',
                component: ListingreportComponent
            },
            {
                path: 'commissionreport',
                component: CommissionreportComponent
            }

        ]

    }
]

@NgModule({
    declarations: [
        ReportComponent,
        BranchreportComponent,
        DealreportComponent,
        AgentreportComponent,
        LeaderboardComponent,
        SalesreportComponent,
        ListingreportComponent,
        ViewlistingreportComponent,
        AgentlistingComponent,
        CommissionreportComponent,
        DateFilterDialogComponent
    ],
    imports: [
        CommonModule,
        NgSelectModule,
        MatDialogModule,
        NgApexchartsModule,
        SweetAlert2Module,
        FormsModule,
        ReactiveFormsModule,
        MatCheckboxModule,
        MatFormFieldModule,
        NgbModule,
        FeatherIconModule,
        NgbDropdownModule,
        NgbDatepickerModule,
        AngularCropperjsModule,
        MatTableModule,
        MatSortModule,
        MatPaginatorModule,
        SharedModule,
        DaterangeModule,
        DragDropModule,
        RouterModule,
        RouterModule.forChild(routes),
        TransactionsModule
    ]
})
export class ReportModule { }
