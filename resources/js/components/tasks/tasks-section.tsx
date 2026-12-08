import { Form, router, usePage } from '@inertiajs/react';
import { CalendarClock, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import PatchTaskController from '@/actions/App/Task/Controllers/PatchTaskController';
import FormField from '@/components/form-field';
import NativeSelect from '@/components/native-select';
import { SubmitButton } from '@/components/submit-button';
import { AssigneeAvatar } from '@/components/tickets/ticket-meta';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogBody,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { addDays, formatDay, today } from '@/lib/dates';
import { cn } from '@/lib/utils';
import { destroy, patch } from '@/routes/tasks';
import type { CustomerOption, Option, Task } from '@/types';

/** What a lead's or deal's page reloads after a task changes. */
const TASKS_RELOAD = ['tasks'];

const CLOSED: Task['status'][] = ['done', 'canceled'];

function isOpen(task: Task): boolean {
    return !CLOSED.includes(task.status);
}

/**
 * A lead's or deal's tasks: open ones first, soonest due first, then the
 * closed ones folded away. Ticking a task marks it done; its title opens it.
 * "Follow up" adds a task for tomorrow, for whoever clicks it.
 */
export default function TasksSection({
    tasks,
    storeUrl,
    subjectName,
    members,
    statuses,
    priorities,
    canUpdate,
}: {
    tasks: Task[];
    /** Where a new task for this lead or deal is posted. */
    storeUrl: string;
    /** The lead's or deal's name, for the follow-up task's title. */
    subjectName: string;
    members: CustomerOption[];
    statuses: Option[];
    priorities: Option[];
    canUpdate: boolean;
}) {
    const currentUserId = usePage().props.auth.user?.id as string | undefined;
    const [editing, setEditing] = useState<Task | 'new' | null>(null);
    const [showsClosed, setShowsClosed] = useState(false);
    const open = tasks.filter(isOpen);
    const closed = tasks.filter((task) => !isOpen(task));

    const followUp = () =>
        router.post(
            storeUrl,
            {
                title: `Follow up with ${subjectName}`,
                due_on: addDays(today(), 1),
                assignee_id: currentUserId ?? null,
            },
            { only: TASKS_RELOAD, preserveScroll: true },
        );

    return (
        <section className="space-y-2">
            <div className="flex items-center gap-2">
                <h2 className="text-xs font-medium tracking-wide text-subtle-foreground uppercase">
                    Tasks
                </h2>
                {open.length > 0 && (
                    <span className="text-xs text-muted-foreground">
                        {open.length}
                    </span>
                )}
                {canUpdate && (
                    <div className="ml-auto flex items-center gap-1">
                        <Button variant="ghost" size="sm" onClick={followUp}>
                            <CalendarClock />
                            Follow up
                        </Button>
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => setEditing('new')}
                        >
                            <Plus />
                            Add task
                        </Button>
                    </div>
                )}
            </div>

            {tasks.length === 0 ? (
                <p className="text-sm text-muted-foreground">No tasks yet.</p>
            ) : (
                <ul className="divide-y rounded-lg border bg-card">
                    {open.map((task) => (
                        <TaskRow
                            key={task.id}
                            task={task}
                            members={members}
                            canUpdate={canUpdate}
                            onOpen={() => setEditing(task)}
                        />
                    ))}
                    {closed.length > 0 && (
                        <li>
                            <button
                                type="button"
                                onClick={() => setShowsClosed(!showsClosed)}
                                className="w-full px-3 py-2 text-left text-xs text-muted-foreground hover:text-foreground"
                            >
                                {showsClosed ? 'Hide' : 'Show'} {closed.length}{' '}
                                closed
                            </button>
                        </li>
                    )}
                    {showsClosed &&
                        closed.map((task) => (
                            <TaskRow
                                key={task.id}
                                task={task}
                                members={members}
                                canUpdate={canUpdate}
                                onOpen={() => setEditing(task)}
                            />
                        ))}
                </ul>
            )}

            <TaskDialog
                task={editing === 'new' ? null : editing}
                open={editing !== null}
                onOpenChange={(next) => !next && setEditing(null)}
                storeUrl={storeUrl}
                members={members}
                statuses={statuses}
                priorities={priorities}
                currentUserId={currentUserId ?? null}
                canUpdate={canUpdate}
            />
        </section>
    );
}

function TaskRow({
    task,
    members,
    canUpdate,
    onOpen,
}: {
    task: Task;
    members: CustomerOption[];
    canUpdate: boolean;
    onOpen: () => void;
}) {
    const isDone = task.status === 'done';
    const isOverdue =
        isOpen(task) && task.due_on !== null && task.due_on < today();
    const assignee = members.find((member) => member.id === task.assignee_id);

    return (
        <li className="flex items-center gap-3 px-3 py-2">
            <Checkbox
                checked={isDone}
                disabled={!canUpdate}
                aria-label={isDone ? 'Mark as to do' : 'Mark as done'}
                onCheckedChange={(checked) =>
                    router.patch(
                        patch.url(task.id),
                        { status: checked === true ? 'done' : 'todo' },
                        { only: TASKS_RELOAD, preserveScroll: true },
                    )
                }
            />
            <button
                type="button"
                onClick={onOpen}
                className={cn(
                    'min-w-0 flex-1 truncate text-left text-sm hover:underline',
                    !isOpen(task) && 'text-muted-foreground line-through',
                )}
            >
                {task.title}
            </button>
            {task.priority === 'high' && isOpen(task) && (
                <span className="text-xs font-medium text-destructive">
                    High
                </span>
            )}
            {task.status === 'in_progress' && (
                <span className="text-xs text-muted-foreground">
                    In progress
                </span>
            )}
            {task.due_on && (
                <span
                    className={cn(
                        'shrink-0 text-xs text-muted-foreground',
                        isOverdue && 'font-medium text-destructive',
                    )}
                >
                    {formatDay(task.due_on)}
                </span>
            )}
            <AssigneeAvatar name={assignee?.name ?? null} />
        </li>
    );
}

/**
 * Adds a task, or shows and changes one. A new task is to do, at medium
 * priority, for whoever adds it.
 */
function TaskDialog({
    task,
    open,
    onOpenChange,
    storeUrl,
    members,
    statuses,
    priorities,
    currentUserId,
    canUpdate,
}: {
    task: Task | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    storeUrl: string;
    members: CustomerOption[];
    statuses: Option[];
    priorities: Option[];
    currentUserId: string | null;
    canUpdate: boolean;
}) {
    const [openCount, setOpenCount] = useState(0);
    const [wasOpen, setWasOpen] = useState(false);

    // Starts afresh each time it opens.
    if (open !== wasOpen) {
        setWasOpen(open);

        if (open) {
            setOpenCount((count) => count + 1);
        }
    }

    const action = task
        ? PatchTaskController.form(task.id)
        : { action: storeUrl, method: 'post' as const };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] sm:max-w-lg">
                <DialogTitle>{task ? 'Task' : 'New task'}</DialogTitle>
                <DialogDescription>
                    {task
                        ? 'Change what is to be done, by whom and by when.'
                        : 'Say what is to be done, by whom and by when.'}
                </DialogDescription>
                <Form
                    key={openCount}
                    {...action}
                    options={{ only: TASKS_RELOAD, preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="space-y-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <DialogBody className="space-y-5">
                                <FormField
                                    id="task-title"
                                    label="Title"
                                    error={errors.title}
                                >
                                    <Input
                                        id="task-title"
                                        name="title"
                                        defaultValue={task?.title ?? ''}
                                        placeholder="Send the proposal"
                                        disabled={!canUpdate}
                                        autoFocus
                                    />
                                </FormField>
                                <FormField
                                    id="task-description"
                                    label="Description (optional)"
                                    error={errors.description}
                                >
                                    <Textarea
                                        id="task-description"
                                        name="description"
                                        defaultValue={task?.description ?? ''}
                                        rows={3}
                                        disabled={!canUpdate}
                                    />
                                </FormField>
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <FormField
                                        id="task-status"
                                        label="Status"
                                        error={errors.status}
                                    >
                                        <NativeSelect
                                            id="task-status"
                                            name="status"
                                            defaultValue={
                                                task?.status ?? 'todo'
                                            }
                                            disabled={!canUpdate}
                                        >
                                            {statuses.map((status) => (
                                                <option
                                                    key={status.value}
                                                    value={status.value}
                                                >
                                                    {status.label}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </FormField>
                                    <FormField
                                        id="task-priority"
                                        label="Priority"
                                        error={errors.priority}
                                    >
                                        <NativeSelect
                                            id="task-priority"
                                            name="priority"
                                            defaultValue={
                                                task?.priority ?? 'medium'
                                            }
                                            disabled={!canUpdate}
                                        >
                                            {priorities.map((priority) => (
                                                <option
                                                    key={priority.value}
                                                    value={priority.value}
                                                >
                                                    {priority.label}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </FormField>
                                    <FormField
                                        id="task-due_on"
                                        label="Due"
                                        error={errors.due_on}
                                    >
                                        <Input
                                            id="task-due_on"
                                            name="due_on"
                                            type="date"
                                            defaultValue={task?.due_on ?? ''}
                                            disabled={!canUpdate}
                                        />
                                    </FormField>
                                    <FormField
                                        id="task-assignee_id"
                                        label="For"
                                        error={errors.assignee_id}
                                    >
                                        <NativeSelect
                                            id="task-assignee_id"
                                            name="assignee_id"
                                            defaultValue={
                                                task
                                                    ? (task.assignee_id ?? '')
                                                    : (currentUserId ?? '')
                                            }
                                            disabled={!canUpdate}
                                        >
                                            <option value="">Nobody</option>
                                            {members.map((member) => (
                                                <option
                                                    key={member.id}
                                                    value={member.id}
                                                >
                                                    {member.name}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </FormField>
                                </div>
                            </DialogBody>

                            <DialogFooter>
                                {task && canUpdate && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        className="mr-auto text-destructive"
                                        onClick={() =>
                                            router.delete(
                                                destroy.url(task.id),
                                                {
                                                    only: TASKS_RELOAD,
                                                    preserveScroll: true,
                                                    onSuccess: () =>
                                                        onOpenChange(false),
                                                },
                                            )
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
                                    {canUpdate ? 'Cancel' : 'Close'}
                                </Button>
                                {canUpdate && (
                                    <SubmitButton
                                        icon={task ? undefined : Plus}
                                        processing={processing}
                                        data-test="save-task-button"
                                    >
                                        {task ? 'Save' : 'Add task'}
                                    </SubmitButton>
                                )}
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
