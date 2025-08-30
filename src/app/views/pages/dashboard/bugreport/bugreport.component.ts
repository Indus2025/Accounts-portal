import { Component, OnInit, Inject, ViewChild, ElementRef } from '@angular/core';
import { FormControl, FormGroup, FormBuilder, Validators } from '@angular/forms';
import { Observable, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';




@Component({
    selector: 'app-bugreport',
    templateUrl: './bugreport.component.html',
    styleUrls: ['./bugreport.component.scss']
})
export class BugreportComponent implements OnInit {

    private sub: Subscription = new Subscription();
    @ViewChild('fileInput2', { static: false }) fileInput2: ElementRef;
    type_list: any = [{ slug: 'internet issues', name: 'Internet Issues' }, { slug: 'pc_issues', name: 'Pc Issues' },{ slug: 'software/app_crashes', name: 'Software/App Crashes' },{ slug: 'login_or_access_problems', name: 'Login or Access Problems' },{ slug: 'email_issues', name: 'Email Issues' },{ slug: 'backup_issues_data_loss', name: 'Backup Issues & Data Loss' },{ slug: 'backup_issues_data_loss', name: 'Backup Issues & Data Loss' },{ slug: 'printer_connection_issues', name: 'Printer connection / Issues' },{ slug: 'CRM_issues_or_Server_downtime', name: 'CRM Issues / Server Downtime' },{ slug: 'device_setup_or_configuration_problems', name: 'Device Setup or Configuration Problems' },{ slug: 'personal_device_setup_or_fix_issues', name: 'Personal Device Setup/ Fix issues' },{ slug: 'campaign_requests', name: 'Campaign Requests' },{ slug: 'video_or_photoshoot_requests', name: 'Video/Photoshoot Requests' },{ slug: 'brochure_or_digital_card_request', name: 'Brochure /Digital Card request' }]
    versionForm: FormGroup;
    upLoader: boolean = false
    submitLoader: boolean = false;
    selectedFile: File;
    priority: any = 'medium'

    constructor(
        private formBuilder: FormBuilder,
        private router: Router,
        private route: ActivatedRoute,
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<BugreportComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any
    ) {



    }

    ngOnInit(): void {

        this.versionForm = this.formBuilder.group({
            module: ['', [Validators.required, Validators.minLength(3)]],
            title: ['', [Validators.required, Validators.minLength(3)]],
            comment: ['', [Validators.required, Validators.minLength(3)]],
            type: ['', [Validators.required, Validators.minLength(3)]]
        });


    }


    get UF() { return this.versionForm.controls; }

    addSubmit() {

        
        if (this.versionForm.invalid) { return; }
        this.submitLoader = true;


        const formData = new FormData();
        formData.append('file', this.selectedFile);
        formData.append('APIKEY', this.read.APIKEY);
        formData.append('id_type', 'bug');
        formData.append('for', 'bug-report');
        formData.append('title', this.UF?.['title'].value);
        formData.append('module', this.UF?.['module'].value);
        formData.append('type', this.UF?.['type'].value);
        formData.append('comment', this.UF?.['comment'].value);
        formData.append('priority', this.priority);
        
        this.read.addBug(formData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                this.closeNicely('success')
                }
            }
        });


    }


    setPr(pr: any) {
        this.priority = pr
    }

    onFileSelected2() {
        this.fileInput2.nativeElement.click();
    }


    openFileUpload(event: any) {
        this.selectedFile = event.target.files[0];
        
    }


    closeNicely(status:any) {
        this.selRef.close(status)
    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
