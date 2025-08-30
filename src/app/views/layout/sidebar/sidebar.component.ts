import { Component, OnInit, ViewChild, ElementRef, AfterViewInit, Inject, Input } from '@angular/core';
import { DOCUMENT, Location } from '@angular/common';



import MetisMenu from 'metismenujs';

import { MENU } from './menu';
import { MenuItem } from './menu.model';
import { Router, ActivatedRoute, NavigationEnd } from '@angular/router';

@Component({
    selector: 'app-sidebar',
    templateUrl: './sidebar.component.html',
    styleUrls: ['./sidebar.component.scss']
})
export class SidebarComponent implements OnInit, AfterViewInit {

    @ViewChild('sidebarToggler') sidebarToggler: ElementRef;

    filter: any = {}
    financial_year: any = 2025
    menuItems: MenuItem[] = [];
    @ViewChild('sidebarMenu') sidebarMenu: ElementRef;
    @Input() user_data: any;


    constructor(@Inject(DOCUMENT) private document: Document, router: Router, private location: Location,
        public route: ActivatedRoute,) {
        router.events.forEach((event) => {
            if (event instanceof NavigationEnd) {

                if (window.matchMedia('(max-width: 991px)').matches) {
                    this.document.body.classList.remove('sidebar-open');
                }

            }
        });
    }

    ngOnInit(): void {
        this.menuItems = MENU;

        const desktopMedium = window.matchMedia('(min-width:992px) and (max-width: 1199px)');
        desktopMedium.addEventListener('change', () => {
            this.iconSidebar;
        });
        this.iconSidebar(desktopMedium);

        this.route.queryParams.subscribe(params => {
            this.filter = params;
            if (this.filter.fy) {
                this.financial_year = this.filter.fy
            }
        });

    }

    ngAfterViewInit() {
        new MetisMenu(this.sidebarMenu.nativeElement);

    }

    /**
     * Toggle sidebar on hamburger button click
     */
    toggleSidebar(e: Event) {
        this.sidebarToggler.nativeElement.classList.toggle('active');
        this.sidebarToggler.nativeElement.classList.toggle('not-active');
        if (window.matchMedia('(min-width: 992px)').matches) {
            e.preventDefault();
            this.document.body.classList.toggle('sidebar-folded');
        } else if (window.matchMedia('(max-width: 991px)').matches) {
            e.preventDefault();
            this.document.body.classList.toggle('sidebar-open');
        }
    }

    combineQueryParams(params: any): any {
        return { ...params, fy: this.financial_year };
    }


    /**
     * Toggle settings-sidebar 
     */
    toggleSettingsSidebar(e: Event) {
        e.preventDefault();
        this.document.body.classList.toggle('settings-open');
    }


    /**
     * Open sidebar when hover (in folded folded state)
     */
    operSidebarFolded() {
        if (this.document.body.classList.contains('sidebar-folded')) {
            this.document.body.classList.add("open-sidebar-folded");
        }
    }


    /**
     * Fold sidebar after mouse leave (in folded state)
     */
    closeSidebarFolded() {
        if (this.document.body.classList.contains('sidebar-folded')) {
            this.document.body.classList.remove("open-sidebar-folded");
        }
    }

    /**
     * Sidebar-folded on desktop (min-width:992px and max-width: 1199px)
     */
    iconSidebar(mq: MediaQueryList) {
        if (mq.matches) {
            this.document.body.classList.add('sidebar-folded');
        } else {
            this.document.body.classList.remove('sidebar-folded');
        }
    }

    hasItems(item: MenuItem) {
        return item.subItems !== undefined ? item.subItems.length > 0 : false;
    }



    goBack() {
        this.location.back();
    }


}