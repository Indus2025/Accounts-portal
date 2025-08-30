
export interface MenuItem {
    id?: number;
    label?: string;
    icon?: string;
    link?: string;
    param?: Object;
    expanded?: boolean;
    subItems?: any;
    isTitle?: boolean;
    badge?: any;
    parentId?: number;
}
