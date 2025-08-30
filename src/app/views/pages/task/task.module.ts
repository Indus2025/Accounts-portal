import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { Routes, RouterModule } from '@angular/router';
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
import { MatSelectModule } from '@angular/material/select';
import { ArchwizardModule } from 'angular-archwizard';
import { NgxMaskModule } from 'ngx-mask';
import { MatDialogModule } from '@angular/material/dialog';
import { MatCheckboxModule } from "@angular/material/checkbox";
import { SweetAlert2Module } from '@sweetalert2/ngx-sweetalert2';
import { TasklistComponent } from './tasklist/tasklist.component';
import { TaskaddComponent } from './taskadd/taskadd.component';
import { ViewtaskComponent } from './viewtask/viewtask.component';
import { AttachmentModule } from '../attachment/attachment.module';
import { TaskupdateComponent } from './taskupdate/taskupdate.component';
import { MatSnackBarModule } from '@angular/material/snack-bar';
import { SharedModule } from "../shared/shared.module";
import { DaterangeModule } from '../daterange/daterange.module';
import { TaskreportComponent } from './taskreport/taskreport.component';
import { TransferComponent } from './transfer/transfer.component';
import { AddtobucketComponent } from './addtobucket/addtobucket.component';
import { TasksComponent } from './tasks/tasks.component';
import { NewdailytaskComponent } from './newdailytask/newdailytask.component';



const routes: Routes = [
    {
        path: '',
        component: TasklistComponent
    },
    {
        path: 'task',
        children: [
            {
                path: 'add',
                component: TaskaddComponent
            },
            {
                path: 'list',
                component: TasklistComponent
            },
            {
                path: 'group',
                component: TasksComponent
            },
            {
                path: 'report',
                component: TaskreportComponent
            }
        ]

    }
]

@NgModule({
    declarations: [
        TaskaddComponent,
        TasklistComponent,
        ViewtaskComponent,
        TaskupdateComponent,
        TaskreportComponent,
        TransferComponent,
        AddtobucketComponent,
        TasksComponent,
        NewdailytaskComponent
    ],
    imports: [
        DragDropModule,
        CommonModule,
        MatCheckboxModule,
        MatTableModule,
        MatSelectModule,
        NgSelectModule,
        MatDialogModule,
        MatSnackBarModule,
        MatPaginatorModule,
        NgbModule,
        AngularCropperjsModule,
        MatFormFieldModule,
        SweetAlert2Module.forRoot(),
        FormsModule,
        NgxMaskModule.forRoot({ validation: false }),
        ArchwizardModule,
        ReactiveFormsModule,
        RouterModule.forChild(routes),
        FeatherIconModule,
        NgbDropdownModule,
        NgbDatepickerModule,
        AttachmentModule,
        SharedModule,
        DaterangeModule
    ]
})
export class TaskModule { }