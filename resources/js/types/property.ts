export interface PropertyTypeOption {
    code: string;
    name: string;
}

export interface OperationTypeOption {
    code: string;
    name: string;
}

export interface CurrencyOption {
    code: string;
    name: string;
}

export interface PropertyStatusOption {
    code: string;
    name: string;
    operation_type_code: string | null;
}

export interface PropertyFeatureOption {
    code: string;
    name: string;
    icon_code: string | null;
}

export interface PropertyFeatureRow {
    property_feature_code: string;
    value: string;
}

export interface PropertyImageItem {
    id?: number;
    url: string;
    alt: string;
    isPrimary: boolean;
    file?: File;
}

export interface PropertyFormData {
    id: number;
    title: string;
    description: string;
    address: string;
    price: string;
    property_type_code: string;
    operation_type_code: string;
    currency_code: string;
    status_code: string;
    features: PropertyFeatureRow[];
    images: Array<{
        id: number;
        url: string;
        alt: string | null;
        is_primary: boolean;
    }>;
}

export interface PropertyListRow {
    id: number;
    title: string;
    property_type: string | null;
    operation_type: string | null;
    price: string;
    currency_code: string;
    status: string | null;
    status_code: string;
    primary_image_url: string | null;
}
