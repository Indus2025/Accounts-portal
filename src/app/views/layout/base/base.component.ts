import { Component, OnInit } from '@angular/core';
import { Router, RouteConfigLoadStart, RouteConfigLoadEnd } from '@angular/router';
import { AuthService } from '../../../_services/auth.service'
import { interval, Subscription } from 'rxjs'
import { ReadService } from '../../../_services/read.service';


@Component({
    selector: 'app-base',
    templateUrl: './base.component.html',
    styleUrls: ['./base.component.scss']
})
export class BaseComponent implements OnInit {

    isLoading: boolean;

    loggedIn: boolean = false
    is_locked: boolean = false
    user_data: any = {}
    loader: boolean = false
    userName: any = -''
    userDP: any = ''

    constructor(private router: Router, private auth: AuthService, public read: ReadService) {



        this.auth.checkLogIn.subscribe(res => {
            this.loggedIn = res;
        });

        if (this.loggedIn) {
            this.auth.runValidityCheck();
            this.appData();
            const source = interval(1600000);
            const subscribe = source.subscribe(val => this.appData());
        } else { this.auth.logout() }

    }

    appData() {
        this.isLoading = true
        if (this.loggedIn) {
            let sendData = { mode: 'view_current_user' }
            this.read.generalReadAPI(sendData).subscribe({
                next: (res) => {
                    this.loader = false;
                    this.user_data = res.user
                    if (this.user_data?.first_name) {
                        this.userName = this.user_data?.first_name + ' ' + this.user_data?.last_name
                        this.userDP = this.user_data.dp
                    }
                    this.isLoading = false;

                }
            });
        }

    }

    ngOnInit(): void {
    }

}
