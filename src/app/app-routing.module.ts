import { NgModule } from '@angular/core';
import { Routes, RouterModule } from '@angular/router';
import { BaseComponent } from './views/layout/base/base.component';
import { AuthGuard } from './core/guard/auth.guard';
import { ErrorPageComponent } from './views/pages/error-page/error-page.component';


const routes: Routes = [
    { path: 'auth', loadChildren: () => import('./views/pages/auth/auth.module').then(m => m.AuthModule) },
    { path: '', loadChildren: () => import('./views/pages/auth/auth.module').then(m => m.AuthModule) },
    {
        path: '',
        component: BaseComponent,
        canActivate: [AuthGuard],
        children: [
            {
                path: 'dashboard',
                loadChildren: () => import('./views/pages/dashboard/dashboard.module').then(m => m.DashboardModule)
            },
            {
                path: 'transactions',
                loadChildren: () => import('./views/pages/transactions/transactions.module').then(m => m.TransactionsModule)
            },
            {
                path: 'report',
                loadChildren: () => import('./views/pages/report/report.module').then(m => m.ReportModule)
            },
            {
                path: 'lms',
                loadChildren: () => import('./views/pages/lms/lms.module').then(m => m.LmsModule)
            },
            {
                path: 'users',
                loadChildren: () => import('./views/pages/customers/customers.module').then(m => m.CustomersModule)
            },
            {
                path: 'task',
                loadChildren: () => import('./views/pages/task/task.module').then(m => m.TaskModule)
            },
            {
                path: 'assets',
                loadChildren: () => import('./views/pages/assets/assets.module').then(m => m.AssetsModule)
            },
            {
                path: 'noaccess',
                loadChildren: () => import('./views/pages/noaccess/noaccess.module').then(m => m.NoaccessModule)
            },
            { path: '', redirectTo: 'task/task/list', pathMatch: 'full' },
            { path: '**', redirectTo: 'task/task/list', pathMatch: 'full' }
        ]
    },
    {
        path: 'error',
        component: ErrorPageComponent,
        data: {
            'type': 404,
            'title': 'Page Not Found',
            'desc': 'Oopps!! The page you were looking for doesn\'t exist.'
        }
    },
    {
        path: 'error/:type',
        component: ErrorPageComponent
    },
    { path: '**', redirectTo: 'error', pathMatch: 'full' }
];

@NgModule({
    imports: [RouterModule.forRoot(routes, { scrollPositionRestoration: 'top' })],
    exports: [RouterModule]
})
export class AppRoutingModule { }
