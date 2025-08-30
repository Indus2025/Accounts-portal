import { Injectable } from '@angular/core';
import { HttpClient, HttpHeaders } from '@angular/common/http';
import { BehaviorSubject, Observable, of } from 'rxjs';
import { catchError, map } from 'rxjs/operators';
import { Router } from '@angular/router';


const API_URL = "https://www.indusecosystem.com/accounts/engine/api/";
// const API_URL = "http://127.0.0.1:8080/api/";

// const API_URL = "http://192.168.10.234:8080/api/";


const httpOptions = {
    headers: new HttpHeaders({ 'Content-Type': 'application/json' })
};


@Injectable({
    providedIn: 'root'
})
export class AuthService {


    private currentUserSubject: BehaviorSubject<any>;
    public currentUser: Observable<any>;

    private permissionSubject: BehaviorSubject<any>;
    public currentPermission: Observable<any>;

    private loggedIn = new BehaviorSubject<boolean>(this.tokenAvailable());
    private permissionIn = new BehaviorSubject<boolean>(this.permissionAvailable());

    API_KEY: any;
    validRes: any;





    constructor(
        private http: HttpClient,
        public router: Router
    ) {

        this.currentUserSubject = new BehaviorSubject(localStorage.getItem('token_accounts_9t9'));
        this.currentUser = this.currentUserSubject.asObservable();

        this.permissionSubject = new BehaviorSubject(localStorage.getItem('permission_set'));
        this.currentPermission = this.permissionSubject.asObservable();


    }



    private tokenAvailable(): boolean {
        return !!localStorage.getItem('token_accounts_9t9');
    }

    private permissionAvailable(): boolean {
        return !!localStorage.getItem('permission_set');
    }




    get checkLogIn() {
        return this.loggedIn.asObservable(); // {2}
    }

    get checkPermission() {
        return this.permissionIn.asObservable(); // {2}
    }

    public get currentUserValue(): any {
        return this.currentUserSubject.value;
    }

    public get currentPermissionValue(): any {
        return this.permissionSubject.value;
    }

    isLoggedIn(): boolean {
        const currentUser = this.currentUserValue;
        if (currentUser == false || currentUser == null || currentUser == undefined || currentUser == '') { return false; } else { return true; }
    }



    login(username: any, password: any): Observable<any> {
        return this.http.post<any>(`${API_URL}auth/login.php`, { username: username, password: password })
            .pipe(map(user => {
                if (user && user.token != '' && user.status == 'true') {
                    localStorage.setItem('token_accounts_9t9', user.token);
                    this.currentUserSubject.next(user.token);

                    localStorage.setItem('permission_set', JSON.stringify(user.permission_set));
                    this.permissionSubject.next(JSON.stringify(user.permission_set));



                    this.loggedIn.next(true);
                    return user;
                }

            }));
    }

    autoLogin(user: any) {

        if (user && user.token != '' && user.status == 'YES') {
            localStorage.setItem('token_accounts_9t9', user.token);
            this.currentUserSubject.next(user.token);
            this.loggedIn.next(true);
            console.log(this.isLoggedIn())
            this.router.navigate(['/users/user-account']);
        }

    }

    runValidityCheck() {
        this.serverVaidity().subscribe(res => {
            this.validRes = res;
            if (this.validRes.EE) {
                if (this.validRes.EE == 'BAD') {
                    this.forceKick();
                }
            }
            else {
                this.logout();
            }
        },
            err => {
                console.log(err);
            });
    }


    serverVaidity(): Observable<any> {
        const url = `${API_URL}auth/validity.php`
        return this.http.post<any>(url, { apikey: this.currentUserValue })
            .pipe(catchError(this.handleError('serverVaidity', [])));
    }


    logout() {

        localStorage.removeItem('token_accounts_9t9');
        localStorage.removeItem('permission_set');
        this.currentUserSubject.next(null);
        this.permissionSubject.next(null);
        this.loggedIn.next(false);
        this.router.navigate(['/auth/login']);
    }


    forceKick() {
        this.logout();
        this.router.navigate(['/auth/login']);
    }


    getAppDataAPI(filter: any) {
        let sendData = JSON.stringify(filter);
        const url = `${API_URL}app_data.php`
        return this.http.post<any>(url, { send: sendData, API_KEY: this.currentUserValue })
            .pipe(catchError(this.handleError('getAppDataAPI', [])));
    }





    randomID(length: number) {
        var result = '';
        var characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        var charactersLength = characters.length;
        for (var i = 0; i < length; i++) {
            result += characters.charAt(Math.floor(Math.random() * charactersLength));
        }
        return result;
    }


    forgotEmail(send_: any) {
        let sendData = JSON.stringify(send_);
        return this.http.post<any>(`${API_URL}auth/forgot_password.php`, { send: sendData })
            .pipe(
                catchError(this.handleError('forgotEmail', []))
            );
    }



    private handleError<T>(operation = 'operation', result?: T) {
        return (error: any): Observable<T> => {
            console.error(error);
            return of(result as T);
        };
    }




}
