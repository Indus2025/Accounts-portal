import { Component, OnInit, Inject, Input } from '@angular/core';
import { DOCUMENT } from '@angular/common';
import { AuthService } from '../../../_services/auth.service'
import { ReadService } from '../../../_services/read.service'
import { Subscription } from 'rxjs'



@Component({
    selector: 'app-navbar',
    templateUrl: './navbar.component.html',
    styleUrls: ['./navbar.component.scss']
})
export class NavbarComponent implements OnInit {

    private sub: Subscription = new Subscription();
    search_mode: boolean = false
    @Input() user_data: any;



    constructor(
        @Inject(DOCUMENT) private document: Document,
        private auth: AuthService,
        public read: ReadService) {



    }

    ngOnInit(): void {

    }

    toggleSidebar(e: Event) {
        e.preventDefault();
        this.document.body.classList.toggle('sidebar-open');
    }

    // get notifications and other messages
    appData(mode: any) {

    }

    ngOnDestroy() {
        this.sub.unsubscribe();
    }

    searchgAny(event: any) {
        if (event.length > 2) {
            this.search_mode = true
        } else {
            this.search_mode = false
        }

    }

    onLogout(e: Event) {
        this.auth.logout();
    }

}
