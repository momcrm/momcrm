import CustomFieldsFormFields from '@/components/custom-fields/custom-fields-form';
import FormField from '@/components/form-field';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Location } from '@/types';

/**
 * A location's inputs, for the add dialog and the location's sheet.
 */
export function LocationFields({
    location,
    errors,
    autoFocus = false,
}: {
    location?: Location;
    errors: Record<string, string>;
    autoFocus?: boolean;
}) {
    return (
        <div className="space-y-5">
            <FormField
                id="location-name"
                label="Name"
                hint="For example Head office or Warehouse."
                error={errors.name}
            >
                <Input
                    id="location-name"
                    name="name"
                    defaultValue={location?.name ?? ''}
                    required
                    autoFocus={autoFocus}
                />
            </FormField>
            <FormField
                id="location-street_one"
                label="Street address"
                error={errors.street_one}
            >
                <Input
                    id="location-street_one"
                    name="street_one"
                    defaultValue={location?.street_one ?? ''}
                />
            </FormField>
            <FormField
                id="location-street_two"
                label="Street address line 2"
                error={errors.street_two}
            >
                <Input
                    id="location-street_two"
                    name="street_two"
                    defaultValue={location?.street_two ?? ''}
                />
            </FormField>
            <div className="grid gap-5 sm:grid-cols-2">
                <FormField
                    id="location-suburb"
                    label="Suburb"
                    error={errors.suburb}
                >
                    <Input
                        id="location-suburb"
                        name="suburb"
                        defaultValue={location?.suburb ?? ''}
                    />
                </FormField>
                <FormField
                    id="location-state"
                    label="State"
                    error={errors.state}
                >
                    <Input
                        id="location-state"
                        name="state"
                        defaultValue={location?.state ?? ''}
                    />
                </FormField>
                <FormField
                    id="location-postcode"
                    label="Postcode"
                    error={errors.postcode}
                >
                    <Input
                        id="location-postcode"
                        name="postcode"
                        defaultValue={location?.postcode ?? ''}
                    />
                </FormField>
                <FormField
                    id="location-country"
                    label="Country"
                    error={errors.country}
                >
                    <Input
                        id="location-country"
                        name="country"
                        defaultValue={location?.country ?? ''}
                    />
                </FormField>
            </div>
            <div className="grid gap-5 empty:hidden sm:grid-cols-2">
                <CustomFieldsFormFields
                    target="location"
                    values={location?.custom_fields}
                    errors={errors}
                />
            </div>
            <div className="flex items-center gap-2">
                <Checkbox
                    id="location-is_primary"
                    name="is_primary"
                    value="1"
                    defaultChecked={location?.is_primary}
                />
                <Label htmlFor="location-is_primary">
                    Main location for this company
                </Label>
            </div>
        </div>
    );
}

/**
 * The location's address as one line, leaving out the parts it doesn't have.
 */
export function locationAddress(location: Location): string {
    return [
        location.street_one,
        location.street_two,
        location.suburb,
        location.state,
        location.postcode,
        location.country,
    ]
        .filter(Boolean)
        .join(', ');
}
