import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { Routes, RouterModule } from '@angular/router';
import { FormsModule, ReactiveFormsModule } from '@angular/forms';
import { MatFormFieldModule } from "@angular/material/form-field";
import { MatAutocompleteModule } from "@angular/material/autocomplete";
import { NgSelectModule } from '@ng-select/ng-select';
import { MatSnackBarModule } from '@angular/material/snack-bar';
import { FeatherIconModule } from 'src/app/core/feather-icon/feather-icon.module';
import { NgbDropdownModule, NgbDatepickerModule } from '@ng-bootstrap/ng-bootstrap';
import { NgbModule } from '@ng-bootstrap/ng-bootstrap';
// Ng-ApexCharts
import { NgApexchartsModule } from "ng-apexcharts";
import { MatDialogModule } from '@angular/material/dialog';
import { DashboardComponent } from './dashboard.component';
import { DragDropModule } from '@angular/cdk/drag-drop';
import { VersionComponent } from './version/version.component';
import { MatCheckboxModule } from "@angular/material/checkbox";
import { BugreportComponent } from './bugreport/bugreport.component';
import { SettingsComponent } from './settings/settings.component';
import { SweetAlert2Module } from '@sweetalert2/ngx-sweetalert2';
import { BackupComponent } from './backup/backup.component';
import { ParameterComponent } from './parameter/parameter.component';
import { PaypackageComponent } from './paypackage/paypackage.component';
import { NgxMaskModule } from 'ngx-mask';
import { AutomationsComponent } from './automations/automations.component';
import { AddVersionDialogComponent } from './version/add-version-dialog/add-version-dialog.component';

const routes: Routes = [
    {
        path: '',
        component: VersionComponent
    },
    {
        path: 'version',
        component: VersionComponent
    },
    {
        path: 'settings',
        component: SettingsComponent,
        children: [
            {
                path: 'automations',
                component: AutomationsComponent
            }
        ]

    },
    {
        path: 'packages',
        component: PaypackageComponent
    }

]

@NgModule({
    declarations: [DashboardComponent, VersionComponent, BugreportComponent, SettingsComponent, BackupComponent, ParameterComponent, PaypackageComponent, AutomationsComponent, AddVersionDialogComponent],
    imports: [
        CommonModule,
        RouterModule.forChild(routes),
        FormsModule,
        MatFormFieldModule,
        NgbModule,
        NgxMaskModule.forRoot({ validation: false }),
        NgSelectModule,
        MatSnackBarModule,
        MatAutocompleteModule,
        ReactiveFormsModule,
        MatCheckboxModule,
        FeatherIconModule,
        MatDialogModule,
        SweetAlert2Module.forRoot(),
        DragDropModule,
        NgbDropdownModule,
        NgbDatepickerModule,
        NgApexchartsModule
    ]
})
export class DashboardModule { }
