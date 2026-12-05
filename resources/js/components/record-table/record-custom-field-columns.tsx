import {
    Calendar,
    Hash,
    Link2,
    SquareCheck,
    Tag,
    Tags,
    Type,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { isSortableCustomField } from '@/components/custom-fields/custom-field-input';
import {
    CustomFieldValueView,
    hasCustomFieldValue,
} from '@/components/custom-fields/custom-fields-form';
import RecordPicker from '@/components/custom-fields/record-picker';
import type { RecordColumnKind } from '@/components/record-table/record-calculations';
import {
    RecordMultiSelectEditor,
    RecordSelectEditor,
    RecordTextEditor,
} from '@/components/record-table/record-editors';
import type { RecordCellEditorContext } from '@/components/record-table/record-editors';
import { recordTableColumns } from '@/components/record-table/record-table';
import type { RecordTableColumn } from '@/components/record-table/record-table';
import type {
    CustomField,
    CustomFieldType,
    CustomFieldValue,
    CustomFieldValues,
} from '@/types';

/** A record a table lists with the team's custom fields on it. */
type RowWithCustomFields = {
    custom_fields: CustomFieldValues;
    /** Names of the records its record links point at, by id. */
    custom_field_labels?: Record<string, string>;
};

/**
 * Saves a custom field changed in a cell. `labels` names the record a changed
 * record link now points at.
 */
export type SaveCustomField<TRow> = (
    row: TRow,
    values: CustomFieldValues,
    labels?: Record<string, string>,
) => void;

/** How a custom field's column is calculated in the footer, where not as text. */
const calculatedKinds: Partial<Record<CustomFieldType, RecordColumnKind>> = {
    number: 'number',
    date: 'date',
    checkbox: 'boolean',
};

const customFieldIcons: Record<CustomFieldType, LucideIcon> = {
    text: Type,
    number: Hash,
    date: Calendar,
    checkbox: SquareCheck,
    select: Tag,
    multi_select: Tags,
    relation: Link2,
};

/**
 * What edits a custom field's cell, by the field's type.
 */
function customFieldEditor<TRow extends RowWithCustomFields>(
    field: CustomField,
    saveValues: SaveCustomField<TRow>,
) {
    const save = (
        row: TRow,
        value: CustomFieldValue,
        labels?: Record<string, string>,
    ) => saveValues(row, { [field.id]: value }, labels);
    const options = field.options.map((option) => ({
        value: option.id,
        label: option.name,
        hue: option.hue,
    }));

    return ({ row, close }: RecordCellEditorContext<TRow>) => {
        const value = row.custom_fields[field.id];

        switch (field.type) {
            case 'text':
            case 'number':
            case 'date':
                return (
                    <RecordTextEditor
                        label={field.name}
                        type={field.type}
                        value={
                            typeof value === 'string' ||
                            typeof value === 'number'
                                ? value
                                : null
                        }
                        maxLength={field.type === 'text' ? 1000 : undefined}
                        onSave={(next) => save(row, next)}
                        close={close}
                    />
                );

            case 'checkbox':
                return (
                    <RecordSelectEditor
                        label={field.name}
                        value={value === true ? 'yes' : 'no'}
                        options={[
                            { value: 'yes', label: 'Yes' },
                            { value: 'no', label: 'No' },
                        ]}
                        onSave={(next) =>
                            save(row, next === 'yes' ? true : null)
                        }
                        close={close}
                    />
                );

            case 'select':
                return (
                    <RecordSelectEditor
                        label={field.name}
                        value={typeof value === 'string' ? value : null}
                        options={options}
                        none="None"
                        onSave={(next) => save(row, next)}
                        close={close}
                    />
                );

            case 'multi_select':
                return (
                    <RecordMultiSelectEditor
                        label={field.name}
                        value={Array.isArray(value) ? value : []}
                        options={options}
                        onSave={(next) =>
                            save(row, next.length > 0 ? next : null)
                        }
                        close={close}
                    />
                );

            case 'relation':
                return (
                    <RecordPicker
                        field={field}
                        value={typeof value === 'string' ? value : null}
                        label={
                            typeof value === 'string'
                                ? row.custom_field_labels?.[value]
                                : undefined
                        }
                        defaultOpen
                        modal={false}
                        onChange={(next, label) =>
                            save(
                                row,
                                next,
                                next && label ? { [next]: label } : undefined,
                            )
                        }
                        onClose={() => close()}
                        className="absolute inset-0 opacity-0"
                    />
                );
        }
    };
}

/**
 * A column for each of the team's custom fields, as `cf:<id>`: shown as the
 * record's page shows it, edited in place and saved by `save`.
 */
export function recordCustomFieldColumns<TRow extends RowWithCustomFields>(
    fields: CustomField[],
    save: SaveCustomField<TRow>,
): RecordTableColumn<TRow>[] {
    const column = recordTableColumns<TRow>();

    return column.columns(
        fields.map((field) =>
            column.accessor((row) => row.custom_fields[field.id], {
                id: `cf:${field.id}`,
                header: field.name,
                size: 152,
                enableSorting: isSortableCustomField(field),
                meta: {
                    calculate: calculatedKinds[field.type] ?? 'text',
                    icon: customFieldIcons[field.type],
                    editor: customFieldEditor(field, save),
                },
                cell: (info) =>
                    hasCustomFieldValue(field, info.getValue()) ? (
                        <span className="truncate">
                            <CustomFieldValueView
                                field={field}
                                value={info.getValue()}
                                labels={info.row.original.custom_field_labels}
                            />
                        </span>
                    ) : null,
            }),
        ),
    );
}
