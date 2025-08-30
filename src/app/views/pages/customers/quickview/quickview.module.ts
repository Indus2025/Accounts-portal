import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { QuickviewComponent } from './quickview.component';
import { SweetAlert2Module } from '@sweetalert2/ngx-sweetalert2';


@NgModule({
    declarations: [QuickviewComponent],
    imports: [
        CommonModule,
        SweetAlert2Module.forRoot()
    ],
    exports: [QuickviewComponent],
})
export class QuickviewModule { }
