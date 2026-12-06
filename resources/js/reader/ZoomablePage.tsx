import {
    useCallback,
    useEffect,
    useRef,
    useState,
    type ReactNode,
    type PointerEvent as ReactPointerEvent,
} from 'react';
import {
    clamp,
    DOUBLE_TAP_ZOOM,
    MAX_ZOOM,
    MIN_ZOOM,
    type ReaderView,
} from './types';

interface ZoomablePageProps {
    children: ReactNode;
    zoom: number;
    offset: { x: number; y: number };
    onZoomChange: (zoom: number) => void;
    onOffsetChange: (offset: { x: number; y: number }) => void;
    onSwipe?: (direction: 'next' | 'prev') => void;
    onActivate?: () => void;
    mode: ReaderView;
    reducedMotion: boolean;
    selectionMode?: boolean;
    className?: string;
}

interface DragGesture {
    mode: 'drag';
    startX: number;
    startY: number;
    startTime: number;
    startOffset: { x: number; y: number };
    containerRect: DOMRect;
    moved: boolean;
}

interface PinchGesture {
    mode: 'pinch';
    startDistance: number;
    startZoom: number;
    startMidpoint: { x: number; y: number };
    startOffset: { x: number; y: number };
    containerRect: DOMRect;
}

type TouchGesture = DragGesture | PinchGesture;

interface MouseGesture {
    startX: number;
    startY: number;
    startOffset: { x: number; y: number };
    containerRect: DOMRect;
}

const distanceBetween = (a: Touch, b: Touch): number =>
    Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY);

const midpoint = (a: Touch, b: Touch): { x: number; y: number } => ({
    x: (a.clientX + b.clientX) / 2,
    y: (a.clientY + b.clientY) / 2,
});

const isNoteMarker = (target: EventTarget | null): boolean =>
    target instanceof Element && target.closest('.reader-note-marker') !== null;

export function ZoomablePage({
    children,
    zoom,
    offset,
    onZoomChange,
    onOffsetChange,
    onSwipe,
    onActivate,
    mode,
    reducedMotion,
    selectionMode = false,
    className,
}: ZoomablePageProps) {
    const containerRef = useRef<HTMLDivElement | null>(null);
    const contentRef = useRef<HTMLDivElement | null>(null);
    const touchRef = useRef<TouchGesture | null>(null);
    const mouseRef = useRef<MouseGesture | null>(null);
    const lastTapRef = useRef<{ time: number; x: number; y: number } | null>(
        null,
    );
    const [isGesturing, setIsGesturing] = useState(false);

    const stateRef = useRef({
        zoom,
        offset,
        onZoomChange,
        onOffsetChange,
        onSwipe,
        onActivate,
        mode,
    });

    useEffect(() => {
        stateRef.current = {
            zoom,
            offset,
            onZoomChange,
            onOffsetChange,
            onSwipe,
            onActivate,
            mode,
        };
    });

    const clampOffset = useCallback(
        (
            next: { x: number; y: number },
            nextZoom: number,
        ): { x: number; y: number } => {
            const container = containerRef.current;
            const content = contentRef.current;

            if (!container || !content) {
                return next;
            }

            const maxX = Math.max(
                0,
                (content.offsetWidth * nextZoom - container.clientWidth) / 2,
            );
            const maxY = Math.max(
                0,
                (content.offsetHeight * nextZoom - container.clientHeight) / 2,
            );

            return {
                x: clamp(next.x, -maxX, maxX),
                y: clamp(next.y, -maxY, maxY),
            };
        },
        [],
    );

    const applyZoom = useCallback(
        (nextZoom: number, anchor?: { x: number; y: number }): void => {
            const state = stateRef.current;
            const bounded = clamp(nextZoom, MIN_ZOOM, MAX_ZOOM);

            if (bounded <= MIN_ZOOM) {
                state.onZoomChange(MIN_ZOOM);
                state.onOffsetChange({ x: 0, y: 0 });

                return;
            }

            if (anchor && containerRef.current) {
                const rect = containerRef.current.getBoundingClientRect();
                const centerX = rect.width / 2;
                const centerY = rect.height / 2;
                const anchorX = anchor.x - rect.left - centerX;
                const anchorY = anchor.y - rect.top - centerY;
                const ratio = bounded / state.zoom;
                const nextOffset = {
                    x: state.offset.x - anchorX * (ratio - 1),
                    y: state.offset.y - anchorY * (ratio - 1),
                };

                state.onZoomChange(bounded);
                state.onOffsetChange(clampOffset(nextOffset, bounded));

                return;
            }

            state.onZoomChange(bounded);
            state.onOffsetChange(clampOffset(state.offset, bounded));
        },
        [clampOffset],
    );

    useEffect(() => {
        if (zoom <= MIN_ZOOM && (offset.x !== 0 || offset.y !== 0)) {
            onOffsetChange({ x: 0, y: 0 });
        }
    }, [zoom, offset.x, offset.y, onOffsetChange]);

    useEffect(() => {
        const container = containerRef.current;

        if (!container || selectionMode) {
            return;
        }

        const handleTouchStart = (event: TouchEvent): void => {
            if (isNoteMarker(event.target)) {
                return;
            }

            const state = stateRef.current;
            state.onActivate?.();

            if (event.touches.length >= 2) {
                const first = event.touches[0];
                const second = event.touches[1];

                if (!first || !second) {
                    return;
                }

                touchRef.current = {
                    mode: 'pinch',
                    startDistance: distanceBetween(first, second),
                    startZoom: state.zoom,
                    startMidpoint: midpoint(first, second),
                    startOffset: state.offset,
                    containerRect: container.getBoundingClientRect(),
                };
                setIsGesturing(true);
                event.preventDefault();

                return;
            }

            const touch = event.touches[0];

            if (!touch) {
                return;
            }

            touchRef.current = {
                mode: 'drag',
                startX: touch.clientX,
                startY: touch.clientY,
                startTime: Date.now(),
                startOffset: state.offset,
                containerRect: container.getBoundingClientRect(),
                moved: false,
            };
            setIsGesturing(true);
        };

        const handleTouchMove = (event: TouchEvent): void => {
            const gesture = touchRef.current;

            if (!gesture) {
                return;
            }

            const state = stateRef.current;

            if (gesture.mode === 'pinch' && event.touches.length >= 2) {
                const first = event.touches[0];
                const second = event.touches[1];

                if (!first || !second) {
                    return;
                }

                event.preventDefault();

                const nextZoom = clamp(
                    gesture.startZoom *
                        (distanceBetween(first, second) /
                            Math.max(gesture.startDistance, 1)),
                    MIN_ZOOM,
                    MAX_ZOOM,
                );
                const currentMidpoint = midpoint(first, second);
                const rect = gesture.containerRect;
                const centerX = rect.width / 2;
                const centerY = rect.height / 2;
                const startX = gesture.startMidpoint.x - rect.left - centerX;
                const startY = gesture.startMidpoint.y - rect.top - centerY;
                const contentX =
                    (startX - gesture.startOffset.x) / gesture.startZoom;
                const contentY =
                    (startY - gesture.startOffset.y) / gesture.startZoom;
                const nextOffset = {
                    x:
                        currentMidpoint.x -
                        rect.left -
                        centerX -
                        contentX * nextZoom,
                    y:
                        currentMidpoint.y -
                        rect.top -
                        centerY -
                        contentY * nextZoom,
                };

                state.onZoomChange(nextZoom);
                state.onOffsetChange(clampOffset(nextOffset, nextZoom));

                return;
            }

            if (gesture.mode !== 'drag') {
                return;
            }

            const touch = event.touches[0];

            if (!touch) {
                return;
            }

            const deltaX = touch.clientX - gesture.startX;
            const deltaY = touch.clientY - gesture.startY;
            gesture.moved =
                gesture.moved || Math.abs(deltaX) > 6 || Math.abs(deltaY) > 6;

            if (state.zoom > MIN_ZOOM) {
                event.preventDefault();
                state.onOffsetChange(
                    clampOffset(
                        {
                            x: gesture.startOffset.x + deltaX,
                            y: gesture.startOffset.y + deltaY,
                        },
                        state.zoom,
                    ),
                );
            }
        };

        const handleTouchEnd = (event: TouchEvent): void => {
            const gesture = touchRef.current;

            if (!gesture || event.touches.length > 0) {
                return;
            }

            touchRef.current = null;
            setIsGesturing(false);

            if (gesture.mode === 'pinch') {
                return;
            }

            const state = stateRef.current;
            const touch = event.changedTouches[0];

            if (!touch) {
                return;
            }

            const deltaX = touch.clientX - gesture.startX;
            const deltaY = touch.clientY - gesture.startY;
            const elapsed = Date.now() - gesture.startTime;

            if (
                state.zoom <= MIN_ZOOM &&
                state.mode === 'paged' &&
                state.onSwipe &&
                Math.abs(deltaX) > gesture.containerRect.width * 0.2 &&
                Math.abs(deltaX) > Math.abs(deltaY)
            ) {
                state.onSwipe(deltaX < 0 ? 'next' : 'prev');

                return;
            }

            if (gesture.moved || elapsed > 300) {
                return;
            }

            const now = Date.now();
            const lastTap = lastTapRef.current;
            const isDoubleTap =
                lastTap !== null &&
                now - lastTap.time < 300 &&
                Math.hypot(
                    touch.clientX - lastTap.x,
                    touch.clientY - lastTap.y,
                ) < 30;

            if (isDoubleTap) {
                lastTapRef.current = null;
                applyZoom(state.zoom > MIN_ZOOM ? MIN_ZOOM : DOUBLE_TAP_ZOOM, {
                    x: touch.clientX,
                    y: touch.clientY,
                });

                return;
            }

            lastTapRef.current = {
                time: now,
                x: touch.clientX,
                y: touch.clientY,
            };
        };

        container.addEventListener('touchstart', handleTouchStart, {
            passive: false,
        });
        container.addEventListener('touchmove', handleTouchMove, {
            passive: false,
        });
        container.addEventListener('touchend', handleTouchEnd);
        container.addEventListener('touchcancel', handleTouchEnd);

        return () => {
            container.removeEventListener('touchstart', handleTouchStart);
            container.removeEventListener('touchmove', handleTouchMove);
            container.removeEventListener('touchend', handleTouchEnd);
            container.removeEventListener('touchcancel', handleTouchEnd);
        };
    }, [applyZoom, clampOffset, selectionMode]);

    const handlePointerDown = (
        event: ReactPointerEvent<HTMLDivElement>,
    ): void => {
        if (
            selectionMode ||
            isNoteMarker(event.target) ||
            (event.target instanceof Element &&
                event.target.closest('.reader-text-layer') !== null) ||
            event.pointerType !== 'mouse' ||
            event.button !== 0
        ) {
            return;
        }

        onActivate?.();
        mouseRef.current = {
            startX: event.clientX,
            startY: event.clientY,
            startOffset: offset,
            containerRect: event.currentTarget.getBoundingClientRect(),
        };
        setIsGesturing(true);
        event.currentTarget.setPointerCapture(event.pointerId);
    };

    const handlePointerMove = (
        event: ReactPointerEvent<HTMLDivElement>,
    ): void => {
        const gesture = mouseRef.current;

        if (!gesture || event.buttons !== 1 || zoom <= MIN_ZOOM) {
            return;
        }

        onOffsetChange(
            clampOffset(
                {
                    x: gesture.startOffset.x + (event.clientX - gesture.startX),
                    y: gesture.startOffset.y + (event.clientY - gesture.startY),
                },
                zoom,
            ),
        );
    };

    const handlePointerUp = (
        event: ReactPointerEvent<HTMLDivElement>,
    ): void => {
        const gesture = mouseRef.current;

        if (!gesture) {
            return;
        }

        mouseRef.current = null;
        setIsGesturing(false);

        const deltaX = event.clientX - gesture.startX;
        const deltaY = event.clientY - gesture.startY;

        if (
            zoom <= MIN_ZOOM &&
            mode === 'paged' &&
            onSwipe &&
            Math.abs(deltaX) > gesture.containerRect.width * 0.2 &&
            Math.abs(deltaX) > Math.abs(deltaY)
        ) {
            onSwipe(deltaX < 0 ? 'next' : 'prev');
        }
    };

    const handleDoubleClick = (
        event: React.MouseEvent<HTMLDivElement>,
    ): void => {
        if (selectionMode) {
            return;
        }

        event.preventDefault();
        applyZoom(zoom > MIN_ZOOM ? MIN_ZOOM : DOUBLE_TAP_ZOOM, {
            x: event.clientX,
            y: event.clientY,
        });
    };

    const touchAction = selectionMode
        ? 'none'
        : mode === 'paged' || zoom > MIN_ZOOM
          ? 'none'
          : 'pan-y';

    return (
        <div
            ref={containerRef}
            className={className}
            style={{ touchAction }}
            onPointerDown={handlePointerDown}
            onPointerMove={handlePointerMove}
            onPointerUp={handlePointerUp}
            onPointerCancel={() => {
                mouseRef.current = null;
                setIsGesturing(false);
            }}
            onDoubleClick={handleDoubleClick}
        >
            <div
                ref={contentRef}
                className="reader-zoom-content"
                style={{
                    transform: `translate3d(${offset.x}px, ${offset.y}px, 0) scale(${zoom})`,
                    transition:
                        isGesturing || reducedMotion
                            ? 'none'
                            : 'transform 140ms ease-out',
                }}
            >
                {children}
            </div>
        </div>
    );
}
