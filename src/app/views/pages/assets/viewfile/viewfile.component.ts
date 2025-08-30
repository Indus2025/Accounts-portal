import { Component, OnInit, Inject, TemplateRef } from '@angular/core';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { DomSanitizer } from '@angular/platform-browser';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { MatSnackBar } from '@angular/material/snack-bar';
import { NgbModal } from '@ng-bootstrap/ng-bootstrap';


@Component({
    selector: 'app-viewfile',
    templateUrl: './viewfile.component.html',
    styleUrls: ['./viewfile.component.scss']
})
export class ViewfileComponent implements OnInit {

    private sub: Subscription = new Subscription();



    id: any = ''
    sanitized: any = '';
    loader: boolean = false
    file_data: any = {}
    downloadnow: boolean = false
    locking: boolean = false
    next_page_reload: any = ''
    privacy = 'public'
    CU: any = {}
    good_to_go: boolean = false
    new_password: any = ''
    pass_strength: any = 0
    input_type: any = 'password'
    open_this: boolean = false
    passloader: boolean = false

    constructor(
        private modalService: NgbModal,
        public sanitizer: DomSanitizer,
        public read: ReadService,
        public mdialog: MatDialog,
        private snackBar: MatSnackBar,
        private selRef: MatDialogRef<ViewfileComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any
    ) {



    }

    ngOnInit(): void {

        this.file_data = this.data.file
        this.CU = this.data.CU
        this.privacy = this.file_data.privacy
        if (this.file_data.password && this.file_data.password != '') {
            this.open_this = false
        } else {
            this.open_this = true
        }
        // if (!this.open_this) {
            this.openFile(this.file_data)
        // }


    }

    openFile(file: any) {
        let url = this.read.getURLs().base_url + '/uploads/assets/' + file.url
        this.sanitizerFun(url);
    }


    sanitizerFun(url: any) {
        this.sanitized = this.sanitizer.bypassSecurityTrustResourceUrl(url);
    }

    lockFile(mode: any) {

        let sendData = { mode: mode, id: this.file_data.id }
        this.read.assetAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                this.locking = false;
                if (res.status == 'success') {
                    this.next_page_reload = 'success'
                    this.selRef.close(this.next_page_reload)
                    this.privacy = 'private'
                }
            }
        });
    }


    checkLock() {
        if (this.privacy) {
            this.snackBar.open('File is Protected', 'OK');
            return false;
        } else {
            return true;
        }
    }

    openBasicModal(content: TemplateRef<any>) {
        this.modalService.open(content, {}).result.then((result) => {
            if (result == 'save') {

                let sendData = { password: this.new_password, mode: 'set_file_password', id: this.file_data.id }
                this.read.assetAPI(sendData).subscribe({
                    complete: () => { this.loader = false; },
                    next: res => {
                        this.loader = false;
                        if (res.status == 'success') {
                            this.open_this = false
                            this.next_page_reload = 'success'
                            this.selRef.close(this.next_page_reload)
                            this.snackBar.open('File password updated', 'OK');
                            
                        }
                    }
                });

            }
        }).catch((res) => { });
    }

    setPassword(password: any) {
        this.new_password = password
        let p_strength = this.read.isStrongPassword(password);
        if (password.length > 5) { this.pass_strength = 50 }
        if (p_strength) {
            this.pass_strength = 100
        }
    }

    removePassword() {
        let sendData = { mode: 'remove_file_password', id: this.file_data.id }
        this.read.assetAPI(sendData).subscribe({
            complete: () => { this.loader = false; },
            next: res => {
                this.loader = false;
                if (res.status == 'success') {
                    this.snackBar.open('File password updated', 'OK');
                    this.next_page_reload = 'success'
                    this.selRef.close(this.next_page_reload)
                }
            }
        });
    }

    unlock(pass: any) {
        if (pass.length > 1) {
            this.passloader = true
            let sendData = { password: pass, mode: 'unlock_file_view', id: this.file_data.id }
            this.read.assetAPI(sendData).subscribe({
                complete: () => { this.passloader = false; },
                next: res => {
                    this.passloader = false;
                    if (res.status == 'success') {
                        if (res.validity == 'GOOD') {
                            this.open_this = true
                            this.snackBar.open('File Unlocked', 'OK');
                            this.openFile(this.file_data)
                        }
                        if (res.validity == 'BAD') {
                            this.open_this = false
                            this.snackBar.open('Wrong password', 'OK');
                        }

                    }
                }
            });

        }
    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
