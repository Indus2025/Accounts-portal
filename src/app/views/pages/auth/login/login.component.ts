import { Component, OnInit, Inject } from '@angular/core';
import { Router, ActivatedRoute } from '@angular/router';
import { FormBuilder, FormGroup, Validators } from '@angular/forms';
import { first } from 'rxjs/operators';
import { Subscription } from 'rxjs';
import { AuthService } from '../../../../_services/auth.service';
import { MatSnackBar } from '@angular/material/snack-bar';
import { ReadService } from '../../../../_services/read.service';


@Component({
    selector: 'app-login',
    templateUrl: './login.component.html',
    styleUrls: ['./login.component.scss']
})
export class LoginComponent implements OnInit {

    returnUrl: any;
    loginForm: FormGroup;
    loading = false;
    submitted = false;
    user_dp: string = 'null';
    user_data: string = 'null';
    toggleVisibConf: boolean = false
    toggleVisib: boolean = false
    error_login: boolean = false
    private sub: Subscription = new Subscription();
    loggedIn: boolean = false
    password_strong: boolean = false
    forgot_step: any = 1
    forgot_user_data: any = {}
    forgot_userID: any = null
    otp: any = null
    forgot_password: boolean = false



    constructor(

        private authentic: AuthService,
        private formBuilder: FormBuilder,
        private router: Router,
        private snackbar: MatSnackBar,
        public read: ReadService
    ) { }

    ngOnInit(): void {
        this.authentic.checkLogIn.subscribe(res => {
            this.loggedIn = res;
        });

        if (this.loggedIn) {
            this.router.navigate(['/task/task/list']);
        }


        this.loginForm = this.formBuilder.group({
            username: ['', Validators.required],
            password: ['', Validators.required]
        });





    }



    get f() { return this.loginForm.controls; }

    onLoggedin() {
        if (this.loginForm?.invalid) { return }
        this.loading = true;
        this.authentic.login(this.f?.['username'].value, this.f?.['password'].value).pipe(first()).subscribe({
            next: (res) => {
                this.loading = false;
                if (res && res.status == 'true') {
                    this.router.navigate(['/task/task/list/'], { queryParams: { type: 'mytask' } });

                } else {
                    this.error_login = true
                }
            }
        });

    }



    resetEmailfn(email: any) {
        let emailVal = this.validateEmailself(email)
        if (emailVal) {
            this.loading = true
            this.error_login = false
            this.authentic.forgotEmail({ mode: 'check_user_email_forgot', email: email }).subscribe({
                complete: () => { },
                next: (res) => {
                    this.loading = false
                    if (res.status == 'success') {
                        let exist = res.exist
                        if (exist == 'exist') {
                            if (res.enc) {
                                this.error_login = false
                                let raw_otp = res.enc
                                this.forgot_user_data = res.user_data
                                this.forgot_userID = this.forgot_user_data.userID
                                this.otp = raw_otp / 366;
                            }
                            this.forgot_step = 2
                        } else {
                            this.error_login = true
                            this.snackbar.open('Email address is not registered', 'OK');
                        }
                    }
                }
            });
        } else {
            this.error_login = true
        }
    }

    checkOTP(otp_user: any) {
        if (otp_user == this.otp) {
            this.forgot_step = 3
        } else {
            this.error_login = true
        }
    }

    submitPassword(password: any) {
        if (this.read.isStrongPassword(password)) {

            this.authentic.forgotEmail({ mode: 'reset_password', password: password, userID: this.forgot_userID }).subscribe({
                complete: () => { },
                next: (res) => {
                    if (res.status == 'success') {
                        this.snackbar.open('Password updated succesfully', 'OK');
                        this.forgot_password = false
                        this.error_login = false
                        this.forgot_step = 1
                    }
                }
            });
        }
    }

    validateEmailself(email: string): boolean {
        const emailPattern = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
        return emailPattern.test(email);
    }


    cancelForget() {
        this.forgot_password = false
        this.error_login = false
        this.forgot_step = 1
    }


    checkPassword(pass: any) {
        this.password_strong = this.read.isStrongPassword(pass)
    }


    ngOnDestroy() {
        // unsubscribe to ensure no memory leaks
        this.sub.unsubscribe();
    }

}
