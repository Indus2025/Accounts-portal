import { MenuItem } from './menu.model';

export const MENU: MenuItem[] = [


    {
        label: 'Accounts',
        isTitle: true
    },
    {
        label: ' Transaction',
        icon: 'archive',
        subItems:
            [
                {
                    label: 'All Transactions',
                    link: '/transactions/list',
                    param: { cancelled: 'NO' }
                },
                {
                    label: 'Cancelled',
                    link: '/transactions/list',
                    param: { canc: '1' }
                },
                {
                    label: 'Add New Deal',
                    link: '/transactions/add'
                }
            ]

    },
    {
        label: ' Customers',
        icon: 'server',
        link: '/users/customers/list',
        subItems: [
            {
                label: 'All Customers',
                link: '/users/customers/list'
            },
            {
                label: 'Corporate',
                link: '/users/customers/list',
                param: { type: 'corporate' }
            },
            {
                label: 'Individual',
                link: '/users/customers/list',
                param: { type: 'individual' }
            },
            {
                label: 'Top Customers',
                link: '/users/customers/toplist'
            }
        ]
    },
    {
        label: ' Report',
        icon: 'pie-chart',
        subItems: [
            // {
            //     label: 'Deal Report',
            //     link: '/report/overview/deal-report'
            // },
            // {
            //     label: 'Leaderboard',
            //     link: '/report/overview/leaderboard'
            // },
            {
                label: 'AML Report',
                link: '/transactions/aml-report'
            },
            {
                label: 'Sales Report',
                link: '/report/overview/sales-report'
            },
            {
                label: 'Listing Report',
                link: '/report/overview/listing-report'
            },
            {
                label: 'Commission Status Report',
                link: '/report/overview/commissionreport'
            },

        ]
    },
    {
        label: ' Vouchers',
        icon: 'book-open',
        subItems: [
            {
                label: 'Receipt Voucher',
                link: '/transactions/receipt-vouchers/'
            },
            {
                label: 'Payment Voucher',
                link: '/transactions/payment-vouchers/'
            }
        ]
    },
    {
        label: 'Invoices',
        icon: 'file-text',
        link: '/transactions/invoices',
    },
    {
        label: 'Cheque Requests',
        icon: 'file-plus',
        link: '/transactions/cheque-request',
    },
    {
        label: 'Users',
        icon: 'user-check',
        subItems: [
            {
                label: 'Agents',
                link: '/users/agents/list',
                param: { type: 'AG' }
            },
            {
                label: 'Admin Staff',
                link: '/users/employees/list',
                param: { type: 'AD' }
            },
            {
                label: 'All Employees',
                link: '/users/employees/list'
            },
            {
                label: 'External Users',
                link: '/users/external/list',
            },
            {
                label: 'Attendance',
                link: '/users/employees/attendance',
            }
        ]
    },
    {
        label: 'K.Y.C',
        icon: 'file-text',
        link: '/transactions/kyc-list',
    },
    {
        label: 'C.D.F',
        icon: 'file-text',
        link: '/transactions/cdf-request',
    },
    {
        label: 'Data',
        isTitle: true
    },
    {
        label: 'LMS',
        icon: 'box',
        subItems: [
            {
                label: 'Lead Connectivity',
                link: '/lms/lead/connect'
            }
            ,
            {
                label: 'All Leads',
                link: '/lms'
            }
        ]
    },
    {
        label: 'Task',
        icon: 'box',
        subItems: [
            {
                label: 'Task List',
                link: '/task/task/list',
                param: { type: 'mytask' }
            }
            ,
            {
                label: 'Task Report',
                link: '/task/task/report',
            }
        ]
    },
    {
        label: 'H.R',
        icon: 'users',
        subItems: [
            {
                label: 'Active Employees',
                link: '/users/employees/list',
                param: { status: 'ACT' }
            },
            {
                label: 'Inactive Employees',
                link: '/users/employees/list',
                param: { status: 'DEA' }
            },
            {
                label: 'Attendance',
                link: '/users/employees/attendance'
            },
            {
                label: 'Leave Request',
                link: '/users/employees/request'
            },
            {
                label: 'Cash Adv Request',
                link: '/users/employees/cash-advance'
            },
            {
                label: 'Passport Request',
                link: '/users/employees/passport-request'
            }
        ]
    },
    {
        label: 'File Manager',
        icon: 'folder',
        link: '/assets/locker/file-manager'
    },
    {
        label: 'My Account',
        icon: 'user-check',
        link: '/users/user-account',
    }


];
