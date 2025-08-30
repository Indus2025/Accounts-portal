import { Component, OnInit } from '@angular/core';
import { Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { MatDialog } from '@angular/material/dialog';
import { BugreportComponent } from '../bugreport/bugreport.component';
import { GeneralService } from 'src/app/_services/general.service';
import { AddVersionDialogComponent } from './add-version-dialog/add-version-dialog.component';
import { SwalComponent } from '@sweetalert2/ngx-sweetalert2';

interface Version {
    id?: number;
    app_name: string;
    version: string;
    notes: string;
    updated_date: string;
    created_date: string;
}

@Component({
    selector: 'app-version',
    templateUrl: './version.component.html',
    styleUrls: ['./version.component.scss']
})
export class VersionComponent implements OnInit {

    loader: boolean = false;
    current_tab: any = 'version'
    bug_list: any = []
    searchval: any = ''
    filter: any = {}
    versions: Version[] = [];
    private sub: Subscription = new Subscription();

    constructor(
        private router: Router,
        private route: ActivatedRoute,
        public read: ReadService,
        public generalService: GeneralService,
        public mdialog: MatDialog
    ) {

    }

    ngOnInit(): void {
        this.route.queryParams.subscribe(params => {
            this.filter = params;
            if (this.filter.search) {
                this.searchval = this.filter.search
            }
        });
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;
        this.getVersionData();
        this.loadVersions();
    }

    loadVersions() {
        this.read.getVersions().subscribe({
            next: (res: any) => {
                if (res.status == 'success') {
                    this.versions = res.data;
                } else {
                    this.versions = [];
                }
            },
            error: (err: any) => {
                this.versions = [];
            }
        });
    }

    openAddVersionDialog() {
        const dialogRef = this.mdialog.open(AddVersionDialogComponent, {
            width: '500px',
            disableClose: true,
            data: {}
        });

        dialogRef.afterClosed().subscribe(result => {
            if (result && result.app_name && result.notes) {
                this.addVersion(result);
            }
        });
    }

    addVersion(versionData: any) {
        const newVersion: Version = {
            app_name: versionData.app_name,
            version: versionData.version,
            notes: versionData.notes,
            updated_date: new Date().toISOString().split('T')[0],
            created_date: new Date().toISOString().split('T')[0]
        };

        // Call the actual API
        this.read.addVersion(newVersion).subscribe({
            next: (res: any) => {
                if (res && res.status === 'success') {
                    // Reload versions from API to get the new ID
                    this.loadVersions();

                    // Show success message
                    import('sweetalert2').then((Swal) => {
                        Swal.default.fire({
                            title: 'Success!',
                            text: 'Version added successfully!',
                            icon: 'success',
                            confirmButtonColor: '#28a745'
                        });
                    });
                }
            },
            error: (err: any) => {
                import('sweetalert2').then((Swal) => {
                    Swal.default.fire({
                        title: 'Error!',
                        text: 'Failed to add version. Please try again.',
                        icon: 'error',
                        confirmButtonColor: '#dc3545'
                    });
                });
            }
        });
    }

    deleteVersion(version: Version) {
        import('sweetalert2').then((Swal) => {
            Swal.default.fire({
                title: 'Confirm Delete',
                text: `Are you sure you want to delete version ${version.version} of ${version.app_name}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.read.deleteVersion(version.id!).subscribe({
                        next: (res: any) => {
                            if (res && res.status === 'success') {
                                this.loadVersions();

                                Swal.default.fire(
                                    'Deleted!',
                                    'Version has been deleted successfully.',
                                    'success'
                                );
                            }
                        },
                        error: (err: any) => {
                            // Show error message
                            Swal.default.fire(
                                'Error!',
                                'Failed to delete version. Please try again.',
                                'error'
                            );
                        }
                    });
                }
            });
        });
    }

    opnReport() {
        let sendData = {}
        const dialogRef = this.mdialog.open(BugreportComponent, {
            disableClose: true,
            hasBackdrop: true,
            data: sendData,
            width: '700px',
            closeOnNavigation: true,
            panelClass: 'regular-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {

            if (result == 'success') {
                this.getVersionData()
            }
        });
    }

    getVersionData() {
        let fields = { mode: 'get_version_data', filter: this.filter }
        this.read.getVersionData(fields)
            .subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.bug_list = res.data;
                    }
                }
            });
    }

    searchRequest(e: any) {
        let search = e.target.value
        if (search.length > 2) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: search }, queryParamsHandling: 'merge', skipLocationChange: false });
        } else {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    navigateTo(type: any, value: any) {
        if (type == 'search') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    changeTab(tab: any) {
        this.current_tab = tab
    }

    ngOnDestroy() { this.sub.unsubscribe(); }
}
