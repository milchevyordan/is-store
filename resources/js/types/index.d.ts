import type { LucideIcon } from 'lucide-vue-next';
import type { Config } from 'ziggy-js';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export type AppPageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    ziggy: Config & { location: string };
    sidebarOpen: boolean;
};

export type Enum<T> = T[keyof T];

export interface Option {
    name: string;
    value: string | number | null;
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export type BreadcrumbItemType = BreadcrumbItem;

export type FormMethod = {
    _method?: string;
};

export type Form = {
    [key: string]: any;
};

export interface Product {
    id: number;
    creator_id: number;
    creator: User
    category_id: number
    category: Category
    image: string;
    slug: string;
    title: string;
    description: string;
    price: number;
    variants?: ProductVariant[];
    change_logs?: ChangeLog[];
    change_logs_limited?: ChangeLog[];
}

/** Variant as stored (admin). */
export interface ProductVariant {
    id: number;
    product_id: number;
    sku: string;
    price: number | string | null;
    stock: number;
    image: string | null;
    is_active: boolean;
    position: number;
    attribute_values?: AttributeValue[];
}

/** Variant as shown on the storefront and in the cart (ProductVariantResource). */
export interface StoreVariant {
    id: number;
    product_id: number;
    sku: string;
    price: number;
    stock: number;
    image: string | null;
    label: string;
    attribute_value_ids: number[];
    product?: {
        id: number;
        title: string;
        slug: string;
        image: string | null;
        category: { id: number; title: string } | null;
    };
}

export interface ProductOption {
    id: number;
    name: string;
    values: { id: number; value: string }[];
}

export interface Attribute {
    id: number;
    creator_id: number;
    creator?: User;
    name: string;
    slug: string;
    values?: AttributeValue[];
    change_logs?: ChangeLog[];
    change_logs_limited?: ChangeLog[];
}

export interface AttributeValue {
    id: number;
    attribute_id: number;
    value: string;
    position?: number;
}

export interface ProductForm extends Form, FormMethod {

}

export interface DeleteForm {
    id: number;
    name: string;
    amount?: number;
    created_at?: Date;
}

export interface Category {
    id: number;
    creator_id: number;
    creator: User
    slug: string;
    title: string;
    change_logs?: ChangeLog[];
    change_logs_limited?: ChangeLog[];
}

export interface CategoryForm extends Form, FormMethod {

}

export interface ChangeLog {
    id: string;
    creator_id: number;
    creator: User;
    changeable_type: string;
    changeable_id: number;
    change: string;
    created_at: string;
}

interface ChangeLogsChange {
    old: string;
    new: string;
}

export type CartForm = {
    variant_id: number | null;
};

export type Cart = Record<number, { quantity: number }>;

export interface Order {
    id: number;
    status: Enum<typeof OrderStatus>;
    name: string;
    phone: string;
    email: string;
    delivery_address: string;
    additional_requirements: string;
    total_price: string;
    delivery_date: string;
    created_at?: Date;
    products?: OrderProduct[];
    change_logs?: ChangeLog[];
    change_logs_limited?: ChangeLog[];
}

export interface OrderForm
    extends Omit<Order, 'status', 'id'>,
        Form,
        FormMethod {}

export interface OrderProduct {
    id: number;
    order_id: number;
    product_id: number;
    product_variant_id: number | null;
    sku: string | null;
    variant_label: string | null;
    quantity: number;
    price: number;
    product?: Product;
    variant?: ProductVariant | null;
}
