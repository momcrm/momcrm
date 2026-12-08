import { router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import ArticleBody from '@/components/articles/article-body';
import RichTextEditor from '@/components/articles/rich-text-editor';
import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import { SubmitButton } from '@/components/submit-button';
import { AssigneeAvatar } from '@/components/tickets/ticket-meta';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogBody,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { timeAgo } from '@/lib/format';
import { destroy, patch } from '@/routes/notes';
import type { CustomerOption, Note } from '@/types';

/** What a lead's or deal's page reloads after a note changes. */
const NOTES_RELOAD = ['notes'];

/**
 * A lead's or deal's notes, newest first, each with who wrote it and when.
 */
export default function NotesSection({
    notes,
    storeUrl,
    members,
    canUpdate,
}: {
    notes: Note[];
    /** Where a new note for this lead or deal is posted. */
    storeUrl: string;
    members: CustomerOption[];
    canUpdate: boolean;
}) {
    const [editing, setEditing] = useState<Note | 'new' | null>(null);

    return (
        <section className="space-y-2">
            <div className="flex items-center gap-2">
                <h2 className="text-xs font-medium tracking-wide text-subtle-foreground uppercase">
                    Notes
                </h2>
                {notes.length > 0 && (
                    <span className="text-xs text-muted-foreground">
                        {notes.length}
                    </span>
                )}
                {canUpdate && (
                    <Button
                        variant="ghost"
                        size="sm"
                        className="ml-auto"
                        onClick={() => setEditing('new')}
                    >
                        <Plus />
                        Add note
                    </Button>
                )}
            </div>

            {notes.length === 0 ? (
                <p className="text-sm text-muted-foreground">No notes yet.</p>
            ) : (
                <ul className="space-y-2">
                    {notes.map((note) => (
                        <NoteCard
                            key={note.id}
                            note={note}
                            members={members}
                            canUpdate={canUpdate}
                            onEdit={() => setEditing(note)}
                        />
                    ))}
                </ul>
            )}

            <NoteDialog
                note={editing === 'new' ? null : editing}
                open={editing !== null}
                onOpenChange={(next) => !next && setEditing(null)}
                storeUrl={storeUrl}
            />
        </section>
    );
}

function NoteCard({
    note,
    members,
    canUpdate,
    onEdit,
}: {
    note: Note;
    members: CustomerOption[];
    canUpdate: boolean;
    onEdit: () => void;
}) {
    const author = members.find((member) => member.id === note.user_id);
    const wasEdited =
        note.updated_at !== null && note.updated_at !== note.created_at;

    return (
        <li className="group rounded-lg border bg-card px-4 py-3">
            <div className="flex items-start gap-2">
                {note.title && (
                    <h3 className="min-w-0 flex-1 text-sm font-medium">
                        {note.title}
                    </h3>
                )}
                {canUpdate && (
                    <Button
                        variant="ghost"
                        size="icon"
                        className="-mt-1 -mr-2 ml-auto size-7 text-muted-foreground opacity-0 group-hover:opacity-100 focus-visible:opacity-100"
                        aria-label="Edit note"
                        onClick={onEdit}
                    >
                        <Pencil />
                    </Button>
                )}
            </div>
            <ArticleBody html={note.body} className="text-sm" />
            <div className="mt-2 flex items-center gap-2 text-xs text-muted-foreground">
                <AssigneeAvatar name={author?.name ?? null} />
                <span>{author?.name ?? 'Someone'}</span>
                <span aria-hidden>·</span>
                <span>{timeAgo(note.created_at)}</span>
                {wasEdited && <span>(edited)</span>}
            </div>
        </li>
    );
}

/**
 * Writes a note, or changes one, in the editor articles use, without
 * pictures.
 */
function NoteDialog({
    note,
    open,
    onOpenChange,
    storeUrl,
}: {
    note: Note | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    storeUrl: string;
}) {
    const form = useForm({ title: '', body: '' });
    const [openCount, setOpenCount] = useState(0);
    const [wasOpen, setWasOpen] = useState(false);

    // Starts afresh each time it opens.
    if (open !== wasOpen) {
        setWasOpen(open);

        if (open) {
            setOpenCount((count) => count + 1);
            form.setDefaults({
                title: note?.title ?? '',
                body: note?.body ?? '',
            });
            form.setData({ title: note?.title ?? '', body: note?.body ?? '' });
            form.clearErrors();
        }
    }

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = {
            only: NOTES_RELOAD,
            preserveScroll: true,
            onSuccess: () => onOpenChange(false),
        };

        if (note) {
            form.patch(patch.url(note.id), options);
        } else {
            form.post(storeUrl, options);
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] sm:max-w-2xl">
                <DialogTitle>{note ? 'Note' : 'New note'}</DialogTitle>
                <DialogDescription>
                    What was said or learned, for whoever picks this up next.
                </DialogDescription>
                <form onSubmit={submit} className="space-y-5">
                    <DialogBody className="space-y-5">
                        <FormField
                            id="note-title"
                            label="Title (optional)"
                            error={form.errors.title}
                        >
                            <Input
                                id="note-title"
                                value={form.data.title}
                                onChange={(event) =>
                                    form.setData('title', event.target.value)
                                }
                                placeholder="Call with the buyer"
                            />
                        </FormField>
                        <div className="grid gap-1.5">
                            <RichTextEditor
                                key={openCount}
                                value={form.data.body}
                                onChange={(html) => form.setData('body', html)}
                                placeholder="Write the note…"
                                ariaLabel="Note"
                                contentClassName="min-h-40 px-4 py-3 text-sm"
                            />
                            <InputError message={form.errors.body} />
                        </div>
                    </DialogBody>

                    <DialogFooter>
                        {note && (
                            <Button
                                type="button"
                                variant="ghost"
                                className="mr-auto text-destructive"
                                onClick={() =>
                                    router.delete(destroy.url(note.id), {
                                        only: NOTES_RELOAD,
                                        preserveScroll: true,
                                        onSuccess: () => onOpenChange(false),
                                    })
                                }
                            >
                                <Trash2 />
                                Delete
                            </Button>
                        )}
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => onOpenChange(false)}
                        >
                            Cancel
                        </Button>
                        <SubmitButton
                            icon={note ? undefined : Plus}
                            processing={form.processing}
                            data-test="save-note-button"
                        >
                            {note ? 'Save' : 'Add note'}
                        </SubmitButton>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
