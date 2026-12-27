import { BookmarkIcon, CloseIcon, NoteIcon } from './icons';
import { NOTE_COLORS, type NoteColor, type ReaderSelection } from './notes';

interface NoteToolbarProps {
    selection: ReaderSelection;
    color: NoteColor;
    onColor: (color: NoteColor) => void;
    onWrite: () => void;
    onMarker: () => void;
    onCancel: () => void;
    onInteractionStart: () => void;
    onInteractionEnd: () => void;
}

export function NoteToolbar({
    selection,
    color,
    onColor,
    onWrite,
    onMarker,
    onCancel,
    onInteractionStart,
    onInteractionEnd,
}: NoteToolbarProps) {
    const viewportWidth =
        typeof window === 'undefined' ? 1200 : window.innerWidth;
    const viewportHeight =
        typeof window === 'undefined' ? 844 : window.innerHeight;
    const mobile = viewportWidth < 768;
    const above = !mobile && selection.top > 112;
    const top = mobile
        ? Math.min(viewportHeight - 200, selection.bottom + 12)
        : above
          ? Math.max(12, selection.top - 56)
          : Math.min(viewportHeight - 148, selection.bottom + 12);

    return (
        <div
            className="reader-note-toolbar"
            role="toolbar"
            aria-label="Selecção"
            style={{ top }}
            onPointerDown={onInteractionStart}
            onPointerUp={onInteractionEnd}
            onPointerCancel={onInteractionEnd}
        >
            <div className="reader-note-swatches">
                {NOTE_COLORS.map((item) => (
                    <button
                        key={item.value}
                        type="button"
                        className={`reader-note-swatch ${
                            color === item.value ? 'is-selected' : ''
                        }`}
                        data-color={item.value}
                        aria-label={item.label}
                        title={item.label}
                        aria-pressed={color === item.value}
                        onClick={() => onColor(item.value)}
                    >
                        <span
                            className="reader-note-swatch__dot"
                            style={{ background: item.hex }}
                            aria-hidden="true"
                        />
                    </button>
                ))}
            </div>

            <span className="reader-note-toolbar__divider" aria-hidden="true" />

            <button
                type="button"
                className="reader-note-toolbar__icon"
                onClick={onWrite}
                aria-label="Escrever nota"
                title="Escrever nota"
            >
                <NoteIcon className="h-5 w-5" />
            </button>

            <button
                type="button"
                className="reader-note-toolbar__icon"
                onClick={onMarker}
                aria-label="Marcador"
                title="Marcador"
            >
                <BookmarkIcon className="h-5 w-5" />
            </button>

            <button
                type="button"
                className="reader-note-toolbar__icon"
                onClick={onCancel}
                aria-label="Cancelar"
                title="Cancelar"
            >
                <CloseIcon className="h-5 w-5" />
            </button>
        </div>
    );
}
