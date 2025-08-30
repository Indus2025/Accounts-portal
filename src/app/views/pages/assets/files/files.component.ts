import { Component, OnInit, HostListener, ViewChild, EventEmitter, Output, ElementRef } from '@angular/core';
import { Subscription } from 'rxjs';
import { MatSnackBar } from '@angular/material/snack-bar';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from 'src/app/_services/read.service';
import { MatDialog } from '@angular/material/dialog';
import { Location } from '@angular/common';
import { DropzoneConfigInterface, DropzoneDirective } from 'ngx-dropzone-wrapper';
import { ViewfileComponent } from '../viewfile/viewfile.component';


@Component({
    selector: 'app-files',
    templateUrl: './files.component.html',
    styleUrls: ['./files.component.scss']
})
export class FilesComponent implements OnInit {

    private sub: Subscription = new Subscription();
    @Output() changer: EventEmitter<any> = new EventEmitter();
    @ViewChild('fileInput', { static: false }) fileInput: ElementRef;
    @ViewChild('contextmenu', { read: ElementRef, static: false })
    menuPopup!: ElementRef;
    @ViewChild(DropzoneDirective, { static: false }) directiveRef?: DropzoneDirective;
    public config: DropzoneConfigInterface = {
        clickable: true,
        maxFiles: 10,
        params: {
            APIKEY: this.read.APIKEY
        }
    };

    selectedFile: File
    folder: any = ''
    folder_data: any = { name: '' }
    CU: any = {}
    contextmenu: boolean = false;
    contextmenuX: any = '500px';
    contextmenuY: any = '500px';
    contexted: any;

    loader: boolean = false;
    filter: any = {}
    attach_mode: boolean = false
    open_folder: any = {}
    dropsize_done: any = 0
    dropsize: number = 0
    file_list: any = []
    file_list_bkp: any = []
    rename_id: any = {}
    is_open: boolean = false

    constructor(
        public read: ReadService,
        private snackbar: MatSnackBar,
        private router: Router,
        public route: ActivatedRoute,
        private matdialog: MatDialog,
        private location: Location
    ) { }

    ngOnInit(): void {


        this.read.checkPermiss('file_read')
        this.route.queryParams.subscribe(params => {
            this.filter = params;
            this.folder = this.filter.folder
        });
        this.getFileList();
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;

        this.config = {
            clickable: true,
            maxFiles: 12,
            autoReset: null,
            errorReset: null,
            cancelReset: null,
            url: this.read.getURLs().api_url + 'assets/upload.php',
            params: {
                APIKEY: this.read.APIKEY,
                id: this.folder
            }
        };

    }


    ngAfterViewInit() {

    }

    deleteFile(id: any) {
        if (this.CU.userID == this.contexted.created_by) {
            let sendData = { id: id, mode: 'delete_file' }
            this.read.assetAPI(sendData).subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.loader = false
                        this.getFileList()
                    }
                }
            });
        } else {
            this.snackbar.open('You are now allowed to delete file', 'OK');
        }
    }

    goBack() {
        this.location.back();
    }


    newFile() {
        this.attach_mode = true
    }

    getFileList() {
        this.contextmenu = false
        let sendData = this.filter
        this.loader = true
        this.read.fileListAPI(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.loader = false
                    this.file_list = res.list
                    this.file_list_bkp = res.list
                    this.CU = res.CU
                    this.folder_data = res.folder
                }
            }
        });
    }

    searchFiles(value: any) {
        let search = value
        if (search.length >= 1) {
            this.file_list = this.file_list_bkp.filter((location: { name: string; }) => {
                return location.name.toLowerCase().indexOf(search.toLowerCase()) > -1;
            });
        } else { this.file_list = this.file_list_bkp; }
    }



    onUploadError(event: any): void {
    }

    onUploadSuccess(event: any): void {
        this.dropsize_done = this.dropsize_done + 1
        if (event[1]) {
        }
        if (this.dropsize_done == this.dropsize) {
            this.getFileList()
        }
    }

    resetDropzoneUploads(): void {
        if (this.directiveRef) {
            this.directiveRef.reset();
        }
    }
    setSize(event: any) {
        this.dropsize = this.dropsize + event.length
    }


    viewFile(file: any) {
        this.is_open = true
        let sendData = { file: file, CU: this.CU }
        const dialogRef = this.matdialog.open(ViewfileComponent, {
            data: sendData,
            width: '70vw',
            height: '80vw',
            hasBackdrop: true,
            panelClass: 'big-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            this.is_open = false
            if (result == 'success') {
                this.getFileList()
            }
        });
    }



    onFileSelected() {
        this.fileInput.nativeElement.click();
    }

    onRightClick(event: { clientX: any; clientY: any; }, folder: any) {

        this.contextmenu = true;
        this.contexted = folder;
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

    renameFile(folder: any) {
        this.contextmenu = false
        if (this.CU.userID == this.contexted.created_by) {
            this.rename_id = folder
        } else {
            this.snackbar.open('You are now allowed to modify this file', 'OK');
        }
    }

    renameFileSave(name: any) {
        if (name.length > 1) {
            let sendData = { file_name: name, mode: 'rename_file', id: this.rename_id.id }
            this.read.assetAPI(sendData).subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.rename_id = {}
                        this.getFileList()
                    }
                }
            });
        }
    }


    toggleLock(mode: any) {
        this.contextmenu = false
        if (mode == 'make_public' && this.contexted.created_by != this.CU.userID) {
            this.snackbar.open('You cannot unlock this file', 'OK');
        } else {
            let sendData = { mode: mode, id: this.contexted.id }
            this.read.assetAPI(sendData).subscribe({
                complete: () => { },
                next: (res) => {
                    if (res.status == 'success') {
                        this.getFileList()
                    }
                }
            });
        }

    }

    @HostListener('document:keydown', ['$event'])
    onKeyDown(event: KeyboardEvent) {

        if (event.key == 'Escape') {
            this.rename_id = {}
        }


    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
