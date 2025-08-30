import { Component, OnInit, HostListener, ViewChild, ElementRef } from '@angular/core';
import { Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from 'src/app/_services/read.service';
import { FormGroup, FormBuilder, Validators } from '@angular/forms';
import { MatSnackBar } from '@angular/material/snack-bar';

@Component({
    selector: 'app-folders',
    templateUrl: './folders.component.html',
    styleUrls: ['./folders.component.scss']
})
export class FoldersComponent implements OnInit {

    @ViewChild('contextmenu', { read: ElementRef, static: false })
    menuPopup!: ElementRef;
    @ViewChild('newfolder', { read: ElementRef, static: false })
    newfolder!: ElementRef;
    @ViewChild('newfolderbtn', { read: ElementRef, static: false })
    newfolderbtn!: ElementRef;


    search_key: any = ''
    loader: boolean = false;
    filter: any = {}
    folder_list: any = []
    new_folder_mode: boolean = false
    folderForm: FormGroup;
    rename_mode: boolean = false
    rename_id: any = ''
    folder_list_bkp: any = []
    contextmenu: boolean = false;
    contextmenuX: any = '500px';
    contextmenuY: any = '500px';
    contexted: any;
    CU: any = {}

    private sub: Subscription = new Subscription();



    constructor(
        public read: ReadService,
        private router: Router,
        public route: ActivatedRoute,
        private snackbar: MatSnackBar,
        private formBuilder: FormBuilder,
    ) { }


    ngAfterViewInit() {



    }

    ngOnInit(): void {


        this.read.checkPermiss('file_read')
        this.getFolderList();
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;


        this.folderForm = this.formBuilder.group({
            folder_name: ['', [Validators.required]]
        });


    }


    openFolder(folder: any) {
        let id = folder.id
        this.router.navigate(['/assets/locker/files'], { queryParams: { folder: id }, skipLocationChange: false });
    }

    deleteFolder(id: any) {
        this.contextmenu = false
        if (this.CU.userID == this.contexted.created_by) {
            let sendData = { id: id, mode: 'delete_folder' }
            this.read.assetAPI(sendData).subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.new_folder_mode = false
                        this.loader = false
                        this.getFolderList()
                    }
                }
            });
        } else {
            this.snackbar.open('You are now allowed to delete this folder');
        }
    }

    get fForm() {
        return this.folderForm.controls;
    }

    newFolder() {
        this.new_folder_mode = true

    }

    saveFolder() {
        let folder_name = this.fForm?.['folder_name'].value
        let sendData = { folder_name: folder_name, mode: 'add_folder' }
        this.read.assetAPI(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.new_folder_mode = false
                    this.loader = false
                    this.getFolderList()
                }
            }
        });
    }

    getFolderList(mode?: any) {
        if (mode != 'silent') {
            this.loader = true
        }
        let sendData = { filter: this.filter }
        this.read.folderListAPI(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.folder_list = res.list
                    this.folder_list_bkp = res.list
                    this.CU = res.CU
                    this.loader = false
                }
            }
        });
    }

    searchFolder(value: any) {
        let search = value
        if (search.length >= 1) {
            this.folder_list = this.folder_list_bkp.filter((location: { name: string; }) => {
                return location.name.toLowerCase().indexOf(search.toLowerCase()) > -1;
            });
        } else { this.folder_list = this.folder_list_bkp; }

    }

    renameFolder(folder: any) {
        this.rename_mode = true
        this.rename_id = folder
        this.contextmenu = false
    }

    renameFolderSave(name: any) {
        if (name.length > 1) {
            let sendData = { folder_name: name, mode: 'rename_folder', id: this.rename_id.id }
            this.read.assetAPI(sendData).subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.rename_mode = false
                        this.rename_id = {}
                        this.getFolderList()
                    }
                }
            });
        }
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

        if (this.newfolder) {
            const clickedInsideNew = this.newfolder.nativeElement.contains(target);
            const clickedInsideNewBtn = this.newfolderbtn.nativeElement.contains(target);
            if (!clickedInsideNew && !clickedInsideNewBtn) {
                this.new_folder_mode = false;
            }
        }
    }

    @HostListener('document:keydown', ['$event'])
    onKeyDown(event: KeyboardEvent) {

        if (event.key == 'Escape') {
            this.rename_id = {}
            this.new_folder_mode = false
        }


    }



    ngOnDestroy() { this.sub.unsubscribe(); }


}
