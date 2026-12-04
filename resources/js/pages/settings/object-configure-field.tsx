import { Form, Head, setLayoutProps } from '@inertiajs/react';
import {
    ArrowDownLeft,
    ArrowUpRight,
    Box,
    Check,
    ChevronDown,
    Type,
    UsersRound,
} from 'lucide-react';
import { useRef, useState } from 'react';
import type { ReactNode } from 'react';
import {
    SectionHeading,
    normalise,
} from '@/components/custom-objects/data-model-table';
import {
    LinkIconPicker,
    OptionsEditor,
    StepBar,
    typeIcons,
} from '@/components/custom-objects/field-parts';
import type { DraftOption } from '@/components/custom-objects/field-parts';
import {
    ObjectGlyph,
    ObjectSource,
} from '@/components/custom-objects/object-icon';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { hueStyle } from '@/lib/colors';
import { cn } from '@/lib/utils';
import { store } from '@/routes/custom-fields';
import {
    edit as editObjects,
    fields as objectPage,
    newField,
} from '@/routes/custom-objects';
import { edit as editTeam } from '@/routes/team';
import type { CustomFieldTarget, CustomFieldType, Option } from '@/types';

type TypeOption = {
    value: CustomFieldType;
    label: string;
    has_options: boolean;
};

type ObjectHeader = {
    /** A built-in kind ("ticket") or a custom object's id. */
    key: string;
    /** What one record is called, such as "Vehicle". */
    name: string;
    /** What several are called, such as "Vehicles". */
    label: string;
    icon: string | null;
    hue: number | null;
    is_standard: boolean;
};

/** An object a link can lead to, with what its preview shows. */
type Destination = ObjectHeader & {
    /** The name of one of its records, if it has any. */
    sample: string | null;
};

type RelationType = 'belongs_to' | 'has_many';

/** What a link to a team member is filed under, among the objects. */
const MEMBER = 'member';

const relationIcons = {
    belongs_to: ArrowUpRight,
    has_many: ArrowDownLeft,
};

/**
 * The second step of adding a field to an object: its name, and how it is
 * set up, with a preview of the field on a record.
 *
 * A record link is a field on both objects. It is added as "Belongs to"
 * (each record here holds one record of the destination) or "Has many"
 * (each record here lists the destination's records that hold it). A
 * "Belongs to" link can lead to several objects, which all call their end
 * the same.
 */
export default function ObjectConfigureField({
    object,
    current,
    currentObject,
    type,
    catalog,
    memberSample,
    relationTypes,
}: {
    object: ObjectHeader;
    current: CustomFieldTarget;
    /** The custom object the field is for, when `current` is `record`. */
    currentObject: string | null;
    type: TypeOption;
    /** Every object a link can lead to. Empty unless the field is a link. */
    catalog: Destination[];
    /** The name of one team member, for the preview of a link to one. */
    memberSample: string | null;
    relationTypes: Option[];
}) {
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

    const isLink = type.value === 'relation';
    const TypeIcon = typeIcons[type.label] ?? Type;

    const [name, setName] = useState('');
    const [icon, setIcon] = useState<string | null>(null);
    const [relationType, setRelationType] =
        useState<RelationType>('belongs_to');
    const [destinations, setDestinations] = useState<string[]>(() => [
        catalog.find((other) => other.key !== object.key)?.key ?? MEMBER,
    ]);
    /** Null until it is typed in: the other end starts named after this object. */
    const [otherName, setOtherName] = useState<string | null>(null);
    const [otherIcon, setOtherIcon] = useState<string | null>(null);
    const [description, setDescription] = useState('');
    const [options, setOptions] = useState<DraftOption[]>([
        { id: null, name: '', hue: null },
    ]);

    const members: Destination = {
        key: MEMBER,
        name: 'Team member',
        label: 'Team members',
        icon: 'people',
        hue: null,
        is_standard: true,
        sample: memberSample,
    };
    const byKey = new Map(
        [...catalog, members].map((other) => [other.key, other]),
    );
    const chosen = destinations.flatMap((key) => byKey.get(key) ?? []);
    const here = byKey.get(object.key) ?? { ...object, sample: null };
    const hasOtherEnd = isLink && !destinations.includes(MEMBER);
    const otherValue =
        otherName ??
        (relationType === 'belongs_to' ? object.label : object.name);

    /** The destinations in the order the objects are listed in. */
    const inOrder = (keys: string[]) =>
        catalog.flatMap((other) => (keys.includes(other.key) ? other.key : []));

    const toggle = (key: string) => {
        if (key === MEMBER || relationType === 'has_many') {
            setDestinations([key]);

            return;
        }

        const objects = destinations.filter((other) => other !== MEMBER);
        const next = objects.includes(key)
            ? objects.filter((other) => other !== key)
            : [...objects, key];

        if (next.length > 0) {
            setDestinations(inOrder(next));
        }
    };

    const chooseRelationType = (next: RelationType) => {
        setRelationType(next);

        if (next === 'has_many') {
            const first = destinations.find((key) => key !== MEMBER);

            setDestinations([first ?? catalog[0]?.key ?? MEMBER]);
        }
    };

    /** How the stored field names one object it can lead to. */
    const kindOf = (key: string) =>
        key === MEMBER || byKey.get(key)?.is_standard
            ? { relation: key }
            : { relation: 'record', relation_object_id: key };

    const values = () => {
        const [first, ...rest] = destinations;
        const otherEnd = {
            inverse_name: otherValue.trim() || null,
            inverse_icon: otherIcon,
        };

        return {
            target: current,
            type: type.value,
            ...(current === 'record' ? { object_id: currentObject } : {}),
            name,
            description: description.trim() || null,
            ...(isLink
                ? {
                      icon,
                      relation_type: relationType,
                      ...kindOf(first ?? MEMBER),
                      ...(hasOtherEnd ? otherEnd : {}),
                      ...(hasOtherEnd && rest.length > 0
                          ? {
                                more_destinations: rest.map((key) => ({
                                    ...kindOf(key),
                                    ...otherEnd,
                                })),
                            }
                          : {}),
                  }
                : {}),
            ...(type.has_options
                ? {
                      options: options.filter(
                          (option) => option.name.trim() !== '',
                      ),
                  }
                : {}),
        };
    };

    const canSave =
        name.trim() !== '' &&
        (!hasOtherEnd ||
            relationType === 'belongs_to' ||
            otherValue.trim() !== '');

    return (
        <>
            <Head title={`New field · ${object.label}`} />

            <Form
                {...store.form()}
                transform={values}
                className="flex flex-1 flex-col"
            >
                {({ errors, processing }) => {
                    const startsWith = (prefix: string) =>
                        Object.entries(errors).find(([key]) =>
                            key.startsWith(prefix),
                        )?.[1];

                    return (
                        <>
                            <StepBar
                                back={newField(object.key)}
                                title="2. Configure field"
                            >
                                <Button
                                    type="submit"
                                    size="sm"
                                    className="h-7 gap-1 px-2 text-[13px]"
                                    disabled={!canSave || processing}
                                >
                                    {processing && <Spinner />}
                                    Save
                                </Button>
                            </StepBar>

                            <div className="mx-auto flex w-full max-w-[760px] flex-col gap-8 px-4 pt-6 pb-20 sm:px-8">
                                <section>
                                    <SectionHeading
                                        title={
                                            isLink ? 'Icon and Name' : 'Name'
                                        }
                                        description={
                                            isLink
                                                ? 'The name and icon of this field'
                                                : 'The name of this field'
                                        }
                                    />
                                    <div className="flex gap-2">
                                        {isLink ? (
                                            <LinkIconPicker
                                                value={icon}
                                                fallback={chosen[0] ?? null}
                                                label={`Icon of the field on ${object.label}`}
                                                onChange={setIcon}
                                            />
                                        ) : (
                                            <span
                                                title={type.label}
                                                className="flex size-control-md shrink-0 items-center justify-center rounded-md border border-border-strong bg-card text-muted-foreground"
                                            >
                                                <TypeIcon
                                                    aria-hidden
                                                    className="size-4"
                                                    strokeWidth={1.6}
                                                />
                                            </span>
                                        )}
                                        <Input
                                            value={name}
                                            onChange={(event) =>
                                                setName(event.target.value)
                                            }
                                            maxLength={50}
                                            placeholder={
                                                isLink
                                                    ? (chosen[0]?.label ??
                                                      'Field name')
                                                    : 'Serial number'
                                            }
                                            aria-label="Field name"
                                            aria-invalid={
                                                errors.name ? true : undefined
                                            }
                                            required
                                            autoFocus
                                        />
                                    </div>
                                    <InputError
                                        className="mt-1.5"
                                        message={
                                            errors.name ??
                                            errors.icon ??
                                            errors.type ??
                                            errors.target ??
                                            errors.object_id
                                        }
                                    />
                                </section>

                                <section>
                                    <SectionHeading
                                        title="Customization"
                                        description="Customize field settings"
                                    />
                                    <div className="overflow-hidden rounded-lg border">
                                        <div className="border-b bg-foreground/[0.02] p-4">
                                            <h3 className="mb-3 text-[13px] leading-4 font-medium text-subtle-foreground">
                                                Preview
                                            </h3>
                                            {isLink ? (
                                                <div className="flex items-stretch gap-2">
                                                    <PreviewCard
                                                        objects={[here]}
                                                        plural={
                                                            relationType ===
                                                            'belongs_to'
                                                        }
                                                        field={{
                                                            icon:
                                                                icon ??
                                                                chosen[0]
                                                                    ?.icon ??
                                                                null,
                                                            name,
                                                            sample: chosen[0],
                                                        }}
                                                    />
                                                    <Connector
                                                        fansOut={
                                                            relationType ===
                                                            'has_many'
                                                        }
                                                    />
                                                    <PreviewCard
                                                        objects={chosen}
                                                        plural={
                                                            relationType ===
                                                            'has_many'
                                                        }
                                                        field={
                                                            hasOtherEnd
                                                                ? {
                                                                      icon:
                                                                          otherIcon ??
                                                                          object.icon,
                                                                      name: otherValue,
                                                                      sample: here,
                                                                  }
                                                                : null
                                                        }
                                                    />
                                                </div>
                                            ) : (
                                                <PreviewCard
                                                    objects={[here]}
                                                    plural={false}
                                                    field={{
                                                        icon: null,
                                                        typeIcon: TypeIcon,
                                                        name,
                                                        value: (
                                                            <SampleValue
                                                                type={
                                                                    type.value
                                                                }
                                                                options={
                                                                    options
                                                                }
                                                            />
                                                        ),
                                                    }}
                                                />
                                            )}
                                        </div>

                                        <div className="grid gap-4 p-4 pt-3 sm:grid-cols-2">
                                            {isLink && (
                                                <>
                                                    <Setting
                                                        label="Relation type"
                                                        error={
                                                            errors.relation_type
                                                        }
                                                    >
                                                        <Select
                                                            value={relationType}
                                                            onValueChange={(
                                                                next,
                                                            ) =>
                                                                chooseRelationType(
                                                                    next as RelationType,
                                                                )
                                                            }
                                                        >
                                                            <SelectTrigger
                                                                aria-label="Relation type"
                                                                className="w-full"
                                                            >
                                                                <SelectValue />
                                                            </SelectTrigger>
                                                            <SelectContent>
                                                                {relationTypes.map(
                                                                    (
                                                                        option,
                                                                    ) => {
                                                                        const Icon =
                                                                            relationIcons[
                                                                                option.value as RelationType
                                                                            ];

                                                                        return (
                                                                            <SelectItem
                                                                                key={
                                                                                    option.value
                                                                                }
                                                                                value={
                                                                                    option.value
                                                                                }
                                                                            >
                                                                                <Icon
                                                                                    className="size-4 text-primary/70"
                                                                                    strokeWidth={
                                                                                        1.6
                                                                                    }
                                                                                />
                                                                                {
                                                                                    option.label
                                                                                }
                                                                            </SelectItem>
                                                                        );
                                                                    },
                                                                )}
                                                            </SelectContent>
                                                        </Select>
                                                    </Setting>

                                                    <Setting
                                                        label="Object destination"
                                                        error={
                                                            errors.relation ??
                                                            errors.relation_object_id ??
                                                            startsWith(
                                                                'more_destinations',
                                                            )
                                                        }
                                                    >
                                                        <DestinationSelect
                                                            options={[
                                                                ...catalog,
                                                                ...(relationType ===
                                                                'belongs_to'
                                                                    ? [members]
                                                                    : []),
                                                            ]}
                                                            chosen={chosen}
                                                            isSingle={
                                                                relationType ===
                                                                'has_many'
                                                            }
                                                            onToggle={toggle}
                                                        />
                                                    </Setting>

                                                    {hasOtherEnd && (
                                                        <Setting
                                                            label="Field on destination"
                                                            hint={
                                                                relationType ===
                                                                'belongs_to'
                                                                    ? `Lists the ${object.label.toLowerCase()} that link to each record there.`
                                                                    : `The ${object.name.toLowerCase()} each record there belongs to.`
                                                            }
                                                            error={
                                                                errors.inverse_name ??
                                                                errors.inverse_icon
                                                            }
                                                            className="sm:col-span-2"
                                                        >
                                                            <div className="flex gap-2">
                                                                <LinkIconPicker
                                                                    value={
                                                                        otherIcon
                                                                    }
                                                                    fallback={
                                                                        object
                                                                    }
                                                                    label="Icon of the field on the destination"
                                                                    onChange={
                                                                        setOtherIcon
                                                                    }
                                                                />
                                                                <Input
                                                                    value={
                                                                        otherValue
                                                                    }
                                                                    onChange={(
                                                                        event,
                                                                    ) =>
                                                                        setOtherName(
                                                                            event
                                                                                .target
                                                                                .value,
                                                                        )
                                                                    }
                                                                    maxLength={
                                                                        50
                                                                    }
                                                                    placeholder="Field name"
                                                                    aria-label="Field on destination"
                                                                    required={
                                                                        relationType ===
                                                                        'has_many'
                                                                    }
                                                                />
                                                            </div>
                                                        </Setting>
                                                    )}
                                                </>
                                            )}

                                            {type.has_options && (
                                                <div className="sm:col-span-2">
                                                    <OptionsEditor
                                                        options={options}
                                                        onChange={setOptions}
                                                        errors={errors}
                                                    />
                                                </div>
                                            )}

                                            <Setting
                                                label="Hint"
                                                hint="Optional. Shown under the field, to say what belongs in it."
                                                error={errors.description}
                                                className="sm:col-span-2"
                                            >
                                                <Input
                                                    value={description}
                                                    onChange={(event) =>
                                                        setDescription(
                                                            event.target.value,
                                                        )
                                                    }
                                                    maxLength={255}
                                                    aria-label="Hint"
                                                />
                                            </Setting>
                                        </div>
                                    </div>
                                </section>
                            </div>
                        </>
                    );
                }}
            </Form>
        </>
    );
}

/**
 * One setting of the field: a small label, its control, and what to know
 * about it.
 */
function Setting({
    label,
    hint,
    error,
    className,
    children,
}: {
    label: string;
    hint?: string;
    error?: string;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={cn('grid min-w-0 content-start gap-1', className)}>
            <span className="text-[11px] leading-4 font-semibold text-subtle-foreground">
                {label}
            </span>
            {children}
            {hint && <p className="text-xs text-muted-foreground">{hint}</p>}
            <InputError message={error} />
        </div>
    );
}

/**
 * The objects a link can lead to, to tick: one for a "Has many" link, any
 * number for a "Belongs to" link. A link to team members leads nowhere else.
 */
function DestinationSelect({
    options,
    chosen,
    isSingle,
    onToggle,
}: {
    options: Destination[];
    chosen: Destination[];
    /** Ticking one unticks the others. */
    isSingle: boolean;
    onToggle: (key: string) => void;
}) {
    const [search, setSearch] = useState('');
    const searchInput = useRef<HTMLInputElement>(null);
    const found = options.filter((option) =>
        normalise(`${option.name} ${option.label}`).includes(normalise(search)),
    );

    return (
        <DropdownMenu
            onOpenChange={(open) => {
                if (open) {
                    requestAnimationFrame(() => searchInput.current?.focus());
                } else {
                    setSearch('');
                }
            }}
        >
            <DropdownMenuTrigger
                type="button"
                aria-label="Object destination"
                className="flex h-control-md w-full min-w-0 items-center gap-2 rounded-md border border-border-strong bg-card px-2.5 text-sm transition-[color,border-color,box-shadow] duration-150 outline-none hover:border-[color-mix(in_srgb,var(--border-strong)_60%,var(--muted-foreground))] focus-visible:border-primary focus-visible:ring-[3px] focus-visible:ring-primary/10 data-[state=open]:border-primary"
            >
                {chosen.length === 1 && chosen[0] ? (
                    <ObjectGlyph icon={chosen[0].icon} hue={chosen[0].hue} />
                ) : (
                    <Box
                        aria-hidden
                        className="size-4 shrink-0"
                        strokeWidth={1.6}
                    />
                )}
                <span className="min-w-0 flex-1 truncate text-left">
                    {chosen.length === 1
                        ? chosen[0]?.name
                        : `${chosen.length} objects`}
                </span>
                <ChevronDown className="size-3 shrink-0 text-muted-foreground" />
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="start"
                className="max-h-72 w-(--radix-dropdown-menu-trigger-width) min-w-56 overflow-y-auto"
            >
                <input
                    ref={searchInput}
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    onKeyDown={(event) => {
                        if (event.key === 'Escape') {
                            return;
                        }

                        event.stopPropagation();

                        if (event.key === 'ArrowDown') {
                            event.preventDefault();
                            event.currentTarget
                                .closest('[role="menu"]')
                                ?.querySelector<HTMLElement>(
                                    '[role="menuitemcheckbox"]',
                                )
                                ?.focus();
                        }
                    }}
                    placeholder="Search"
                    aria-label="Search objects"
                    className="h-8 w-full bg-transparent px-2 text-sm outline-none placeholder:text-subtle-foreground"
                />
                <DropdownMenuSeparator />
                {found.length === 0 && (
                    <p className="px-2 py-1.5 text-sm text-muted-foreground">
                        No matches.
                    </p>
                )}
                {found.map((option) => {
                    const isChosen = chosen.some(
                        (other) => other.key === option.key,
                    );

                    return (
                        <DropdownMenuItem
                            key={option.key}
                            role="menuitemcheckbox"
                            aria-checked={isChosen}
                            onSelect={(event) => {
                                if (!isSingle) {
                                    event.preventDefault();
                                }

                                onToggle(option.key);
                            }}
                        >
                            <span
                                aria-hidden
                                className={cn(
                                    'flex size-[15px] shrink-0 items-center justify-center border-[1.5px]',
                                    isSingle ? 'rounded-full' : 'rounded-[4px]',
                                    isChosen
                                        ? 'border-primary bg-primary text-primary-foreground'
                                        : 'border-border-strong bg-card',
                                )}
                            >
                                {isChosen && (
                                    <Check className="size-3 text-primary-foreground" />
                                )}
                            </span>
                            <ObjectGlyph icon={option.icon} hue={option.hue} />
                            <span className="truncate">{option.name}</span>
                        </DropdownMenuItem>
                    );
                })}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/** A field as a record shows it: its icon, its name and a value. */
type PreviewField = {
    /** The icon of a link's end; null for any other field. */
    icon: string | null;
    /** The icon of the kind of field, when it is not a link. */
    typeIcon?: typeof Type;
    name: string;
    /** The object one of whose records stands in as the linked record. */
    sample?: Destination;
    /** What stands in as the value, when it is not a link. */
    value?: ReactNode;
};

/**
 * One side of the preview: the objects the field is on, each under its name
 * and where it comes from, then the field as one of their records shows it.
 */
function PreviewCard({
    objects,
    plural,
    field,
}: {
    objects: Destination[];
    /** Whether the side stands for several records, and is named so. */
    plural: boolean;
    /** Null when this side has no field: team members hold no link back. */
    field: PreviewField | null;
}) {
    const FieldIcon = field?.typeIcon;

    return (
        <div className="min-w-0 flex-1 rounded-md border bg-background/60 p-2">
            <div className="divide-y">
                {objects.map((object) => (
                    <div
                        key={object.key}
                        className="flex h-8 items-center gap-2 px-1 first:-mt-1 last:mb-1"
                    >
                        {object.key === MEMBER ? (
                            <UsersRound
                                aria-hidden
                                className="size-4 shrink-0"
                                strokeWidth={1.6}
                            />
                        ) : (
                            <ObjectGlyph
                                icon={object.icon}
                                hue={object.hue ?? 250}
                            />
                        )}
                        <span className="min-w-0 flex-1 truncate text-[13px]">
                            {plural ? object.label : object.name}
                        </span>
                        <ObjectSource isStandard={object.is_standard} />
                    </div>
                ))}
            </div>
            {field && (
                <div className="flex min-h-10 items-center gap-1.5 rounded-[4px] border bg-card px-2 py-1.5 text-[13px]">
                    {FieldIcon ? (
                        <FieldIcon
                            aria-hidden
                            className="size-4 shrink-0 text-subtle-foreground"
                            strokeWidth={1.6}
                        />
                    ) : (
                        <ObjectGlyph
                            icon={field.icon}
                            hue={null}
                            className="text-subtle-foreground"
                        />
                    )}
                    <span className="max-w-[45%] shrink-0 truncate text-subtle-foreground">
                        {field.name.trim()}:
                    </span>
                    {field.sample && (
                        <span className="flex min-w-0 items-center gap-1.5 pl-1">
                            <span
                                aria-hidden
                                className="flex size-3.5 shrink-0 items-center justify-center rounded-full hue-soft text-[9px] leading-none font-semibold"
                                style={hueStyle(field.sample.hue ?? 250)}
                            >
                                {(
                                    (
                                        field.sample.sample ?? field.sample.name
                                    ).match(/\p{L}/u)?.[0] ?? ''
                                ).toUpperCase()}
                            </span>
                            <span className="truncate">
                                {field.sample.sample ?? field.sample.name}
                            </span>
                        </span>
                    )}
                    {field.value && (
                        <span className="flex min-w-0 items-center gap-1.5 truncate pl-1">
                            {field.value}
                        </span>
                    )}
                </div>
            )}
        </div>
    );
}

/**
 * What stands in as the value of a field that is not a link: a few words, a
 * number, a day, a tick, or the options typed so far.
 */
function SampleValue({
    type,
    options,
}: {
    type: CustomFieldType;
    options: DraftOption[];
}) {
    const named = options.filter((option) => option.name.trim() !== '');
    const shown = (
        named.length > 0 ? named : [{ id: null, name: 'Option 1', hue: null }]
    ).slice(0, type === 'select' ? 1 : 3);

    switch (type) {
        case 'number':
            return <>2,000</>;

        case 'date':
            return <>1 Jan 2027</>;

        case 'checkbox':
            return (
                <>
                    <Check
                        aria-hidden
                        className="size-3.5 text-subtle-foreground"
                    />
                    Yes
                </>
            );

        case 'select':
        case 'multi_select':
            return (
                <>
                    {shown.map((option, index) => (
                        <span
                            key={option.id ?? `new-${index}`}
                            className="inline-flex h-5 items-center rounded-[4px] hue-soft px-1.5 text-xs"
                            style={hueStyle(option.hue)}
                        >
                            {option.name}
                        </span>
                    ))}
                </>
            );

        default:
            return <span className="truncate">Lorem ipsum dolor sit amet</span>;
    }
}

/**
 * The line between the two sides of a link's preview: one record on one
 * side, several on the other. It fans out towards the side that has many.
 */
function Connector({ fansOut }: { fansOut: boolean }) {
    return (
        <svg
            aria-hidden
            width="56"
            height="40"
            viewBox="0 0 56 40"
            fill="none"
            className={cn(
                'shrink-0 self-center text-border-strong',
                !fansOut && '-scale-x-100',
            )}
        >
            <path
                d="M6 20h44M50 6h-8a8 8 0 0 0-8 8v12a8 8 0 0 0 8 8h8"
                stroke="currentColor"
            />
            {[
                [0, 17],
                [50, 3],
                [50, 17],
                [50, 31],
            ].map(([x, y]) => (
                <rect
                    key={`${x}-${y}`}
                    x={x + 0.5}
                    y={y + 0.5}
                    width="5"
                    height="5"
                    rx="1.5"
                    className="fill-background"
                    stroke="currentColor"
                />
            ))}
        </svg>
    );
}
