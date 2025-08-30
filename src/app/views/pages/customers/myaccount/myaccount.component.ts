import { Component, OnInit, TemplateRef, HostListener, ElementRef, ViewChild } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { AuthService } from '../../../../_services/auth.service';
import { Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { SetdpComponent } from '../setdp/setdp.component';
import { NewbankComponent } from '../newbank/newbank.component';
import { NgbModal } from '@ng-bootstrap/ng-bootstrap';
import { AddinternaluserComponent } from '../addinternaluser/addinternaluser.component';


@Component({
    selector: 'app-myaccount',
    templateUrl: './myaccount.component.html',
    styleUrls: ['./myaccount.component.scss']
})
export class MyaccountComponent implements OnInit {

    @ViewChild('contextmenu', { read: ElementRef, static: false })
    menuPopup!: ElementRef;

    loader: boolean = true;
    private sub: Subscription = new Subscription();
    user_account_data: any = {}
    banks: any = []
    access_log: any = []
    basicModalCloseResult: string;
    if_verified: boolean = false
    toggleVisib: boolean = false
    new_password: any = ''
    good_to_go: boolean = false
    attendance: any = []
    last_punch: any = {}
    current_tab: any = 'attendance'
    contextmenu: boolean = false;
    contextmenuX: any = '500px';
    contextmenuY: any = '500px';
    contexted: any;
    gender: null
    // new
    leave_array: any = []


    constructor(
        private modalService: NgbModal,
        public read: ReadService,
        public auth: AuthService,
        private router: Router,
        public route: ActivatedRoute,
        private matDialog: MatDialog

    ) { }

    ngOnInit(): void {


    }


    ngAfterViewInit() {
        this.loadData();

    }


    loadData(mode?: any) {        
        this.read.loadUserAccount().subscribe({
            next: (res) => {
                this.loader = false
                if (res.status == 'success') {
                    this.user_account_data = res.user_data
                    this.gender = this.user_account_data.gender
                    this.leave_array = res.leave_array
                    this.banks = res.bank
                    this.access_log = res.access_log
                    if (this.user_account_data.biometric_id) {
                        this.attendance=res.attendance
                    }
                }
            }
        });
    }


    setDp() {
        let sendData: any = { id: this.user_account_data.id, type: 'internal_user' }
        const dialogRef = this.matDialog.open(SetdpComponent, {
            disableClose: true,
            data: sendData,
            minWidth: '50vh',
            maxWidth: '650px',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events.subscribe(() => {
            dialogRef.close();
        });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.loadData('silent');
            }
        });



    }



    changeTab(tab: any) {
        this.current_tab = tab
    }



    newBank(mode: any, id: any, current_data: any) {

        let sendData: any = { mode: mode, userID: this.user_account_data.id, user_type: 'internal_user', current_data: current_data }
        if (mode == 'edit') { sendData = { mode: mode, id: id, userID: this.user_account_data.id, user_type: 'internal_user', current_data: current_data } }
        const dialogRef = this.matDialog.open(NewbankComponent, {
            disableClose: true,
            data: sendData,
            maxWidth: '500px',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.loadData('silent')
            }
        });

    }

    updateAny(data: any) {
        let sendData = data
        this.read.updateAnyAPI(sendData).subscribe({
            complete: () => { this.loader = false; },
            next: res => {
                this.loader = false;
                if (res.status == 'success') {
                    this.read.alertMe('Done', 'Agent data updated succesfully!', 'success')
                } else {
                    this.read.alertMe('Error', 'Something went wrong , filed to update!', 'error')
                }
            }
        });
    }

    checkCurrentPassword(password: any) {

        if (password.length > 5) {
            let sendData = { password: password, mode: 'validate_password' }
            this.read.generalReadAPI(sendData).subscribe({
                complete: () => { this.loader = false; },
                next: res => {
                    this.loader = false;
                    if (res.status == 'success') {
                        if (res.validity == 'YES') {
                            this.if_verified = true
                        } else if (res.validity == 'NO') {
                            this.if_verified = false
                            this.read.alertMe('Error', 'You have entered a wrong password, Please check and try again', 'error')
                        }
                    }
                }
            });
        } else {

        }
    }




    openBasicModal(content: TemplateRef<any>) {
        this.modalService.open(content, {}).result.then((result) => {
            if (result == 'save' && this.good_to_go) {

                let sendData = { password: this.new_password, mode: 'update_password' }
                this.read.updateAnyAPI(sendData).subscribe({
                    complete: () => { this.loader = false; },
                    next: res => {
                        this.loader = false;
                        if (res.status == 'success') {
                            this.read.alertMe('Password Updated', 'Your password is updated successfully, You will be logged out now', 'success')
                            this.auth.logout()
                        }
                    }
                });

            }
        }).catch((res) => { });
    }

    setNewPass(event: any) {
        let pass = event.target.value
        if (pass.length > 5) {
            this.new_password = pass
        }
    }

    setConfirmPass(event: any) {
        let pass = event.target.value
        if (pass == this.new_password) {
            this.good_to_go = true
        } else {
            this.good_to_go = false
        }
    }


    editUser() {
        let sendData = { id: this.user_account_data.id, from: 'list' }
        const dialogRef = this.matDialog.open(AddinternaluserComponent, {
            disableClose: true,
            data: sendData,
            minWidth: '75vw',
            minHeight: '75vh',
            closeOnNavigation: true,
            panelClass: 'regular-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.loadData();
            }
        });
    }



    checkOutcoming(outcome: any) {
        if (outcome == 'success') {
            this.loadData('slient')
        }
    }


    onRightClick(event: { clientX: any; clientY: any; }) {
        let lead_data = { id: 55 }
        this.contextmenu = true;
        this.contexted = lead_data;
        this.contextmenuX = event.clientX + 'px';
        this.contextmenuY = event.clientY + 'px';


        let width = window.innerWidth;
        let height = window.innerHeight;

        if (event.clientX >= width - 250) {
            this.contextmenuX = event.clientX - 250 + 'px'

        }
        if (event.clientY >= height - 320) {
            this.contextmenuY = event.clientY - 320 + 'px'
        }
        return false;
    }

    @HostListener('document:click', ['$event.target'])
    public onClick(target: any) {
        if (this.contextmenu) {
            const clickedInside = this.menuPopup.nativeElement.contains(target);
            if (!clickedInside) {
                this.contextmenu = false;
            }
        }
    }



    ngOnDestroy() {
        this.sub.unsubscribe();
    }






}
