import { useState } from 'react';
import CustomFieldsFormFields from '@/components/custom-fields/custom-fields-form';
import FormField from '@/components/form-field';
import { LabelField } from '@/components/labels';
import NativeSelect from '@/components/native-select';
import { cn } from '@/lib/utils';
import type { Asset, CustomerOption, Option } from '@/types';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';

/**
 * An asset's inputs, for the add and edit dialogs. Without statuses
 * the asset is saved as active.
 */
export function AssetFields({
    asset,
    statuses,
    locations,
    errors,
}: {
    asset?: Asset;
    statuses?: Option[];
    locations: CustomerOption[];
    errors: Record<string, string>;
}) {
    const [labelIds, setLabelIds] = useState<string[]>(
        asset?.labels?.map((label) => label.id) ?? [],
    );

    return (
        <div className="space-y-5">
            <FormField id="asset-name" label="Name" error={errors.name}>
                <Input
                    id="asset-name"
                    name="name"
                    defaultValue={asset?.name ?? ''}
                    placeholder="Reception PC"
                    required
                    autoFocus
                />
            </FormField>

            <div
                className={cn(
                    'grid gap-5',
                    statuses ? 'sm:grid-cols-3' : 'sm:grid-cols-2',
                )}
            >
                <FormField
                    id="asset-serial-number"
                    label="Serial number"
                    error={errors.serial_number}
                >
                    <Input
                        id="asset-serial-number"
                        name="serial_number"
                        defaultValue={asset?.serial_number ?? ''}
                        placeholder="C02XK1Z9JG5H"
                        autoComplete="off"
                        spellCheck={false}
                        className="font-mono"
                    />
                </FormField>
                <FormField
                    id="asset-location"
                    label="Location"
                    error={errors.location_id}
                >
                    <NativeSelect
                        id="asset-location"
                        name="location_id"
                        defaultValue={asset?.location_id ?? ''}
                    >
                        <option value="">No particular location</option>
                        {locations.map((location) => (
                            <option key={location.id} value={location.id}>
                                {location.name}
                            </option>
                        ))}
                    </NativeSelect>
                </FormField>
                {statuses ? (
                    <FormField
                        id="asset-status"
                        label="Status"
                        error={errors.status}
                    >
                        <NativeSelect
                            id="asset-status"
                            name="status"
                            defaultValue={asset?.status ?? 'active'}
                        >
                            {statuses.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </NativeSelect>
                    </FormField>
                ) : (
                    <input type="hidden" name="status" value="active" />
                )}
            </div>

            <FormField
                id="asset-description"
                label="Description"
                error={errors.description}
            >
                <Textarea
                    id="asset-description"
                    name="description"
                    rows={3}
                    defaultValue={asset?.description ?? ''}
                    placeholder="Model, specs, warranty or anything worth knowing."
                />
            </FormField>

            <LabelField
                selected={labelIds}
                onChange={setLabelIds}
                error={errors.label_ids ?? errors['label_ids.0']}
            />

            <div className="grid gap-5 empty:hidden sm:grid-cols-2">
                <CustomFieldsFormFields
                    target="asset"
                    values={asset?.custom_fields}
                    errors={errors}
                />
            </div>
        </div>
    );
}
