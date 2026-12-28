import { NoteIcon } from './icons';
import { noteColorLabel, type ReaderNote } from './notes';

interface NoteLayerProps {
    notes: ReaderNote[];
    zoom: number;
    onOpen: (note: ReaderNote) => void;
}

export function NoteLayer({ notes, zoom, onOpen }: NoteLayerProps) {
    return (
        <div className="reader-note-layer">
            {notes.map((note) =>
                (note.position ?? []).map((rect, index) => (
                    <span
                        key={`${note.id}-highlight-${index}`}
                        className="reader-note-highlight"
                        data-color={note.color}
                        aria-hidden="true"
                        style={{
                            left: `${rect.x * 100}%`,
                            top: `${rect.y * 100}%`,
                            width: `${rect.width * 100}%`,
                            height: `${rect.height * 100}%`,
                        }}
                    />
                )),
            )}

            {notes.map((note) => {
                const last = note.position?.[note.position.length - 1];

                if (!last) {
                    return null;
                }

                const text =
                    note.selected_text ?? note.body ?? `página ${note.page}`;
                const left = Math.min(1, Math.max(0.02, last.x + last.width));
                const top = Math.max(
                    0.02,
                    Math.min(0.98, last.y + last.height / 2),
                );

                return (
                    <button
                        key={`${note.id}-marker`}
                        type="button"
                        className="reader-note-marker"
                        data-color={note.color}
                        style={{
                            left: `${left * 100}%`,
                            top: `${top * 100}%`,
                            transform: `translate(2px, -50%) scale(${1 / zoom})`,
                            transformOrigin: 'left center',
                        }}
                        onClick={() => onOpen(note)}
                        aria-label={`Abrir nota ${noteColorLabel(note.color)}: ${text}`}
                    >
                        <NoteIcon className="h-5 w-5" />
                    </button>
                );
            })}
        </div>
    );
}
