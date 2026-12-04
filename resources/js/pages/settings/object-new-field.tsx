import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { ChevronRight, Search, Type } from 'lucide-react';
import { useState } from 'react';
import {
    SectionHeading,
    normalise,
} from '@/components/custom-objects/data-model-table';
import { StepBar, typeIcons } from '@/components/custom-objects/field-parts';
import {
    edit as editObjects,
    fields as objectPage,
    newField,
} from '@/routes/custom-objects';
import { configure } from '@/routes/custom-objects/new-field';
import { edit as editTeam } from '@/routes/team';
import type { CustomFieldType } from '@/types';

type TypeOption = {
    value: CustomFieldType;
    label: string;
    has_options: boolean;
};

type ObjectHeader = {
    /** A built-in kind ("ticket") or a custom object's id. */
    key: string;
    label: string;
    icon: string | null;
    hue: number | null;
};

/**
 * The first step of adding a field to an object: choosing what kind of
 * field it is. Each kind leads to the page that sets the field up.
 */
export default function ObjectNewField({
    object,
    types,
}: {
    object: ObjectHeader;
    types: TypeOption[];
}) {
    const [search, setSearch] = useState('');

    setLayoutProps({
        breadcrumbs: [
            { title: 'Workspace', href: editTeam() },
            { title: 'Objects', href: editObjects() },
            { title: object.label, href: objectPage(object.key) },
            { title: 'New field', href: newField(object.key) },
        ],
        title: object.label,
        titleIcon: { icon: object.icon, hue: object.hue },
        column: 'full',
    });

    const found = types.filter((type) =>
        normalise(type.label).includes(normalise(search)),
    );
    const sections = [
        {
            title: 'Basic',
            description: 'All the basic field types you need to start',
            types: found.filter((type) => type.value !== 'relation'),
        },
        {
            title: 'Link',
            description: 'Create a link with other objects',
            types: found.filter((type) => type.value === 'relation'),
        },
    ].filter((section) => section.types.length > 0);

    return (
        <>
            <Head title={`New field · ${object.label}`} />

            <StepBar
                back={objectPage(object.key)}
                title="1. Select a field type"
            />

            <div className="mx-auto flex w-full max-w-[760px] flex-col gap-8 px-4 pt-4 pb-20 sm:px-8">
                <label className="flex h-8 items-center gap-1 rounded-md border bg-foreground/[0.02] px-2 focus-within:border-primary">
                    <Search
                        className="size-4 shrink-0 text-subtle-foreground"
                        strokeWidth={1.6}
                    />
                    <input
                        type="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Search a type"
                        aria-label="Search a type"
                        autoFocus
                        className="h-full min-w-0 flex-1 bg-transparent text-[13px] outline-none placeholder:font-medium placeholder:text-subtle-foreground/70 [&::-webkit-search-cancel-button]:hidden"
                    />
                </label>

                {sections.map((section) => (
                    <section key={section.title}>
                        <SectionHeading
                            title={section.title}
                            description={section.description}
                        />
                        <div className="grid gap-x-2 gap-y-1 sm:grid-cols-2">
                            {section.types.map((type) => {
                                const Icon = typeIcons[type.label] ?? Type;

                                return (
                                    <Link
                                        key={type.value}
                                        href={configure(object.key, {
                                            query: { type: type.value },
                                        })}
                                        className="flex h-8 items-center gap-2 rounded-md border border-foreground/[0.06] bg-foreground/[0.02] px-2 text-[13px] font-medium transition-colors outline-none hover:bg-foreground/[0.04] focus-visible:border-primary"
                                    >
                                        <Icon
                                            className="size-4 shrink-0 text-primary/70"
                                            strokeWidth={1.6}
                                        />
                                        <span className="min-w-0 flex-1 truncate">
                                            {type.label}
                                        </span>
                                        <ChevronRight
                                            className="size-3.5 shrink-0 text-subtle-foreground"
                                            strokeWidth={1.6}
                                        />
                                    </Link>
                                );
                            })}
                        </div>
                    </section>
                ))}

                {sections.length === 0 && (
                    <p className="text-[13px] text-muted-foreground">
                        No field type matches "{search}".
                    </p>
                )}
            </div>
        </>
    );
}
