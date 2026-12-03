import { useState } from 'react';
import {
    pickCustomFieldValues,
    useCustomFields,
} from '@/components/custom-fields/custom-field-input';
import CustomFieldsFormFields from '@/components/custom-fields/custom-fields-form';
import FormField from '@/components/form-field';
import NativeSelect from '@/components/native-select';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { ContractItem, Option } from '@/types';

type ContractFormValues = {
    title: string;
    type: string;
    status: string;
    signed_on: string;
    starts_on: string;
    ends_on: string;
    purchase_order: string;
    description: string;
    notes: string;
};

/**
 * What a contract form holds, starting from the contract being edited or
 * empty for a new one, and the data to send when it is saved: blanks go as
 * null.
 */
export function useContractForm(contract: ContractItem | null) {
    const [fields, setFields] = useState<ContractFormValues>({
        title: contract?.title ?? '',
        type: contract?.type ?? 'msa',
        status: contract?.status ?? 'draft',
        signed_on: contract?.signed_on ?? '',
        starts_on: contract?.starts_on ?? '',
        ends_on: contract?.ends_on ?? '',
        purchase_order: contract?.purchase_order ?? '',
        description: contract?.description ?? '',
        notes: contract?.notes ?? '',
    });
    const customFields = useCustomFields('contract');
    const [customFieldValues, setCustomFieldValues] = useState(() =>
        pickCustomFieldValues(customFields, contract?.custom_fields ?? {}),
    );

    return {
        fields,
        setField: (field: keyof ContractFormValues, value: string) =>
            setFields((current) => ({ ...current, [field]: value })),
        customFieldValues,
        setCustomFieldValues,
        payload: () => ({
            ...Object.fromEntries(
                Object.entries(fields).map(([key, value]) => [
                    key,
                    value || null,
                ]),
            ),
            custom_fields: customFieldValues,
        }),
    };
}

export type ContractForm = ReturnType<typeof useContractForm>;

/**
 * A contract's fields, for adding one or editing it.
 */
export function ContractFields({
    form,
    types,
    statuses,
    errors,
    autoFocus = false,
}: {
    form: ContractForm;
    types: Option[];
    statuses: Option[];
    errors: Record<string, string>;
    autoFocus?: boolean;
}) {
    const { fields, setField } = form;
    const bind = (field: keyof ContractFormValues) => ({
        id: field,
        value: fields[field],
        onChange: (event: { target: { value: string } }) =>
            setField(field, event.target.value),
    });

    return (
        <div className="space-y-4">
            <FormField id="title" label="Title" error={errors.title}>
                <Input
                    {...bind('title')}
                    placeholder="Managed services agreement"
                    required
                    autoFocus={autoFocus}
                />
            </FormField>
            <div className="grid gap-4 sm:grid-cols-2">
                <FormField id="type" label="Type" error={errors.type}>
                    <NativeSelect {...bind('type')}>
                        {types.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </NativeSelect>
                </FormField>
                <FormField id="status" label="Status" error={errors.status}>
                    <NativeSelect {...bind('status')}>
                        {statuses.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </NativeSelect>
                </FormField>
            </div>
            <div className="grid gap-4 sm:grid-cols-3">
                <FormField
                    id="signed_on"
                    label="Signed"
                    error={errors.signed_on}
                >
                    <Input type="date" {...bind('signed_on')} />
                </FormField>
                <FormField
                    id="starts_on"
                    label="Starts"
                    error={errors.starts_on}
                >
                    <Input type="date" {...bind('starts_on')} />
                </FormField>
                <FormField id="ends_on" label="Ends" error={errors.ends_on}>
                    <Input type="date" {...bind('ends_on')} />
                </FormField>
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
                <FormField
                    id="purchase_order"
                    label="Purchase order"
                    error={errors.purchase_order}
                >
                    <Input {...bind('purchase_order')} />
                </FormField>
                <FormField
                    id="description"
                    label="Description"
                    error={errors.description}
                >
                    <Input {...bind('description')} maxLength={255} />
                </FormField>
            </div>
            <div className="grid gap-4 empty:hidden sm:grid-cols-2">
                <CustomFieldsFormFields
                    target="contract"
                    values={form.customFieldValues}
                    onChange={form.setCustomFieldValues}
                    errors={errors}
                />
            </div>
            <FormField id="notes" label="Notes" error={errors.notes}>
                <Textarea rows={3} {...bind('notes')} />
            </FormField>
        </div>
    );
}
