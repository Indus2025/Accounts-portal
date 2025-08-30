import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { AssetsComponent } from './assets.component';
import { LockerComponent } from './locker/locker.component';
import { Routes, RouterModule } from '@angular/router';
import { NgbModule } from '@ng-bootstrap/ng-bootstrap';
import { AttachmentModule } from '../attachment/attachment.module';
import { DragDropModule } from '@angular/cdk/drag-drop';
import { FormsModule, ReactiveFormsModule } from '@angular/forms';
import { MatFormFieldModule } from "@angular/material/form-field";
import { MatPaginatorModule } from '@angular/material/paginator';
import { NgxMaskModule } from 'ngx-mask';
import { MatDialogModule } from '@angular/material/dialog';
import { SweetAlert2Module } from '@sweetalert2/ngx-sweetalert2';
import { FoldersComponent } from './folders/folders.component';
import { FilesComponent } from './files/files.component';
import { MatSnackBarModule } from '@angular/material/snack-bar';
import { DropzoneModule } from 'ngx-dropzone-wrapper';
import { DROPZONE_CONFIG } from 'ngx-dropzone-wrapper';
import { DropzoneConfigInterface } from 'ngx-dropzone-wrapper';
import { ViewfileComponent } from './viewfile/viewfile.component';
const DEFAULT_DROPZONE_CONFIG: DropzoneConfigInterface = {
    // Change this to your upload POST address:
    url: 'https://httpbin.org/post',
    maxFilesize: 50,
    acceptedFiles: "image/*,application/pdf,.doc,.docx,.xls,.xlsx,.csv,.tsv,.ppt,.pptx,.pages,.odt,.rtf,.eml,.msg,.jfif"
}


const routes: Routes = [
    {
        path: '',
        component: AssetsComponent
    },
    {
        path: 'locker',
        children: [
            {
                path: 'file-manager',
                component: FoldersComponent
            },
            {
                path: 'files',
                component: FilesComponent
            },
            {
                path: '',
                component: LockerComponent
            }
        ]

    }
]

@NgModule({
    declarations: [
        AssetsComponent,
        LockerComponent,
        FoldersComponent,
        FilesComponent,
        ViewfileComponent
    ],
    imports: [
        DragDropModule,
        CommonModule,
        FormsModule,
        MatSnackBarModule,
        MatDialogModule,
        MatFormFieldModule,
        ReactiveFormsModule,
        NgbModule,
        MatPaginatorModule,
        DropzoneModule,
        SweetAlert2Module.forRoot(),
        NgxMaskModule.forRoot({ validation: false }),
        RouterModule.forChild(routes),
        AttachmentModule
    ],
    providers: [
        {
            provide: DROPZONE_CONFIG,
            useValue: DEFAULT_DROPZONE_CONFIG
        }
    ]
})
export class AssetsModule { }
