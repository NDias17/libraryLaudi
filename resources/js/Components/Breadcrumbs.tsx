import { Link } from '@inertiajs/react';

export interface BreadcrumbItem {
    label: string;
    href?: string;
    native?: boolean;
}

export default function Breadcrumbs({
    items,
    className = '',
}: {
    items: BreadcrumbItem[];
    className?: string;
}) {
    if (items.length === 0) {
        return null;
    }

    return (
        <nav aria-label="Navegação estrutural" className={className}>
            <ol className="lm-breadcrumb">
                {items.map((item, index) => {
                    const isLast = index === items.length - 1;

                    return (
                        <li key={`${item.label}-${index}`}>
                            {index > 0 && (
                                <span aria-hidden="true" className="mx-1">
                                    /
                                </span>
                            )}
                            {item.href !== undefined && !isLast ? (
                                item.native ? (
                                    <a href={item.href} className="lm-press">
                                        {item.label}
                                    </a>
                                ) : (
                                    <Link href={item.href} className="lm-press">
                                        {item.label}
                                    </Link>
                                )
                            ) : (
                                <span
                                    aria-current={isLast ? 'page' : undefined}
                                >
                                    {item.label}
                                </span>
                            )}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
