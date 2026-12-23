import EmptyState from '@/components/empty-state';
import { SettingsHeader } from '@/components/settings-section';
import { Form, Head } from '@inertiajs/react';
import { BookOpen, Pencil, Plus, Check } from 'lucide-react';
import { useState } from 'react';
import { SubmitButton } from '@/components/submit-button';
import CategorySelect, {
    categoryWithDescendants,
} from '@/components/articles/category-select';
import ConfirmDelete from '@/components/confirm-delete';
import FormField from '@/components/form-field';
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
import { destroy, store, update } from '@/routes/article-categories';
import type { ArticleCategory } from '@/types';

function CategoryDialog({
    open,
    onOpenChange,
    categories,
    category,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    categories: ArticleCategory[];
    category?: ArticleCategory;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogTitle>
                    {category ? `Edit ${category.name}` : 'New category'}
                </DialogTitle>
                <DialogDescription>
                    Filtering the knowledge base by a category includes the
                    categories inside it.
                </DialogDescription>
                <Form
                    {...(category ? update.form(category.id) : store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="space-y-5"
                >
                    {({ errors, processing }) => (
                        <>
                            <DialogBody className="space-y-5">
                                <FormField
                                    id="category-name"
                                    label="Name"
                                    error={errors.name}
                                >
                                    <Input
                                        id="category-name"
                                        name="name"
                                        defaultValue={category?.name ?? ''}
                                        placeholder="Networking"
                                        required
                                        autoFocus
                                    />
                                </FormField>
                                <FormField
                                    id="category-parent"
                                    label="Inside"
                                    error={errors.parent_id}
                                >
                                    <CategorySelect
                                        id="category-parent"
                                        name="parent_id"
                                        categories={categories}
                                        emptyLabel="Nothing (a top category)"
                                        defaultValue={category?.parent_id ?? ''}
                                        excludeIds={
                                            category
                                                ? categoryWithDescendants(
                                                      category.id,
                                                      categories,
                                                  )
                                                : undefined
                                        }
                                    />
                                </FormField>
                            </DialogBody>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={() => onOpenChange(false)}
                                >
                                    Cancel
                                </Button>
                                <SubmitButton
                                    icon={category ? Check : Plus}
                                    processing={processing}
                                >
                                    {category
                                        ? 'Save category'
                                        : 'Add category'}
                                </SubmitButton>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

export default function KnowledgeBaseSettings({
    categories,
}: {
    categories: ArticleCategory[];
}) {
    const [editing, setEditing] = useState<
        { category: ArticleCategory } | 'new' | null
    >(null);

    return (
        <>
            <Head title="Knowledge base" />

            <div className="space-y-8">
                <SettingsHeader
                    icon={BookOpen}
                    title="Knowledge base"
                    description="The categories articles are filed in. Categories can sit inside each other, such as Networking › Routers."
                    action={
                        <Button
                            size="sm"
                            className="shrink-0"
                            onClick={() => setEditing('new')}
                        >
                            <Plus />
                            Add category
                        </Button>
                    }
                />

                {categories.length === 0 ? (
                    <EmptyState
                        icon={BookOpen}
                        title="No categories yet"
                        description="Add a few, such as Networking, Accounts or Onboarding, so articles are easy to find."
                    />
                ) : (
                    <ul className="divide-y rounded-xl border bg-card shadow-xs">
                        {categories.map((category) => (
                            <li
                                key={category.id}
                                className="flex items-center gap-2 py-2 pr-4"
                                style={{
                                    paddingLeft: `${1 + category.depth * 1.25}rem`,
                                }}
                            >
                                <span className="min-w-0 flex-1 truncate text-sm">
                                    {category.name}
                                </span>
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    aria-label={`Edit ${category.name}`}
                                    onClick={() => setEditing({ category })}
                                >
                                    <Pencil />
                                </Button>
                                <ConfirmDelete
                                    action={destroy.form(category.id)}
                                    title={`Delete ${category.name}?`}
                                    description="Its articles and the categories inside it move up a level."
                                />
                            </li>
                        ))}
                    </ul>
                )}
            </div>

            <CategoryDialog
                key={
                    editing === null
                        ? 'closed'
                        : editing === 'new'
                          ? 'new'
                          : editing.category.id
                }
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
                categories={categories}
                category={
                    editing && editing !== 'new' ? editing.category : undefined
                }
            />
        </>
    );
}
