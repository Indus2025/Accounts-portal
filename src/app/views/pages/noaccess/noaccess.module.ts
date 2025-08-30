import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { Routes, RouterModule } from '@angular/router';
import { NoaccessComponent } from './noaccess.component';



const routes: Routes = [
    {
        path: '',
        component: NoaccessComponent
    }
]

@NgModule({
    declarations: [

    ],
    imports: [
        CommonModule,
        RouterModule.forChild(routes),
    ]
})
export class NoaccessModule { }
