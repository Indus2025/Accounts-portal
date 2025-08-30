import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { Routes, RouterModule } from '@angular/router';
import { FormsModule, ReactiveFormsModule } from '@angular/forms';
import { MatFormFieldModule } from "@angular/material/form-field";
import { FeatherIconModule } from 'src/app/core/feather-icon/feather-icon.module';
import { NgbDropdownModule, NgbModule, NgbDatepickerModule } from '@ng-bootstrap/ng-bootstrap';
import { AngularCropperjsModule } from 'angular-cropperjs';
import { MatTableModule } from "@angular/material/table";
import { MatPaginatorModule } from '@angular/material/paginator';
import { DragDropModule } from '@angular/cdk/drag-drop';
import { NgSelectModule } from '@ng-select/ng-select';
import { MatSelectModule } from '@angular/material/select';
import { ArchwizardModule } from 'angular-archwizard';
import { NgxMaskModule } from 'ngx-mask';
import { MatDialogModule } from '@angular/material/dialog';
import { MatCheckboxModule } from "@angular/material/checkbox";
import { SweetAlert2Module } from '@sweetalert2/ngx-sweetalert2';
import { NgApexchartsModule } from "ng-apexcharts";
import { AttachmentModule } from '../attachment/attachment.module';
import { LmsComponent } from './lms.component';
import { LeadsComponent } from './leads/leads.component';
import { ViewboxComponent } from './viewbox/viewbox.component';
import { LeadviewComponent } from './leadview/leadview.component';
import { LeadtimelineComponent } from './leadtimeline/leadtimeline.component';

import { PerfectScrollbarModule } from 'ngx-perfect-scrollbar';
import { PERFECT_SCROLLBAR_CONFIG } from 'ngx-perfect-scrollbar';
import { PerfectScrollbarConfigInterface } from 'ngx-perfect-scrollbar';
import { UpdateleadComponent } from './updatelead/updatelead.component';
import { ConnectComponent } from './connect/connect.component';
import { SharedModule } from '../../pages/shared/shared.module';
import { DaterangeModule } from '../daterange/daterange.module';
import { ConnectleadComponent } from './connectlead/connectlead.component';

const DEFAULT_PERFECT_SCROLLBAR_CONFIG: PerfectScrollbarConfigInterface = {
    suppressScrollX: true
};



const routes: Routes = [
    {
        path: '',
        component: LmsComponent
    },
    {
        path: 'lead',
        children: [
            {
                path: 'list',
                component: LeadsComponent
            },
            {
                path: 'connect',
                component: ConnectComponent
            }
        ]

    }
]

@NgModule({
    declarations: [
        LmsComponent,
        LeadsComponent,
        ViewboxComponent,
        LeadviewComponent,
        LeadtimelineComponent,
        UpdateleadComponent,
        ConnectComponent,
        ConnectleadComponent
    ],
    exports: [
        ConnectleadComponent,
        LeadviewComponent
    ],
    imports: [
        DragDropModule,
        CommonModule,
        MatCheckboxModule,
        MatTableModule,
        MatSelectModule,
        NgSelectModule,
        AttachmentModule,
        PerfectScrollbarModule,
        MatDialogModule,
        MatPaginatorModule,
        NgbModule,
        AngularCropperjsModule,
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
        SharedModule,
        DaterangeModule
    ],
    providers: [
        {
            provide: PERFECT_SCROLLBAR_CONFIG,
            useValue: DEFAULT_PERFECT_SCROLLBAR_CONFIG
        }
    ]
})
export class LmsModule { }