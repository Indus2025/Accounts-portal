import { Component, OnInit, Inject, ViewChild } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialogRef, MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { CropperComponent } from 'angular-cropperjs';


@Component({
    selector: 'app-setdp',
    templateUrl: './setdp.component.html',
    styleUrls: ['./setdp.component.scss']
})
export class SetdpComponent implements OnInit {


    @ViewChild('angularCropper') public angularCropper: CropperComponent;
    imageUrl: string = 'assets/placeholder.jpg';
    resultImage: any;

    // Plugin configuration
    config = {
        aspectRatio: 4 / 4,
        zoomable: true,
        scalable: true        
    };


    private sub: Subscription = new Subscription();
    id: any = ''
    type: any = ''
    reloader: any = ''
    loader: boolean = false

    constructor(
        @Inject(MAT_DIALOG_DATA) public data: any,
        private dialogRef: MatDialogRef<SetdpComponent>,
        public readService: ReadService,
        private matDialog: MatDialog,
        private router: Router
    ) { }

    ngOnInit(): void {

        this.id = this.data.id;
        this.type = this.data.type


    }



    handleFileInput(event: any) {
        if (event.target.files.length) {
            var fileTypes = ['jpg', 'jpeg', 'png'];  //acceptable file types
            var extension = event.target.files[0].name.split('.').pop().toLowerCase(),  //file extension from input file
                isSuccess = fileTypes.indexOf(extension) > -1;  //is extension in acceptable types
            if (isSuccess) { //yes
                // start file reader
                const reader = new FileReader();
                const angularCropper = this.angularCropper;
                reader.onload = (event) => {
                    if (event.target?.result) {
                        angularCropper.imageUrl = event.target.result;
                    }
                };
                reader.readAsDataURL(event.target.files[0]);
            } else { //no
                alert('Selected file is not an image. Please select an image file.')
            }
        }
    }

    cropImage() {
        this.resultImage = this.angularCropper.cropper.getCroppedCanvas().toDataURL();
        // let dwn: HTMLElement = document.querySelector('.download') as HTMLElement;
        // dwn.setAttribute('href', this.resultImage);
        this.updateServer()
    }



    manualDismiss() {
        this.dialogRef.close(this.reloader)
    }

    updateServer() {
        let sendData = { id: this.id, type: this.type, image: this.resultImage }
        this.readService.uploadDP(sendData).subscribe({
            complete: () => { this.loader = false; },
            next: res => {
                this.loader = false;
                if (res.status == 'success') {
                    this.dialogRef.close('success')
                    this.readService.alertMe('Done', 'Agent data updated succesfully!', 'success')
                    this.reloader = 'success'
                } else {
                    this.readService.alertMe('Error', 'Filed to connect server , filed to update!', 'error')
                }
            }
        });
    }

    ngOnDestroy() {
        this.sub.unsubscribe();
    }




}
