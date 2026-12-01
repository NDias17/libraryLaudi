import { useEffect, useState } from 'react';

const compute = (maxWidth: number, gutter: number): number =>
    typeof window === 'undefined'
        ? maxWidth
        : Math.max(220, Math.min(window.innerWidth - gutter, maxWidth));

export function useViewportWidth(maxWidth = 680, gutter = 40): number {
    const [width, setWidth] = useState(() => compute(maxWidth, gutter));

    useEffect(() => {
        const update = () => setWidth(compute(maxWidth, gutter));

        update();
        window.addEventListener('resize', update);
        window.addEventListener('orientationchange', update);

        return () => {
            window.removeEventListener('resize', update);
            window.removeEventListener('orientationchange', update);
        };
    }, [maxWidth, gutter]);

    return width;
}
