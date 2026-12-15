import type { ReactNode } from 'react';
import type { BreadcrumbItem } from '@/types/navigation';

export type AppLayoutProps = {
    children: ReactNode;
    breadcrumbs?: BreadcrumbItem[];
};

export type AppVariant = 'header' | 'sidebar';

export type FlashToast = {
    type: 'success' | 'info' | 'warning' | 'error';
    message: string;
};

export type AuthLayoutProps = {
    children?: ReactNode;
    name?: string;
    title?: string;
    description?: string;
};

/** Colores configurables en Datos del negocio (hex #rrggbb). */
export type ThemeColors = {
    color_grid_header_bg: string;
    color_grid_header_text: string;
    color_grid_stripe: string;
    color_grid_hover: string;
    color_sales_primary: string;
    color_sales_cancelled: string;
};
