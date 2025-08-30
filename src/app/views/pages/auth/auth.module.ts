import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { LoginComponent } from './login/login.component';
import { RegisterComponent } from './register/register.component';
import { Routes, RouterModule } from '@angular/router';
import { AuthComponent } from './auth.component';
import { FormsModule, ReactiveFormsModule } from '@angular/forms';
import { MatFormFieldModule } from "@angular/material/form-field";
import { MatInputModule } from "@angular/material/input";
import { CarouselModule } from 'ngx-owl-carousel-o';
import { MatSnackBarModule } from '@angular/material/snack-bar';
import { AutologinComponent } from './autologin/autologin.component';


const routes: Routes = [
    {
        path: '',
        component: AuthComponent,
        children: [
            {
                path: '',
                redirectTo: 'login',
                pathMatch: 'full'
            },
            {
                path: 'login',
                component: LoginComponent
            },
            {
                path: 'register',
                component: RegisterComponent
            },
            {
                path: 'autologin',
                component: AutologinComponent
            }
        ]
    },
]

@NgModule({
    declarations: [LoginComponent, RegisterComponent, AuthComponent, AutologinComponent],
    imports: [
        CommonModule,
        ReactiveFormsModule,
        FormsModule,
        CarouselModule,
        MatFormFieldModule,
        MatSnackBarModule,
        MatInputModule,
        RouterModule.forChild(routes)
    ]
})
export class AuthModule { }
