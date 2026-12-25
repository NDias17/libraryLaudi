import { InertiaLinkProps, Link } from '@inertiajs/react';

export default function NavLink({
    active = false,
    className = '',
    children,
    native = false,
    ...props
}: InertiaLinkProps & { active: boolean; native?: boolean }) {
    const classes =
        'lm-press inline-flex min-h-11 items-center rounded-full px-3 text-sm leading-5 font-semibold transition duration-150 ease-in-out focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-[#2E0F33] ' +
        (active
            ? 'bg-[#FFE4EC] text-[#2E0F33]'
            : 'text-[#6B4A6E] hover:bg-[#FFE4EC] hover:text-[#2E0F33]') +
        className;

    if (native) {
        return (
            <a
                href={String(props.href)}
                className={classes}
                aria-current={active ? 'page' : undefined}
            >
                {children}
            </a>
        );
    }

    return (
        <Link
            {...props}
            className={classes}
            aria-current={active ? 'page' : undefined}
        >
            {children}
        </Link>
    );
}
