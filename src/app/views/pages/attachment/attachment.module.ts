import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { AttachdocComponent } from './attachdoc/attachdoc.component';
import { NgbModule } from '@ng-bootstrap/ng-bootstrap';
import { SweetAlert2Module } from '@sweetalert2/ngx-sweetalert2';
// Ngx-dropzone-wrapper
import { DropzoneModule } from 'ngx-dropzone-wrapper';
import { DROPZONE_CONFIG } from 'ngx-dropzone-wrapper';
import { DropzoneConfigInterface } from 'ngx-dropzone-wrapper';
import { AttachlistComponent } from './attachlist/attachlist.component';
import { EmailtemplateComponent } from './emailtemplate/emailtemplate.component';
import { ViewanyfileComponent } from './viewanyfile/viewanyfile.component';
import { DragDropModule } from '@angular/cdk/drag-drop';
const DEFAULT_DROPZONE_CONFIG: DropzoneConfigInterface = {
    // Change this to your upload POST address:
    url: 'https://httpbin.org/post',
    maxFilesize: 50,
    acceptedFiles: "image/*,application/pdf,.doc,.docx,.xls,.xlsx,.csv,.tsv,.ppt,.pptx,.pages,.odt,.rtf,.eml,.msg,.jfif"
};


@NgModule({
    declarations: [
        AttachdocComponent,
        AttachlistComponent,
        EmailtemplateComponent,
        ViewanyfileComponent
    ],
    exports: [
        AttachdocComponent,
        AttachlistComponent,
        EmailtemplateComponent,
        ViewanyfileComponent
    ],
    imports: [
        NgbModule,
        CommonModule,
        DropzoneModule,
        DragDropModule,
        SweetAlert2Module.forRoot()
    ],
    providers: [
        {
            provide: DROPZONE_CONFIG,
            useValue: DEFAULT_DROPZONE_CONFIG
        }, // Ngx-dropzone-wrapper
    ]
})
export class AttachmentModule { }
