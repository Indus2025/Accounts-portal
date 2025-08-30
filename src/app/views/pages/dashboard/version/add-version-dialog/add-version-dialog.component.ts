import { Component, Inject } from '@angular/core';
import { MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';

@Component({
    selector: 'app-add-version-dialog',
    templateUrl: './add-version-dialog.component.html',
    styleUrls: ['./add-version-dialog.component.scss']
})
export class AddVersionDialogComponent {
    appName: string = '';
    version: string = '';
    notes: string = '';

    constructor(
        public dialogRef: MatDialogRef<AddVersionDialogComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any
    ) {}

    onSubmit() {
        if (this.appName.trim() && this.version.trim() && this.notes.trim()) {
            this.dialogRef.close({
                app_name: this.appName.trim(),
                version: this.version.trim(),
                notes: this.notes.trim()
            });
        }
    }

    onCancel() {
        this.dialogRef.close();
    }
}
