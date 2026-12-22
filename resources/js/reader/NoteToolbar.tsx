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
    const viewportHeight =
        typeof window === 'undefined' ? 844 : window.innerHeight;
    const above = selection.top > 112;
    const top = above
        ? Math.max(12, selection.top - 58)
        : Math.min(viewportHeight - 80, selection.bottom + 12);

    return (
        <div
            className="reader-note-toolbar"
            role="toolbar"
            aria-label="Acções da selecção"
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
                        aria-pressed={color === item.value}
                        onClick={() => onColor(item.value)}
                    />
                ))}
            </div>

            <span className="reader-note-toolbar__divider" aria-hidden="true" />

            <button
                type="button"
                className="reader-note-toolbar__action"
                onClick={onWrite}
            >
                <NoteIcon className="h-4 w-4" />
                Escrever nota
            </button>

            <button
                type="button"
                className="reader-note-toolbar__icon"
                onClick={onMarker}
                aria-label="Guardar marcador"
            >
                <BookmarkIcon className="h-4 w-4" />
            </button>

            <button
                type="button"
                className="reader-note-toolbar__icon"
                onClick={onCancel}
                aria-label="Cancelar selecção"
            >
                <CloseIcon className="h-4 w-4" />
            </button>
        </div>
    );
}
