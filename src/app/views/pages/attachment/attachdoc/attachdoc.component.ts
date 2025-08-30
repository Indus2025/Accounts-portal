import { Component, OnChanges, Input, Output, EventEmitter, ViewChild, ElementRef } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { DropzoneDirective, DropzoneConfigInterface } from 'ngx-dropzone-wrapper';




@Component({
    selector: 'app-attachdoc',
    templateUrl: './attachdoc.component.html',
    styleUrls: ['./attachdoc.component.scss']
})
export class AttachdocComponent implements OnChanges {

    @Input() doc_for: any;
    @Input() id: any;
    @Input() missing_data: any;
    @Input() default_type: any;
    @Output() changer: EventEmitter<any> = new EventEmitter();
    @ViewChild('fileInput', { static: false }) fileInput: ElementRef;

    @ViewChild(DropzoneDirective, { static: false }) directiveRef?: DropzoneDirective;
    public config: DropzoneConfigInterface = {
        clickable: true,
        maxFiles: 10,
        autoReset: null,
        errorReset: null,
        cancelReset: null
    };
    selectedFile: File



    private sub: Subscription = new Subscription();
    loader: boolean = false
    next_page_reload: any = '';

    dropsize_done: any = 0
    dropsize: number = 0
    current_data: any = {}




    constructor(
        public read: ReadService,
        public route: ActivatedRoute
    ) {

        

    }

    ngOnChanges(): void {
        let doc_name = ''
        if (this.default_type) { doc_name = this.read.slugtoTitleB(this.default_type); }
        let json_ob = JSON.stringify({ for: this.doc_for, refID: this.id, id_type: this.default_type, id_number: '', id_issued_date: '', id_expiry_date: '', ref_number: '', doc_name: doc_name })
        this.config = {
            clickable: true,
            maxFiles: 12,
            autoReset: null,

            errorReset: null,
            cancelReset: null,
            url: this.read.getURLs().api_url + 'attach.php',
            params: {
                APIKEY: this.read.APIKEY,
                id_data: json_ob
            }
        };
    }

    onUploadError(event: any): void {

        console.log('onUploadError:', event);
    }

    onUploadSuccess(event: any): void {

        this.dropsize_done = this.dropsize_done + 1
        if (event[1]) {
        }

        if (this.dropsize_done == this.dropsize) {
            this.next_page_reload = 'success'
            this.changer.emit(this.next_page_reload);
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

    onFileSelected(missing_data_item: any) {
        this.fileInput.nativeElement.click();
        this.current_data = missing_data_item
    }

    openFileUpload(event: any) {
        
        this.selectedFile = event.target.files[0];

        const formData = new FormData();
        formData.append('file', this.selectedFile);
        formData.append('APIKEY', this.read.APIKEY);
        formData.append('id_type', this.current_data.type);
        formData.append('for', this.doc_for);
        formData.append('refID', this.id);
        formData.append('title', this.current_data.title);


        this.read.uploadManual(formData).subscribe({
            complete: () => { },
            next: (res) => {

                if (res.status == 'success') {
                    this.next_page_reload = 'success'
                    this.changer.emit(this.next_page_reload);
                }
            }
        });
    }


    ngOnDestroy() {
        this.sub.unsubscribe();
    }

}
