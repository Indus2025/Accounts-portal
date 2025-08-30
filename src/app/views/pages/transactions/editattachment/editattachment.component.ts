import { Component, OnInit, Inject } from '@angular/core';
import { FormGroup, FormBuilder, Validators } from '@angular/forms';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { DomSanitizer } from '@angular/platform-browser';
import { GeneralService } from '../../../../_services/general.service';


@Component({
    selector: 'app-editattachment',
    templateUrl: './editattachment.component.html',
    styleUrls: ['./editattachment.component.scss']
})
export class EditattachmentComponent implements OnInit {

    private sub: Subscription = new Subscription();
    loader: boolean = false
    next_page_reload: any = ''
    docForm: FormGroup;
    type: any = ''
    for: any = ''
    ref: any = ''
    type_list: any = []
    edit_mode: any = {}
    submitLoader: boolean = false
    doc_type: any = ''
    single_mode: boolean = false
    expiryDate: any = ''
    single_attachment: any = {}
    sanitized: any = '';
    load_iframe: boolean = false;
    screen_array: any = []
    passport_array: any = []
    country_array: any = []
    downloadnow: boolean = false
    CU: any = {}


    constructor(
        public sanitizer: DomSanitizer,
        private formBuilder: FormBuilder,
        public generalService: GeneralService,
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<EditattachmentComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any
    ) { }

    ngOnInit(): void {

        console.log(this.data.attachment)

        this.type = this.data.type
        this.for = this.data.for
        this.ref = this.data.ref
        this.readAny('document_types')

        let expiry_new = {}
        let issued_date_new = {}
        if (this.data.attachment) {
            this.single_attachment = this.data.attachment
            this.single_mode = true
            if (this.data.edit) {
                this.edit_mode = this.single_attachment
                this.expiryDate = this.single_attachment.doc_expiry_date

                if (this.single_attachment.doc_expiry_date) {
                    expiry_new = this.read.convertDate(this.single_attachment.doc_expiry_date, 'YYYY-MM-DD', 'DD/MM/YYYY')
                }
                if (this.single_attachment.doc_issued_date) {
                    issued_date_new = this.read.convertDate(this.single_attachment.doc_issued_date, 'YYYY-MM-DD', 'DD/MM/YYYY')
                }
            }
            if (this.read.checkFile(this.single_attachment.file_format) == 'doc' || this.single_attachment.file_format == 'xlsx' || this.single_attachment.file_format == 'msg' || this.single_attachment.file_format == 'pdf') {
                this.load_iframe = true
                this.openFile(this.single_attachment)
            }
        }

        this.screen_array = this.generalService.getScreeningArray();
        this.passport_array = this.generalService.getPassportTypeArray();
        this.country_array = this.generalService.getCountryListJSON();

        this.docForm = this.formBuilder.group({
            title: [this.edit_mode.doc_name, [Validators.minLength(3), Validators.maxLength(30)]],
            doc_number: [this.edit_mode.doc_number, [Validators.minLength(3), Validators.maxLength(30)]],
            doc_type: [this.edit_mode.doc_type, [Validators.minLength(3), Validators.maxLength(30)]],
            expiry: [expiry_new],
            comment: [this.edit_mode.comment],
            doc_issued_country: [this.edit_mode.doc_issued_country],
            screening: [this.edit_mode.screening],
            issued_authority: [this.edit_mode.doc_issued_authority],
            passport_type: [this.edit_mode.passport_type],
            doc_issued_date: [issued_date_new],
            issued_place: [this.edit_mode.issued_place]

        });



    }

    readAny(mode: any) {
        let sendData = {}
        if (mode == 'document_types') {
            sendData = { mode: 'document_types', for: this.for, refID: this.ref, type: this.type };
        }
        this.read.generalReadAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success' && mode == 'document_types') {
                    this.type_list = res.data
                    this.CU = res.CU
                }
            }
        });
    }

    setType(value: any) {
        if (this.edit_mode) {
            this.doc_type = value
            this.UF?.['title'].patchValue(value.title)
        }
    }

    cancel() {
        this.edit_mode = {}
    }

    setEdit(event: any) {

        if (this.CU.type == 'AC' || this.CU.type == 'AD' || (this.for == 'internal_user' && this.CU.type == 'HR')) {

            this.edit_mode = event
            let expiry_new = ''
            this.expiryDate = event.doc_expiry_date
            if (event.doc_expiry_date) {
                expiry_new = this.read.convertDate(this.expiryDate, 'YYYY-MM-DD', 'DD/MM/YYYY')
            }
            let issued_new = ''
            if (event.doc_issued_date) {
                issued_new = this.read.convertDate(event.doc_issued_date, 'YYYY-MM-DD', 'DD/MM/YYYY')
            }

            this.UF?.['title'].patchValue(event.doc_name)
            this.UF?.['doc_number'].patchValue(event.doc_number)
            this.UF?.['doc_type'].patchValue(event.doc_type)
            this.UF?.['expiry'].patchValue(expiry_new)
            this.UF?.['comment'].patchValue(event.comment)
            this.UF?.['doc_issued_country'].patchValue(event.doc_issued_country)
            this.UF?.['passport_type'].patchValue(event.passport_type)
            this.UF?.['screening'].patchValue(event.screening)
            this.UF?.['issued_authority'].patchValue(event.issued_authority)
            this.UF?.['issued_place'].patchValue(event.issued_place)
            this.UF?.['doc_issued_date'].patchValue(issued_new)
        }

        else {
            this.read.alertMe('Access Denied', 'You dont have permission to modify documents, Please contact accounts department', 'error')
        }

    }

    get UF() { return this.docForm.controls; }
    docSubmit() {
        if (this.CU.type == 'AC' || this.CU.type == 'AD' || (this.for == 'internal_user' && this.CU.type == 'HR')) {
            this.submitLoader = true;
            let expiry_new = '';
            if (this.UF?.['expiry'].value) {
                expiry_new = this.read.convertDate(this.UF?.['expiry'].value, 'DD/MM/YYYY', 'YYYY-MM-DD')
            }
            let issued_date_new = '';
            if (this.UF?.['doc_issued_date'].value) {
                issued_date_new = this.read.convertDate(this.UF?.['doc_issued_date'].value, 'DD/MM/YYYY', 'YYYY-MM-DD')
            }
            let sendData = {
                refID: this.single_attachment.refID,
                attachID: this.edit_mode.id, mode: 'edit-doc-data', screening: this.UF?.['screening'].value, doc_issued_country: this.UF?.['doc_issued_country'].value, issued_authority: this.UF?.['issued_authority'].value, issued_place: this.UF?.['issued_place'].value,
                passport_type: this.UF?.['passport_type'].value, doc_type: this.UF?.['doc_type'].value, doc_number: this.UF?.['doc_number'].value, title: this.UF?.['title'].value, expiry: expiry_new, comment: this.UF?.['comment'].value, doc_issued_date: issued_date_new
            }
            this.read.updateAnyAPI(sendData).subscribe({
                complete: () => { },
                next: (res) => {
                    this.submitLoader = false;
                    if (res.status == 'success') {
                        this.next_page_reload = 'success'
                        this.selRef.close(this.next_page_reload)
                    } else {
                        this.read.alertMe('Error', 'Something went wrong, please reload and try again ', 'error')
                    }
                }
            });
        } else {
            this.read.alertMe('Access Denied', 'You dont have permission to modify documents, Please contact accounts department', 'error')
        }
    }

    openFile(file: any) {
        let url = this.read.getURLs().base_url + 'uploads/' + file.file_1
        this.sanitizerFun(url);
    }

    sanitizerFun(url: any) {
        this.sanitized = this.sanitizer.bypassSecurityTrustResourceUrl(url);
    }

    closeClean() {
        this.selRef.close(this.next_page_reload)
    }

    deleteDoc() {
        if (this.CU.type == 'AC' || this.CU.type == 'AD' || (this.for == 'internal_user' && this.CU.type == 'HR')) {
            let sendData = { mode: 'delete_document', id: this.ref, dealID: this.single_attachment.refID, }
            this.read.updateAnyAPI(sendData).subscribe({
                complete: () => { },
                next: (res) => {
                    this.submitLoader = false;
                    if (res.status == 'success') {
                        this.next_page_reload = 'success'
                        this.selRef.close(this.next_page_reload)
                    } else {
                        this.read.alertMe('Error', 'Something went wrong, please reload and try again ', 'error')
                    }
                }
            });
        } else {
            this.read.alertMe('Access Denied', 'You dont have permission to modify financial details, Please contact accounts department', 'error')
        }
    }

    ngOnDestroy() {
        this.sub.unsubscribe();
    }


}
