import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule, ReactiveFormsModule } from '@angular/forms';
import { MatFormFieldModule } from "@angular/material/form-field";
import { NgbModule } from '@ng-bootstrap/ng-bootstrap';
import { NgbDropdownModule, NgbDatepickerModule } from '@ng-bootstrap/ng-bootstrap';
import { NgSelectModule } from '@ng-select/ng-select';
import { PickerComponent } from './picker/picker.component';
import { UserpickerComponent } from './userpicker/userpicker.component';
import { SharedModule } from '../../pages/shared/shared.module';
import { AdddatatypeComponent } from './adddatatype/adddatatype.component'
import { MatSnackBarModule } from '@angular/material/snack-bar';
import { SweetAlert2Module } from '@sweetalert2/ngx-sweetalert2';

@NgModule({
    declarations: [
        PickerComponent,
        UserpickerComponent,
        AdddatatypeComponent
    ],
    imports: [
        CommonModule,
        NgSelectModule,
        NgbDropdownModule,
        NgbDatepickerModule,
        NgbDatepickerModule,
        SweetAlert2Module,
        NgbModule,
        MatFormFieldModule,
        MatSnackBarModule,
        FormsModule,
        SharedModule,
        ReactiveFormsModule
    ],
    exports: [
        PickerComponent,
        UserpickerComponent,
        AdddatatypeComponent
    ]
})
export class DaterangeModule { }

