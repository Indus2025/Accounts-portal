import { Component, OnInit } from '@angular/core';
import { Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from 'src/app/_services/read.service';
import { MatDialog } from '@angular/material/dialog';
import { BackupComponent } from '../backup/backup.component';
import { ParameterComponent } from '../parameter/parameter.component';
import { AutomationsComponent } from '../automations/automations.component';


@Component({
    selector: 'app-settings',
    templateUrl: './settings.component.html',
    styleUrls: ['./settings.component.scss']
})
export class SettingsComponent implements OnInit {

    private sub: Subscription = new Subscription();

    loader: boolean = false;
    setting_sidebar: boolean = false

    constructor(
        public read: ReadService,
        private router: Router,
        public route: ActivatedRoute,
        private matDialog: MatDialog
    ) { }

    ngOnInit(): void {

        // this.read.checkPermiss('settings')
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;

    }



    ngAfterViewInit() {

    }



    searchSettings() {
        const searchInput = document.getElementById("searchInput") as HTMLInputElement;
        const divs = document.querySelectorAll(".searc > div");
        searchInput.addEventListener("input", () => {
            const searchTerm = searchInput.value.toLowerCase();
            divs.forEach((div) => {
                const content = div.textContent?.toLowerCase() || "";
                if (content.includes(searchTerm)) {
                    (div as HTMLElement).style.display = "block";
                } else {
                    (div as HTMLElement).style.display = "none";
                }
            });
        });
    }



    openBackup() {
        let send = {}
        const dialogRef = this.matDialog.open(BackupComponent, {
            disableClose: true,
            data: send,
            minWidth: '650px',
            maxWidth: '750px',
            closeOnNavigation: true,
            panelClass: ''
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {

            if (result == 'success') {

            }
        });
    }


    openSetting(type: any) {
        this.setting_sidebar = true
    }
    backMain() {
        this.setting_sidebar = false
    }

    openParameters(param: any) {
        let send = { param: param }
        const dialogRef = this.matDialog.open(ParameterComponent, {
            disableClose: true,
            data: send,
            minWidth: '350px',
            maxWidth: '500px',
            minHeight: '350px',
            panelClass: 'small-modal',
            closeOnNavigation: true,
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {

            }
        });
    }

    openAuto(mode: any) {
        let send = { mode: mode }
        const dialogRef = this.matDialog.open(AutomationsComponent, {
            disableClose: true,
            data: send,
            minWidth: '75vw',
            maxWidth: '80vw',
            minHeight: '550px',
            panelClass: 'regular-modal',
            closeOnNavigation: true,
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {

            }
        });
    }


    ngOnDestroy() { this.sub.unsubscribe(); }


}
