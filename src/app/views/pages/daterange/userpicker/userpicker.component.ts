import { Component, Input, OnChanges, Output, EventEmitter } from '@angular/core';
import { Observable, Subject, catchError, concat, debounceTime, distinctUntilChanged, filter, of, switchMap, tap } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { Subscription } from 'rxjs';
import { AddexternaluserComponent } from '../../customers/addexternaluser/addexternaluser.component';
import { NewcustomerComponent } from '../../customers/newcustomer/newcustomer.component';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';

@Component({
    selector: 'app-userpicker',
    templateUrl: './userpicker.component.html',
    styleUrls: ['./userpicker.component.scss']
})
export class UserpickerComponent implements OnChanges {

    private sub: Subscription = new Subscription();

    @Input() is_multiple: any;
    @Input() add_option: any;
    @Input() input_class: any;
    @Input() user_type: any;
    @Input() placeholder: any;
    @Input() selected_user: any;
    @Output() userOutput: EventEmitter<any> = new EventEmitter();


    user_list$: Observable<any>;
    minLengthTerm: any = 1
    fpInput$ = new Subject<string>();
    userLoading: boolean = false


    constructor(
        private matDialog: MatDialog,
        public read: ReadService,
        private router: Router
    ) {


    }

    ngOnChanges(): void {
        if (this.user_type) {
            this.loadData(this.user_type)
        }
    }

    setSelectedUser(user: any) {
        this.userOutput.emit(user);
    }

    trackByFn(item: any) {
        return item.id;
    }

    loadData(type: any) {
        this.user_list$ = concat(
            of([]),
            this.fpInput$.pipe(
                filter(res => {
                    return res !== null && res.length >= this.minLengthTerm
                }),
                distinctUntilChanged(),
                debounceTime(600),
                tap(() => this.userLoading = true),
                switchMap(term => {
                    return this.read.searchAny(term, type).pipe(
                        catchError(() => of([])),
                        tap(() => this.userLoading = false)
                    )
                })
            )
        );
    }


    openNewUser() {
        if (this.user_type == 'customer') {
            this.addCustomer('add')
        }
        else if (this.user_type == 'agent') {
            this.addExtUser('add', 'agent')
        }
        else if (this.user_type == 'referral') {
            this.addExtUser('add', 'referral')
        }


    }

    addCustomer(mode: any) {
        const dialogRef = this.matDialog.open(NewcustomerComponent, {
            width: '60vw',
            disableClose: true,
            data: { mode: mode, parent_where: 'userpicker' },
            closeOnNavigation: true,
            panelClass: 'regular-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result) {

                let user = { name: result.name, id: result.id }
                this.setSelectedUser(user)
            }
        });
    }

    addExtUser(mode: any, user_type: any) {
        const dialogRef = this.matDialog.open(AddexternaluserComponent, {
            width: '60vw',
            disableClose: true,
            data: { mode: mode, user_type: user_type },
            closeOnNavigation: true,
            panelClass: 'regular-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result) {
            }
        });
    }


    ngOnDestroy() {
        this.sub.unsubscribe();
    }



}
