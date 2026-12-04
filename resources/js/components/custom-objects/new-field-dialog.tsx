import { Form } from '@inertiajs/react';
import {
    ArrowDownLeft,
    ArrowUpRight,
    Box,
    Check,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Plus,
    Type,
    UsersRound,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { normalise } from '@/components/custom-objects/data-model-table';
import {
    LinkIconPicker,
    OptionsEditor,
    typeIcons,
} from '@/components/custom-objects/field-parts';
import type { DraftOption } from '@/components/custom-objects/field-parts';
import {
    ObjectGlyph,
    ObjectSource,
} from '@/components/custom-objects/object-icon';
import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import { SubmitButton } from '@/components/submit-button';
import { Button } from '@/components/ui/button';
import {
    DialogBody,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    Dialog,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Skeleton } from '@/components/ui/skeleton';
import { hueStyle } from '@/lib/colors';
import { cn } from '@/lib/utils';
import { store } from '@/routes/custom-fields';
import type { CustomFieldTarget, CustomFieldType, Option } from '@/types';

export type FieldTypeOption = {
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

/** What the preview of a link needs, loaded after the page. */
export type LinkPreview = {
    /** Every object a link can lead to. */
    objects: Destination[];
    /** The name of one team member, for a link to one. */
    member_sample: string | null;
};

type RelationType = 'belongs_to' | 'has_many';

/** What a link to a team member is filed under, among the objects. */
const MEMBER = 'member';

const relationIcons: Record<RelationType, LucideIcon> = {
    belongs_to: ArrowUpRight,
    has_many: ArrowDownLeft,
};

/** What each kind of field holds, in a few words. */
const typeHints: Record<CustomFieldType, string> = {
    text: 'A line of text',
    number: 'A figure, to count or add up',
    date: 'A day on the calendar',
    checkbox: 'Yes or no',
    select: 'One option from a list',
    multi_select: 'Several options from a list',
    relation: 'A record of another object, with a field at both ends',
};

/** "ticket", "ticket or company", "ticket, company or contact". */
function oneOf(names: string[]): string {
    return names.length < 2
        ? (names[0] ?? '')
        : `${names.slice(0, -1).join(', ')} or ${names[names.length - 1]}`;
}

/**
 * Adds a field to an object, in two steps: choosing what kind of field it
 * is, then naming it and setting it up beside a preview of the field on a
 * record. Opened on a kind, it starts at the second step.
 */
export function NewFieldDialog({
    object,
    current,
    currentObject,
    types,
    relationTypes,
    linkPreview,
    start,
    onClose,
}: {
    object: ObjectHeader;
    current: CustomFieldTarget;
    /** The custom object the field is for, when `current` is `record`. */
    currentObject: string | null;
    types: FieldTypeOption[];
    relationTypes: Option[];
    /** Missing until it has loaded. */
    linkPreview?: LinkPreview;
    /** The kind of field to set up, or `pick` to choose one first. */
    start: CustomFieldType | 'pick';
    onClose: () => void;
}) {
    const [type, setType] = useState<FieldTypeOption | null>(
        () => types.find((option) => option.value === start) ?? null,
    );
    const back = start === 'pick' ? () => setType(null) : undefined;

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90vh] sm:max-w-[640px]">
                {type === null && (
                    <TypePicker
                        object={object}
                        types={types}
                        onPick={setType}
                    />
                )}
                {type !== null &&
                    (type.value === 'relation' && !linkPreview ? (
                        <LinkLoading type={type} onBack={back} />
                    ) : (
                        <ConfigureField
                            key={type.value}
                            object={object}
                            current={current}
                            currentObject={currentObject}
                            type={type}
                            relationTypes={relationTypes}
                            catalog={linkPreview?.objects ?? []}
                            memberSample={linkPreview?.member_sample ?? null}
                            onBack={back}
                            onClose={onClose}
                        />
                    ))}
            </DialogContent>
        </Dialog>
    );
}

/**
 * The first step: the kinds of field, each with what it holds. A link has a
 * row of its own, as the one kind that reaches another object.
 */
function TypePicker({
    object,
    types,
    onPick,
}: {
    object: ObjectHeader;
    types: FieldTypeOption[];
    onPick: (type: FieldTypeOption) => void;
}) {
    const basic = types.filter((type) => type.value !== 'relation');
    const link = types.find((type) => type.value === 'relation');

    return (
        <>
            <DialogTitle>New field</DialogTitle>
            <DialogDescription>
                Choose what kind of field to add to {object.label}.
            </DialogDescription>
            <DialogBody className="space-y-4">
                <div className="grid gap-2 sm:grid-cols-2">
                    {basic.map((type, index) => (
                        <TypeTile
                            key={type.value}
                            type={type}
                            autoFocus={index === 0}
                            onPick={onPick}
                        />
                    ))}
                </div>
                {link && (
                    <div className="space-y-2">
                        <p className="text-[11px] leading-4 font-semibold text-subtle-foreground">
                            Link to another object
                        </p>
                        <TypeTile type={link} onPick={onPick}>
                            <Connector
                                fansOut
                                className="text-primary/35 max-sm:hidden"
                            />
                        </TypeTile>
                    </div>
                )}
            </DialogBody>
        </>
    );
}

/** One kind of field to choose: its icon, its name and what it holds. */
function TypeTile({
    type,
    autoFocus,
    onPick,
    children,
}: {
    type: FieldTypeOption;
    autoFocus?: boolean;
    onPick: (type: FieldTypeOption) => void;
    /** A picture shown before the arrow. */
    children?: ReactNode;
}) {
    const Icon = typeIcons[type.label] ?? Type;

    return (
        <button
            type="button"
            autoFocus={autoFocus}
            onClick={() => onPick(type)}
            className="group flex w-full items-center gap-3 rounded-lg border bg-card p-2.5 text-left transition-[background-color,border-color,box-shadow] duration-150 outline-none hover:border-primary/40 hover:bg-primary/[0.03] focus-visible:border-primary focus-visible:ring-[3px] focus-visible:ring-primary/10"
        >
            <TypeBadge icon={Icon} />
            <span className="min-w-0 flex-1">
                <span className="block text-[13px] leading-4 font-medium">
                    {type.label}
                </span>
                <span className="mt-1 block truncate text-xs leading-4 text-muted-foreground">
                    {typeHints[type.value]}
                </span>
            </span>
            {children}
            <ChevronRight
                aria-hidden
                className="size-4 shrink-0 text-subtle-foreground transition-[color,translate] duration-150 group-hover:translate-x-0.5 group-hover:text-primary"
                strokeWidth={1.6}
            />
        </button>
    );
}

/** A kind of field's icon on a tinted square. */
function TypeBadge({ icon: Icon }: { icon: LucideIcon }) {
    return (
        <span
            aria-hidden
            className="flex size-9 shrink-0 items-center justify-center rounded-md bg-primary/8 text-primary"
        >
            <Icon className="size-[18px]" strokeWidth={1.6} />
        </span>
    );
}

/**
 * The top of the second step: a way back to the kinds of field when the
 * dialog began there, the kind being added, and what is being made.
 */
function ConfigureHeader({
    type,
    description,
    onBack,
}: {
    type: FieldTypeOption;
    description: string;
    onBack?: () => void;
}) {
    return (
        <DialogHeader
            className={cn(
                'grid items-center gap-x-2.5',
                onBack ? 'grid-cols-[auto_auto_1fr]' : 'grid-cols-[auto_1fr]',
            )}
        >
            {onBack && (
                <button
                    type="button"
                    onClick={onBack}
                    aria-label="Back to the kinds of field"
                    className="row-span-2 -mr-1 -ml-1 flex size-6.5 items-center justify-center rounded-md text-muted-foreground transition-colors outline-none hover:bg-accent hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <ChevronLeft className="size-4" strokeWidth={1.8} />
                </button>
            )}
            <span className="row-span-2">
                <TypeBadge icon={typeIcons[type.label] ?? Type} />
            </span>
            <DialogTitle>
                {type.value === 'relation'
                    ? 'New link'
                    : `New ${type.label.toLowerCase()} field`}
            </DialogTitle>
            <DialogDescription>{description}</DialogDescription>
        </DialogHeader>
    );
}

/** The second step for a link, while what its preview needs is on its way. */
function LinkLoading({
    type,
    onBack,
}: {
    type: FieldTypeOption;
    onBack?: () => void;
}) {
    return (
        <>
            <ConfigureHeader
                type={type}
                description="A field on both objects, linking their records."
                onBack={onBack}
            />
            <DialogBody className="space-y-5" aria-busy>
                <Canvas>
                    <div className="flex items-center gap-2">
                        <Skeleton className="h-[69px] flex-1 rounded-lg" />
                        <Connector fansOut={false} />
                        <Skeleton className="h-[69px] flex-1 rounded-lg" />
                    </div>
                    <Skeleton className="mx-auto mt-3 h-4 w-72 max-w-full" />
                </Canvas>
                <div className="grid grid-cols-2 gap-2">
                    <Skeleton className="h-[58px] rounded-lg" />
                    <Skeleton className="h-[58px] rounded-lg" />
                </div>
                <Skeleton className="h-control-md" />
                <div className="grid gap-4 sm:grid-cols-2">
                    <Skeleton className="h-control-md" />
                    <Skeleton className="h-control-md" />
                </div>
            </DialogBody>
        </>
    );
}

/**
 * The second step: the field's name and how it is set up, under a preview
 * of the field on a record.
 *
 * A record link is a field on both objects. It is added as "Belongs to"
 * (each record here holds one record of the destination) or "Has many"
 * (each record here lists the destination's records that hold it). A
 * "Belongs to" link can lead to several objects, which all call their end
 * the same.
 */
function ConfigureField({
    object,
    current,
    currentObject,
    type,
    relationTypes,
    catalog,
    memberSample,
    onBack,
    onClose,
}: {
    object: ObjectHeader;
    current: CustomFieldTarget;
    currentObject: string | null;
    type: FieldTypeOption;
    relationTypes: Option[];
    /** Every object a link can lead to. Empty unless the field is a link. */
    catalog: Destination[];
    memberSample: string | null;
    onBack?: () => void;
    onClose: () => void;
}) {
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
    const oneHere = object.name.toLowerCase();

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
            <ConfigureHeader
                type={type}
                description={
                    isLink
                        ? 'A field on both objects, linking their records.'
                        : `A field on every ${oneHere}.`
                }
                onBack={onBack}
            />
            <Form
                {...store.form()}
                transform={values}
                options={{ preserveScroll: true }}
                onSuccess={onClose}
                className="space-y-5"
            >
                {({ errors, processing }) => {
                    const startsWith = (prefix: string) =>
                        Object.entries(errors).find(([key]) =>
                            key.startsWith(prefix),
                        )?.[1];

                    return (
                        <>
                            <DialogBody className="space-y-5">
                                <Canvas>
                                    {isLink ? (
                                        <>
                                            <div className="flex items-center gap-2">
                                                <PreviewCard
                                                    objects={[here]}
                                                    plural={
                                                        relationType ===
                                                        'belongs_to'
                                                    }
                                                    field={{
                                                        icon:
                                                            icon ??
                                                            chosen[0]?.icon ??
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
                                                    className="max-sm:hidden"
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
                                            <p className="mt-3 text-center text-xs leading-4 text-muted-foreground">
                                                <LinkInWords
                                                    relationType={relationType}
                                                    here={here}
                                                    chosen={chosen}
                                                />
                                            </p>
                                        </>
                                    ) : (
                                        <div className="mx-auto max-w-[320px]">
                                            <PreviewCard
                                                objects={[here]}
                                                plural={false}
                                                field={{
                                                    icon: null,
                                                    typeIcon: TypeIcon,
                                                    name,
                                                    value: (
                                                        <SampleValue
                                                            type={type.value}
                                                            options={options}
                                                        />
                                                    ),
                                                }}
                                            />
                                        </div>
                                    )}
                                </Canvas>

                                {isLink && (
                                    <>
                                        <div className="grid gap-1.5">
                                            <Label asChild>
                                                <span id="new-field-relation-type">
                                                    Relation type
                                                </span>
                                            </Label>
                                            <div
                                                role="group"
                                                aria-labelledby="new-field-relation-type"
                                                className="grid grid-cols-2 gap-2"
                                            >
                                                {relationTypes.map((option) => (
                                                    <RelationTypeCard
                                                        key={option.value}
                                                        icon={
                                                            relationIcons[
                                                                option.value as RelationType
                                                            ]
                                                        }
                                                        label={option.label}
                                                        hint={
                                                            option.value ===
                                                            'belongs_to'
                                                                ? `Each ${oneHere} holds one record`
                                                                : `Each ${oneHere} lists many records`
                                                        }
                                                        isChosen={
                                                            relationType ===
                                                            option.value
                                                        }
                                                        onChoose={() =>
                                                            chooseRelationType(
                                                                option.value as RelationType,
                                                            )
                                                        }
                                                    />
                                                ))}
                                            </div>
                                            <InputError
                                                message={errors.relation_type}
                                            />
                                        </div>

                                        <FormField
                                            id="new-field-destination"
                                            label="Links to"
                                            hint={
                                                relationType === 'belongs_to'
                                                    ? 'Tick more than one to let the field hold a record of any of them.'
                                                    : undefined
                                            }
                                            error={
                                                errors.relation ??
                                                errors.relation_object_id ??
                                                startsWith('more_destinations')
                                            }
                                        >
                                            <DestinationSelect
                                                id="new-field-destination"
                                                options={[
                                                    ...catalog,
                                                    ...(relationType ===
                                                    'belongs_to'
                                                        ? [members]
                                                        : []),
                                                ]}
                                                chosen={chosen}
                                                isSingle={
                                                    relationType === 'has_many'
                                                }
                                                onToggle={toggle}
                                            />
                                        </FormField>
                                    </>
                                )}

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div
                                        className={cn(
                                            !hasOtherEnd && 'sm:col-span-2',
                                        )}
                                    >
                                        <FormField
                                            id="new-field-name"
                                            label={
                                                isLink
                                                    ? `Field on ${object.label}`
                                                    : 'Name'
                                            }
                                            error={
                                                errors.name ??
                                                errors.icon ??
                                                errors.type ??
                                                errors.target ??
                                                errors.object_id
                                            }
                                        >
                                            <div className="flex gap-2">
                                                {isLink && (
                                                    <LinkIconPicker
                                                        value={icon}
                                                        fallback={
                                                            chosen[0] ?? null
                                                        }
                                                        label={`Icon of the field on ${object.label}`}
                                                        onChange={setIcon}
                                                    />
                                                )}
                                                <Input
                                                    id="new-field-name"
                                                    value={name}
                                                    onChange={(event) =>
                                                        setName(
                                                            event.target.value,
                                                        )
                                                    }
                                                    maxLength={50}
                                                    placeholder={
                                                        isLink
                                                            ? ((relationType ===
                                                              'has_many'
                                                                  ? chosen[0]
                                                                        ?.label
                                                                  : chosen[0]
                                                                        ?.name) ??
                                                              'Field name')
                                                            : 'Serial number'
                                                    }
                                                    aria-invalid={
                                                        errors.name
                                                            ? true
                                                            : undefined
                                                    }
                                                    required
                                                    autoFocus
                                                />
                                            </div>
                                        </FormField>
                                    </div>

                                    {hasOtherEnd && (
                                        <FormField
                                            id="new-field-other-name"
                                            label={`Field on ${
                                                chosen.length === 1
                                                    ? (chosen[0]?.label ?? '')
                                                    : 'each of them'
                                            }`}
                                            error={
                                                errors.inverse_name ??
                                                errors.inverse_icon
                                            }
                                        >
                                            <div className="flex gap-2">
                                                <LinkIconPicker
                                                    value={otherIcon}
                                                    fallback={object}
                                                    label="Icon of the field at the other end"
                                                    onChange={setOtherIcon}
                                                />
                                                <Input
                                                    id="new-field-other-name"
                                                    value={otherValue}
                                                    onChange={(event) =>
                                                        setOtherName(
                                                            event.target.value,
                                                        )
                                                    }
                                                    maxLength={50}
                                                    placeholder="Field name"
                                                    required={
                                                        relationType ===
                                                        'has_many'
                                                    }
                                                />
                                            </div>
                                        </FormField>
                                    )}
                                </div>

                                {type.has_options && (
                                    <OptionsEditor
                                        options={options}
                                        onChange={setOptions}
                                        errors={errors}
                                    />
                                )}

                                <FormField
                                    id="new-field-hint"
                                    label="Hint"
                                    hint="Optional. Shown under the field, to say what belongs in it."
                                    error={errors.description}
                                >
                                    <Input
                                        id="new-field-hint"
                                        value={description}
                                        onChange={(event) =>
                                            setDescription(event.target.value)
                                        }
                                        maxLength={255}
                                    />
                                </FormField>
                            </DialogBody>

                            <DialogFooter className="gap-2">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={onClose}
                                >
                                    Cancel
                                </Button>
                                <SubmitButton
                                    icon={Plus}
                                    processing={processing}
                                    disabled={!canSave}
                                >
                                    {isLink ? 'Add link' : 'Add field'}
                                </SubmitButton>
                            </DialogFooter>
                        </>
                    );
                }}
            </Form>
        </>
    );
}

/**
 * The dotted ground a preview sits on, like the diagram of the data model.
 */
function Canvas({ children }: { children: ReactNode }) {
    return (
        <div className="rounded-lg border bg-foreground/[0.02] bg-[radial-gradient(circle,var(--border-strong)_0.75px,transparent_0.75px)] bg-[length:14px_14px] p-4">
            {children}
        </div>
    );
}

/**
 * A link said in a sentence for each end, so the two relation types can be
 * told apart without knowing their names.
 */
function LinkInWords({
    relationType,
    here,
    chosen,
}: {
    relationType: RelationType;
    here: Destination;
    chosen: Destination[];
}) {
    const one = here.name.toLowerCase();
    const many = here.label.toLowerCase();
    const others = oneOf(chosen.map((other) => other.name.toLowerCase()));
    const only = chosen.length === 1 ? chosen[0] : undefined;
    const strong = (text: string) => (
        <span className="font-medium text-foreground">{text}</span>
    );

    if (only?.key === MEMBER) {
        return <>Each {strong(one)} holds one team member.</>;
    }

    if (relationType === 'has_many') {
        return (
            <>
                Each {strong(one)} lists many{' '}
                {strong(only?.label.toLowerCase() ?? others)}. Each{' '}
                {only?.name.toLowerCase() ?? 'of them'} holds one {one}.
            </>
        );
    }

    return (
        <>
            Each {strong(one)} holds one {strong(others)}.{' '}
            {only
                ? `Each ${only.name.toLowerCase()} lists its ${many}.`
                : `Each of them lists its ${many}.`}
        </>
    );
}

/** One of the two relation types to choose between, with what it means. */
function RelationTypeCard({
    icon: Icon,
    label,
    hint,
    isChosen,
    onChoose,
}: {
    icon: LucideIcon;
    label: string;
    hint: string;
    isChosen: boolean;
    onChoose: () => void;
}) {
    return (
        <button
            type="button"
            aria-pressed={isChosen}
            onClick={onChoose}
            className={cn(
                'flex min-w-0 items-start gap-2.5 rounded-lg border p-2.5 text-left transition-[background-color,border-color,box-shadow] duration-150 outline-none focus-visible:ring-[3px] focus-visible:ring-primary/10',
                isChosen
                    ? 'border-primary bg-primary/[0.04]'
                    : 'border-border-strong bg-card hover:bg-accent',
            )}
        >
            <Icon
                aria-hidden
                className={cn(
                    'mt-px size-4 shrink-0',
                    isChosen ? 'text-primary' : 'text-subtle-foreground',
                )}
                strokeWidth={1.6}
            />
            <span className="min-w-0 flex-1">
                <span className="block text-[13px] leading-4 font-medium">
                    {label}
                </span>
                <span className="mt-1 block text-xs leading-4 text-muted-foreground">
                    {hint}
                </span>
            </span>
            <span
                aria-hidden
                className={cn(
                    'mt-px flex size-[15px] shrink-0 items-center justify-center rounded-full border-[1.5px]',
                    isChosen
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'border-border-strong bg-card',
                )}
            >
                {isChosen && <Check className="size-2.5" strokeWidth={3} />}
            </span>
        </button>
    );
}

/**
 * The objects a link can lead to, in alphabetical order, to tick: one for a
 * "Has many" link, any number for a "Belongs to" link. A link to team members
 * leads nowhere else.
 */
function DestinationSelect({
    id,
    options,
    chosen,
    isSingle,
    onToggle,
}: {
    id: string;
    options: Destination[];
    chosen: Destination[];
    /** Ticking one unticks the others. */
    isSingle: boolean;
    onToggle: (key: string) => void;
}) {
    const [search, setSearch] = useState('');
    const searchInput = useRef<HTMLInputElement>(null);
    const found = options
        .filter((option) =>
            normalise(`${option.name} ${option.label}`).includes(
                normalise(search),
            ),
        )
        .sort((one, other) => one.label.localeCompare(other.label));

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
                id={id}
                type="button"
                className="flex h-control-md w-full min-w-0 items-center gap-2 rounded-md border border-border-strong bg-card px-2.5 text-sm transition-[color,border-color,box-shadow] duration-150 outline-none hover:border-[color-mix(in_srgb,var(--border-strong)_60%,var(--muted-foreground))] focus-visible:border-primary focus-visible:ring-[3px] focus-visible:ring-primary/10 data-[state=open]:border-primary"
            >
                {chosen.length === 1 && chosen[0] ? (
                    <DestinationGlyph object={chosen[0]} />
                ) : (
                    <Box
                        aria-hidden
                        className="size-4 shrink-0"
                        strokeWidth={1.6}
                    />
                )}
                <span className="min-w-0 flex-1 truncate text-left">
                    {chosen.length === 1
                        ? chosen[0]?.label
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
                            <DestinationGlyph object={option} />
                            <span className="truncate">{option.label}</span>
                        </DropdownMenuItem>
                    );
                })}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/** An object's icon, in its colour; team members have one of their own. */
function DestinationGlyph({ object }: { object: Destination }) {
    return object.key === MEMBER ? (
        <UsersRound aria-hidden className="size-4 shrink-0" strokeWidth={1.6} />
    ) : (
        <ObjectGlyph icon={object.icon} hue={object.hue ?? 250} />
    );
}

/** A field as a record shows it: its icon, its name and a value. */
type PreviewField = {
    /** The icon of a link's end; null for any other field. */
    icon: string | null;
    /** The icon of the kind of field, when it is not a link. */
    typeIcon?: LucideIcon;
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
    const fieldName = field?.name.trim() ?? '';
    const sampleName = field?.sample?.sample ?? field?.sample?.name ?? '';

    return (
        <div className="min-w-0 flex-1 overflow-hidden rounded-lg border bg-card shadow-xs">
            <div className="divide-y border-b bg-foreground/[0.015]">
                {objects.map((object) => (
                    <div
                        key={object.key}
                        className="flex h-8 items-center gap-2 px-2.5"
                    >
                        <DestinationGlyph object={object} />
                        <span className="min-w-0 flex-1 truncate text-[13px] font-medium">
                            {plural ? object.label : object.name}
                        </span>
                        <ObjectSource isStandard={object.is_standard} />
                    </div>
                ))}
            </div>
            {field ? (
                <div className="flex h-9 items-center gap-1.5 px-2.5 text-[13px]">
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
                    <span
                        className={cn(
                            'max-w-[45%] shrink-0 truncate',
                            fieldName === ''
                                ? 'text-subtle-foreground/60'
                                : 'text-muted-foreground',
                        )}
                    >
                        {fieldName === '' ? 'Field name' : fieldName}
                    </span>
                    {field.sample && (
                        <span className="ml-auto flex min-w-0 items-center gap-1.5 rounded-[5px] bg-foreground/[0.04] py-0.5 pr-1.5 pl-1">
                            <span
                                aria-hidden
                                className="flex size-3.5 shrink-0 items-center justify-center rounded-full hue-soft text-[9px] leading-none font-semibold"
                                style={hueStyle(field.sample.hue ?? 250)}
                            >
                                {(
                                    sampleName.match(/\p{L}/u)?.[0] ?? ''
                                ).toUpperCase()}
                            </span>
                            <span className="truncate">{sampleName}</span>
                        </span>
                    )}
                    {field.value && (
                        <span className="ml-auto flex min-w-0 items-center gap-1.5 truncate">
                            {field.value}
                        </span>
                    )}
                </div>
            ) : (
                <p className="flex h-9 items-center px-2.5 text-xs text-subtle-foreground">
                    No field at this end
                </p>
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
function Connector({
    fansOut,
    className,
}: {
    fansOut: boolean;
    className?: string;
}) {
    return (
        <svg
            aria-hidden
            width="56"
            height="40"
            viewBox="0 0 56 40"
            fill="none"
            className={cn(
                'shrink-0 text-border-strong',
                !fansOut && '-scale-x-100',
                className,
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
                    className="fill-card"
                    stroke="currentColor"
                />
            ))}
        </svg>
    );
}
